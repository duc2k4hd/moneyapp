<?php

declare(strict_types=1);

namespace App\Domain\Admin\Services;

use App\Enums\FinancialAccountStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\AuditLog;
use App\Models\FinancialAccount;
use App\Models\Transaction;
use App\Models\User;
use App\Services\DateBoundaryHelper;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class AdminTeamOverviewService
{
    /**
     * Tổng hợp báo cáo đội nhóm theo kỳ: day | week | month (hoặc khoảng ngày tùy chọn)
     * kèm luồng giao dịch & hoạt động mới nhất của toàn bộ thành viên.
     *
     * @return array<string, mixed>
     */
    public function summary(string $period = 'month', ?string $referenceDate = null, ?int $memberId = null): array
    {
        $now = $referenceDate ? CarbonImmutable::parse($referenceDate) : DateBoundaryHelper::now();

        [$startDate, $endDate, $periodLabel] = match ($period) {
            'day' => [
                $now->toDateString(),
                $now->toDateString(),
                'Ngày '.$now->format('d/m/Y'),
            ],
            'week' => [
                $now->startOfWeek(CarbonImmutable::MONDAY)->toDateString(),
                $now->endOfWeek(CarbonImmutable::SUNDAY)->toDateString(),
                'Tuần '.$now->startOfWeek(CarbonImmutable::MONDAY)->format('d/m').' – '.$now->endOfWeek(CarbonImmutable::SUNDAY)->format('d/m/Y'),
            ],
            default => [
                $now->startOfMonth()->toDateString(),
                $now->endOfMonth()->toDateString(),
                'Tháng '.$now->format('m/Y'),
            ],
        };

        $membersQuery = User::orderByDesc('is_admin')->orderBy('name');
        if ($memberId !== null) {
            $membersQuery->where('id', $memberId);
        }
        $members = $membersQuery->get(['id', 'name', 'email', 'is_admin', 'is_active', 'last_login_at']);
        $memberIds = $members->pluck('id')->all();

        // 1. Gom nhóm thu/chi/hoàn tiền/số giao dịch theo user_id trong kỳ (1 query duy nhất)
        $txAgg = DB::table('transactions')
            ->whereIn('user_id', $memberIds ?: [0])
            ->where('status', TransactionStatus::Posted->value)
            ->whereDate('effective_date', '>=', $startDate)
            ->whereDate('effective_date', '<=', $endDate)
            ->groupBy('user_id')
            ->selectRaw(
                'user_id,
                 COUNT(id) as tx_count,
                 COALESCE(SUM(CASE WHEN type = ? THEN amount_minor ELSE 0 END), 0) as total_income,
                 COALESCE(SUM(CASE WHEN type IN (?, ?) THEN amount_minor ELSE 0 END), 0) as gross_expense,
                 COALESCE(SUM(CASE WHEN type = ? THEN amount_minor ELSE 0 END), 0) as total_refund',
                [
                    TransactionType::Income->value,
                    TransactionType::Expense->value,
                    TransactionType::CreditPurchase->value,
                    TransactionType::Refund->value,
                ]
            )
            ->get()
            ->keyBy('user_id');

        // 2. Tổng tiền khả dụng hiện tại theo từng user_id (1 query duy nhất)
        $cashAgg = FinancialAccount::query()
            ->join('account_balance_projections', 'account_balance_projections.financial_account_id', '=', 'financial_accounts.id')
            ->whereIn('financial_accounts.user_id', $memberIds ?: [0])
            ->where('financial_accounts.status', FinancialAccountStatus::Active->value)
            ->where('financial_accounts.include_in_available_cash', true)
            ->groupBy('financial_accounts.user_id')
            ->selectRaw('financial_accounts.user_id, COALESCE(SUM(account_balance_projections.posted_balance_minor), 0) as available_cash')
            ->pluck('available_cash', 'user_id');

        $teamIncome = 0;
        $teamExpense = 0;
        $teamTxCount = 0;
        $teamCash = 0;
        $perMember = [];

        foreach ($members as $m) {
            $row = $txAgg->get($m->id);
            $income = (int) ($row->total_income ?? 0);
            $expense = max(0, (int) ($row->gross_expense ?? 0) - (int) ($row->total_refund ?? 0));
            $count = (int) ($row->tx_count ?? 0);
            $cash = (int) ($cashAgg[$m->id] ?? 0);

            $teamIncome += $income;
            $teamExpense += $expense;
            $teamTxCount += $count;
            $teamCash += $cash;

            $perMember[] = [
                'user' => $m,
                'income' => $income,
                'expense' => $expense,
                'net' => $income - $expense,
                'tx_count' => $count,
                'available_cash' => $cash,
            ];
        }

        // 3. Giao dịch gần nhất trong kỳ của đội nhóm
        $recentTransactions = Transaction::with(['user:id,name,email', 'sourceAccount:id,name', 'destinationAccount:id,name', 'category:id,name'])
            ->whereIn('user_id', $memberIds ?: [0])
            ->whereDate('effective_date', '>=', $startDate)
            ->whereDate('effective_date', '<=', $endDate)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        // 4. Nhật ký hoạt động mới nhất của mọi người
        $recentActivities = AuditLog::with('user:id,name,email')
            ->whereIn('user_id', $memberIds ?: [0])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return [
            'period' => $period,
            'period_label' => $periodLabel,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'totals' => [
                'income' => $teamIncome,
                'expense' => $teamExpense,
                'net' => $teamIncome - $teamExpense,
                'tx_count' => $teamTxCount,
                'available_cash' => $teamCash,
            ],
            'per_member' => $perMember,
            'recent_transactions' => $recentTransactions,
            'recent_activities' => $recentActivities,
        ];
    }
}
