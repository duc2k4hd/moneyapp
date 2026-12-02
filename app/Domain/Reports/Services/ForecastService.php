<?php

declare(strict_types=1);

namespace App\Domain\Reports\Services;

use App\Domain\Recurrence\Services\RecurrenceDateCalculator;
use App\Enums\BillStatus;
use App\Enums\DebtDirection;
use App\Enums\FinancialAccountStatus;
use App\Enums\RecurrenceStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Bill;
use App\Models\FinancialAccount;
use App\Models\RecurringOccurrence;
use App\Models\RecurringRule;
use App\Models\Transaction;
use App\Services\DateBoundaryHelper;
use App\Services\MoneyMath;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class ForecastService
{
    public function __construct(
        private readonly RecurrenceDateCalculator $dateCalculator,
    ) {}

    /**
     * Dự báo dòng tiền trong $days ngày tới (7..365) theo kịch bản: baseline | conservative | stress.
     * Chống đếm trùng nguồn dự báo theo thứ tự ưu tiên:
     * Pending Tx -> Bill/DebtSchedule/InstallmentSchedule cụ thể -> RecurringRule chưa sinh.
     *
     * @return array<string, mixed>
     */
    public function forecast(int $userId, int $days = 30, string $scenario = 'baseline', ?string $fromDate = null): array
    {
        $days = max(7, min(365, $days));
        $startDate = $fromDate ?? DateBoundaryHelper::now()->toDateString();
        $start = CarbonImmutable::parse($startDate);
        $end = $start->addDays($days);
        $endDate = $end->toDateString();

        [$inflowPct, $outflowPct] = match ($scenario) {
            'conservative' => ['90', '110'],
            'stress' => ['70', '125'],
            default => ['100', '100'],
        };

        $startingCash = (int) FinancialAccount::query()
            ->join('account_balance_projections', 'account_balance_projections.financial_account_id', '=', 'financial_accounts.id')
            ->where('financial_accounts.user_id', $userId)
            ->where('financial_accounts.status', FinancialAccountStatus::Active->value)
            ->where('financial_accounts.include_in_available_cash', true)
            ->sum('account_balance_projections.posted_balance_minor');

        $dailyEvents = [];
        $upcomingEvents = [];

        $addEvent = function (string $date, string $direction, int $rawAmount, string $title, string $source) use (&$dailyEvents, &$upcomingEvents, $inflowPct, $outflowPct): void {
            if ($rawAmount <= 0) {
                return;
            }

            $pct = $direction === 'inflow' ? $inflowPct : $outflowPct;
            $adjusted = (int) MoneyMath::roundHalfUp(bcdiv(bcmul((string) $rawAmount, $pct, 4), '100', 4), 0);

            if (! isset($dailyEvents[$date])) {
                $dailyEvents[$date] = ['inflow' => 0, 'outflow' => 0];
            }
            $dailyEvents[$date][$direction] += $adjusted;

            $upcomingEvents[] = [
                'date' => $date,
                'direction' => $direction,
                'amount' => $adjusted,
                'raw_amount' => $rawAmount,
                'title' => $title,
                'source' => $source,
            ];
        };

        // 1. Giao dịch pending đã sinh trong (startDate, endDate]
        $pendingTxs = Transaction::where('user_id', $userId)
            ->where('status', TransactionStatus::Pending)
            ->whereDate('effective_date', '>', $startDate)
            ->whereDate('effective_date', '<=', $endDate)
            ->get();

        $pendingTxIds = [];
        foreach ($pendingTxs as $tx) {
            $pendingTxIds[] = $tx->id;
            $d = $tx->effective_date->toDateString();
            if ($tx->type === TransactionType::Income) {
                $addEvent($d, 'inflow', (int) $tx->amount_minor, $tx->title, 'pending_tx');
            } elseif ($tx->type === TransactionType::Expense) {
                $addEvent($d, 'outflow', (int) $tx->amount_minor, $tx->title, 'pending_tx');
            }
        }

        // 2. Hóa đơn chưa thanh toán (unpaid, partial, overdue)
        $bills = Bill::where('user_id', $userId)
            ->whereIn('status', [BillStatus::Unpaid->value, BillStatus::Partial->value])
            ->whereDate('due_date', '>', $startDate)
            ->whereDate('due_date', '<=', $endDate)
            ->get();

        $coveredRuleDates = [];
        foreach ($bills as $bill) {
            $target = (int) ($bill->actual_amount_minor ?? $bill->expected_amount_minor);
            $remaining = max(0, $target - (int) $bill->paid_amount_minor);
            if ($remaining > 0) {
                $d = $bill->due_date->toDateString();
                $addEvent($d, 'outflow', $remaining, 'Hóa đơn: '.$bill->name, 'bill');
                if ($bill->recurring_rule_id !== null) {
                    $coveredRuleDates[$bill->recurring_rule_id.'|'.substr($d, 0, 7)] = true;
                }
            }
        }

        // 3. Lịch trả nợ đến hạn (chỉ tính nếu chưa có giao dịch)
        $debtSchedules = DB::table('debt_schedules')
            ->join('debts', 'debts.id', '=', 'debt_schedules.debt_id')
            ->where('debts.user_id', $userId)
            ->where('debt_schedules.status', 'pending')
            ->whereDate('debt_schedules.due_date', '>', $startDate)
            ->whereDate('debt_schedules.due_date', '<=', $endDate)
            ->select('debt_schedules.*', 'debts.name as debt_title', 'debts.direction')
            ->get();

        foreach ($debtSchedules as $ds) {
            $amount = (int) $ds->principal_minor + (int) $ds->interest_minor + (int) $ds->fee_minor;
            $dir = $ds->direction === DebtDirection::Receivable->value ? 'inflow' : 'outflow';
            $addEvent((string) $ds->due_date, $dir, $amount, 'Công nợ: '.$ds->debt_title, 'debt_schedule');
        }

        // 4. Lịch trả góp đến hạn
        $installmentSchedules = DB::table('installment_schedules')
            ->join('installments', 'installments.id', '=', 'installment_schedules.installment_id')
            ->where('installments.user_id', $userId)
            ->where('installment_schedules.status', 'unpaid')
            ->whereDate('installment_schedules.due_date', '>', $startDate)
            ->whereDate('installment_schedules.due_date', '<=', $endDate)
            ->select('installment_schedules.*', 'installments.name as inst_title')
            ->get();

        foreach ($installmentSchedules as $is) {
            $amount = (int) $is->principal_minor + (int) $is->interest_minor + (int) $is->fee_minor;
            $addEvent((string) $is->due_date, 'outflow', $amount, 'Trả góp: '.$is->inst_title, 'installment_schedule');
        }

        // 5. Quy tắc định kỳ chưa sinh hóa đơn/occurrence
        $rules = RecurringRule::where('user_id', $userId)
            ->where('status', RecurrenceStatus::Active)
            ->get();

        $ruleIds = $rules->pluck('id')->all();
        $existingOccurrences = $ruleIds === []
            ? collect()
            : RecurringOccurrence::whereIn('recurring_rule_id', $ruleIds)
                ->whereDate('scheduled_date', '>', $startDate)
                ->whereDate('scheduled_date', '<=', $endDate)
                ->get()
                ->groupBy('recurring_rule_id');

        foreach ($rules as $rule) {
            if (! in_array($rule->transaction_type, [TransactionType::Income, TransactionType::Expense], true)) {
                continue;
            }

            $dir = $rule->transaction_type === TransactionType::Income ? 'inflow' : 'outflow';
            $occDates = collect($existingOccurrences->get($rule->id, []))
                ->map(fn ($o) => $o->scheduled_date->toDateString())
                ->flip()
                ->all();

            $cursorDate = $rule->next_run_date?->toDateString();
            $guard = 0;
            while ($cursorDate !== null && $cursorDate <= $endDate && $guard < 400) {
                $guard++;
                if ($cursorDate > $startDate) {
                    $monthKey = $rule->id.'|'.substr($cursorDate, 0, 7);
                    if (! isset($occDates[$cursorDate]) && ! isset($coveredRuleDates[$monthKey])) {
                        $addEvent($cursorDate, $dir, (int) $rule->amount_minor, 'Định kỳ: '.$rule->title, 'recurring_rule');
                    }
                }
                $cursorDate = $this->dateCalculator->nextDate($rule, $cursorDate);
            }
        }

        usort($upcomingEvents, fn (array $a, array $b) => $a['date'] <=> $b['date']);

        $series = [];
        $running = $startingCash;
        $minBalance = $startingCash;
        $minBalanceDate = $startDate;
        $negativeDays = [];
        $totalInflow = 0;
        $totalOutflow = 0;

        for ($i = 1; $i <= $days; $i++) {
            $d = $start->addDays($i)->toDateString();
            $in = $dailyEvents[$d]['inflow'] ?? 0;
            $out = $dailyEvents[$d]['outflow'] ?? 0;
            $running = $running + $in - $out;
            $totalInflow += $in;
            $totalOutflow += $out;

            if ($running < $minBalance) {
                $minBalance = $running;
                $minBalanceDate = $d;
            }
            if ($running < 0) {
                $negativeDays[] = ['date' => $d, 'balance' => $running];
            }

            $series[] = [
                'date' => $d,
                'inflow' => $in,
                'outflow' => $out,
                'balance' => $running,
            ];
        }

        return [
            'days' => $days,
            'scenario' => $scenario,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'starting_cash' => $startingCash,
            'ending_balance' => $running,
            'total_inflow' => $totalInflow,
            'total_outflow' => $totalOutflow,
            'min_balance' => $minBalance,
            'min_balance_date' => $minBalanceDate,
            'has_deficit_risk' => $negativeDays !== [],
            'negative_days' => $negativeDays,
            'series' => $series,
            'upcoming_events' => $upcomingEvents,
        ];
    }
}
