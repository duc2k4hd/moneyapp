<?php

declare(strict_types=1);

namespace App\Domain\Reports\Services;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Services\MoneyMath;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class ReportService
{
    /**
     * Báo cáo thu chi, cơ cấu danh mục, tỷ lệ tiết kiệm và phát hiện bất thường.
     *
     * @return array<string, mixed>
     */
    public function incomeExpenseReport(int $userId, string $startDate, string $endDate): array
    {
        $totalIncome = (int) Transaction::where('user_id', $userId)
            ->where('status', TransactionStatus::Posted)
            ->where('type', TransactionType::Income)
            ->whereDate('effective_date', '>=', $startDate)
            ->whereDate('effective_date', '<=', $endDate)
            ->sum('amount_minor');

        $grossExpense = (int) Transaction::where('user_id', $userId)
            ->where('status', TransactionStatus::Posted)
            ->whereIn('type', [TransactionType::Expense->value, TransactionType::CreditPurchase->value])
            ->whereDate('effective_date', '>=', $startDate)
            ->whereDate('effective_date', '<=', $endDate)
            ->sum('amount_minor');

        $totalRefund = (int) Transaction::where('user_id', $userId)
            ->where('status', TransactionStatus::Posted)
            ->where('type', TransactionType::Refund)
            ->whereDate('effective_date', '>=', $startDate)
            ->whereDate('effective_date', '<=', $endDate)
            ->sum('amount_minor');

        $totalExpense = max(0, $grossExpense - $totalRefund);
        $netSavings = $totalIncome - $totalExpense;
        $savingsRate = $totalIncome > 0
            ? MoneyMath::roundHalfUp(bcdiv(bcmul((string) $netSavings, '100', 4), (string) $totalIncome, 4), 1)
            : null;

        $expenseByCategory = DB::table('transactions')
            ->leftJoin('categories', 'categories.id', '=', 'transactions.category_id')
            ->where('transactions.user_id', $userId)
            ->where('transactions.status', TransactionStatus::Posted->value)
            ->whereIn('transactions.type', [TransactionType::Expense->value, TransactionType::CreditPurchase->value])
            ->whereDate('transactions.effective_date', '>=', $startDate)
            ->whereDate('transactions.effective_date', '<=', $endDate)
            ->groupBy('transactions.category_id', 'categories.name')
            ->selectRaw('transactions.category_id, COALESCE(categories.name, ?) as category_name, SUM(transactions.amount_minor) as total_amount', ['Chưa phân loại'])
            ->orderByDesc('total_amount')
            ->get()
            ->map(fn ($r) => [
                'category_id' => $r->category_id ? (int) $r->category_id : null,
                'category_name' => (string) $r->category_name,
                'total_amount' => (int) $r->total_amount,
            ])
            ->all();

        $anomalies = $this->detectAnomalies($userId, $startDate, $endDate, $expenseByCategory);

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_income' => $totalIncome,
            'gross_expense' => $grossExpense,
            'total_refund' => $totalRefund,
            'total_expense' => $totalExpense,
            'net_savings' => $netSavings,
            'savings_rate' => $savingsRate,
            'expense_by_category' => $expenseByCategory,
            'anomalies' => $anomalies,
        ];
    }

    /**
     * @param  array<int, array{category_id: int|null, category_name: string, total_amount: int}>  $currentCategories
     * @return array<int, array{kind: string, title: string, detail: string}>
     */
    private function detectAnomalies(int $userId, string $startDate, string $endDate, array $currentCategories): array
    {
        $anomalies = [];

        // 1. Chi tiêu danh mục tăng > 25% so với trung bình 3 kỳ 30 ngày trước đó
        $prevStart = CarbonImmutable::parse($startDate)->subMonths(3)->toDateString();
        $prevEnd = CarbonImmutable::parse($startDate)->subDay()->toDateString();

        $prevTotals = DB::table('transactions')
            ->where('user_id', $userId)
            ->where('status', TransactionStatus::Posted->value)
            ->whereIn('type', [TransactionType::Expense->value, TransactionType::CreditPurchase->value])
            ->whereDate('effective_date', '>=', $prevStart)
            ->whereDate('effective_date', '<=', $prevEnd)
            ->whereNotNull('category_id')
            ->groupBy('category_id')
            ->selectRaw('category_id, SUM(amount_minor) as total_3m')
            ->pluck('total_3m', 'category_id');

        foreach ($currentCategories as $cat) {
            if ($cat['category_id'] === null) {
                continue;
            }
            $sum3m = (int) ($prevTotals[$cat['category_id']] ?? 0);
            if ($sum3m <= 0) {
                continue;
            }
            // So sánh current * 3 > sum3m * 1.25 (tương đương current > avg_3m * 1.25, tránh dùng float)
            $lhs = bcmul((string) $cat['total_amount'], '300', 0);
            $rhs = bcmul((string) $sum3m, '125', 0);
            if (bccomp($lhs, $rhs, 0) > 0) {
                $anomalies[] = [
                    'kind' => 'category_spike',
                    'title' => 'Chi tiêu tăng đột biến: '.$cat['category_name'],
                    'detail' => 'Cao hơn trên 25% so với mức trung bình 3 tháng trước.',
                ];
            }
        }

        // 2. Giao dịch nghi trùng trong vòng 5 phút (cùng tài khoản, cùng số tiền, cùng loại)
        $recentTxs = Transaction::where('user_id', $userId)
            ->where('status', TransactionStatus::Posted)
            ->whereDate('effective_date', '>=', $startDate)
            ->whereDate('effective_date', '<=', $endDate)
            ->orderBy('occurred_at')
            ->get(['id', 'title', 'type', 'source_account_id', 'amount_minor', 'occurred_at']);

        $count = $recentTxs->count();
        for ($i = 0; $i < $count - 1; $i++) {
            $a = $recentTxs[$i];
            $b = $recentTxs[$i + 1];
            if (
                $a->type === $b->type
                && $a->source_account_id !== null
                && $a->source_account_id === $b->source_account_id
                && $a->amount_minor === $b->amount_minor
                && $a->occurred_at !== null
                && $b->occurred_at !== null
                && abs($a->occurred_at->diffInSeconds($b->occurred_at)) <= 300
            ) {
                $anomalies[] = [
                    'kind' => 'duplicate_suspect',
                    'title' => 'Nghi ngờ giao dịch trùng: '.$a->title,
                    'detail' => 'Hai giao dịch cùng số tiền và tài khoản phát sinh trong vòng 5 phút.',
                ];
            }
        }

        return $anomalies;
    }
}
