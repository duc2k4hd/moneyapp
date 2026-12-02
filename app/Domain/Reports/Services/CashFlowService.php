<?php

declare(strict_types=1);

namespace App\Domain\Reports\Services;

use App\Enums\FinancialAccountType;
use App\Enums\JournalDirection;
use App\Models\FinancialAccount;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class CashFlowService
{
    /**
     * Tính dòng tiền thực tế cho tập tài khoản S trong khoảng [$startDate, $endDate].
     * Loại trừ chuyển tiền nội bộ giữa các tài khoản cùng thuộc phạm vi S.
     * Bảo toàn: ClosingBalance = OpeningBalance + TotalInflow - TotalOutflow.
     *
     * @param  array<int>|null  $accountIds
     * @return array{
     *     account_ids: array<int>,
     *     start_date: string,
     *     end_date: string,
     *     opening_balance: int,
     *     total_inflow: int,
     *     total_outflow: int,
     *     net_cash_flow: int,
     *     closing_balance: int,
     *     daily_series: array<int, array{date: string, inflow: int, outflow: int, net: int, balance: int}>
     * }
     */
    public function analyze(int $userId, string $startDate, string $endDate, ?array $accountIds = null): array
    {
        $scopeAccountsQuery = FinancialAccount::where('user_id', $userId);
        if ($accountIds !== null && $accountIds !== []) {
            $scopeAccountsQuery->whereIn('id', array_map('intval', $accountIds));
        } else {
            $scopeAccountsQuery->whereIn('account_type', [
                FinancialAccountType::Cash->value,
                FinancialAccountType::Bank->value,
                FinancialAccountType::Ewallet->value,
                FinancialAccountType::Saving->value,
            ]);
        }

        $scopeIds = $scopeAccountsQuery->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($scopeIds === []) {
            return [
                'account_ids' => [],
                'start_date' => $startDate,
                'end_date' => $endDate,
                'opening_balance' => 0,
                'total_inflow' => 0,
                'total_outflow' => 0,
                'net_cash_flow' => 0,
                'closing_balance' => 0,
                'daily_series' => [],
            ];
        }

        // 1. Opening balance = SUM(Debit - Credit) của các tài khoản S với effective_date < $startDate
        $openingRow = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_entries.user_id', $userId)
            ->whereDate('journal_entries.effective_date', '<', $startDate)
            ->whereIn('journal_lines.financial_account_id', $scopeIds)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN journal_lines.direction = ? THEN journal_lines.base_amount_minor ELSE 0 END), 0) as total_debit,
                 COALESCE(SUM(CASE WHEN journal_lines.direction = ? THEN journal_lines.base_amount_minor ELSE 0 END), 0) as total_credit',
                [JournalDirection::Debit->value, JournalDirection::Credit->value]
            )
            ->first();

        $openingBalance = (int) ($openingRow->total_debit ?? 0) - (int) ($openingRow->total_credit ?? 0);

        // 2. Lấy tổng Debit/Credit thuộc S theo từng journal_entry trong [$startDate, $endDate]
        $entryRows = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_entries.user_id', $userId)
            ->whereDate('journal_entries.effective_date', '>=', $startDate)
            ->whereDate('journal_entries.effective_date', '<=', $endDate)
            ->whereIn('journal_lines.financial_account_id', $scopeIds)
            ->groupBy('journal_entries.id', 'journal_entries.effective_date')
            ->orderBy('journal_entries.effective_date')
            ->selectRaw(
                'journal_entries.id as entry_id,
                 DATE(journal_entries.effective_date) as eff_date,
                 COALESCE(SUM(CASE WHEN journal_lines.direction = ? THEN journal_lines.base_amount_minor ELSE 0 END), 0) as debit_s,
                 COALESCE(SUM(CASE WHEN journal_lines.direction = ? THEN journal_lines.base_amount_minor ELSE 0 END), 0) as credit_s',
                [JournalDirection::Debit->value, JournalDirection::Credit->value]
            )
            ->get();

        $totalInflow = 0;
        $totalOutflow = 0;
        $dailyMap = [];

        foreach ($entryRows as $row) {
            $debitS = (int) $row->debit_s;
            $creditS = (int) $row->credit_s;
            $internalOffset = min($debitS, $creditS);

            $inflow = $debitS - $internalOffset;
            $outflow = $creditS - $internalOffset;

            $totalInflow += $inflow;
            $totalOutflow += $outflow;

            $dateKey = (string) $row->eff_date;
            if (! isset($dailyMap[$dateKey])) {
                $dailyMap[$dateKey] = ['inflow' => 0, 'outflow' => 0];
            }
            $dailyMap[$dateKey]['inflow'] += $inflow;
            $dailyMap[$dateKey]['outflow'] += $outflow;
        }

        $netCashFlow = $totalInflow - $totalOutflow;
        $closingBalance = $openingBalance + $netCashFlow;

        $dailySeries = [];
        $running = $openingBalance;
        $cursor = CarbonImmutable::parse($startDate);
        $end = CarbonImmutable::parse($endDate);

        // Giới hạn series tối đa 366 ngày để tránh phình payload nếu user chọn khoảng quá rộng
        $daysCount = $cursor->diffInDays($end) + 1;
        if ($daysCount <= 366) {
            while ($cursor->lessThanOrEqualTo($end)) {
                $d = $cursor->toDateString();
                $in = $dailyMap[$d]['inflow'] ?? 0;
                $out = $dailyMap[$d]['outflow'] ?? 0;
                $running += ($in - $out);
                $dailySeries[] = [
                    'date' => $d,
                    'inflow' => $in,
                    'outflow' => $out,
                    'net' => $in - $out,
                    'balance' => $running,
                ];
                $cursor = $cursor->addDay();
            }
        }

        return [
            'account_ids' => $scopeIds,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'opening_balance' => $openingBalance,
            'total_inflow' => $totalInflow,
            'total_outflow' => $totalOutflow,
            'net_cash_flow' => $netCashFlow,
            'closing_balance' => $closingBalance,
            'daily_series' => $dailySeries,
        ];
    }
}
