<?php

declare(strict_types=1);

namespace App\Domain\Planning\Services;

use App\Enums\JournalDirection;
use App\Enums\LedgerAccountType;
use App\Enums\PlanPeriodType;
use App\Models\Budget;
use App\Models\BudgetAlertLog;
use App\Models\BudgetPeriod;
use App\Models\Category;
use App\Models\JournalLine;
use App\Services\DateBoundaryHelper;
use App\Services\MoneyMath;
use Illuminate\Database\QueryException;

final class BudgetEvaluationService
{
    /**
     * Đảm bảo có BudgetPeriod cho kỳ hiện tại của ngân sách.
     */
    public function getOrCreateCurrentPeriod(Budget $budget, int $monthStartDay = 1): BudgetPeriod
    {
        $now = DateBoundaryHelper::now();
        [$start, $end] = $this->resolvePeriodRange($budget, $now->year, $now->month, $now->toDateString(), $monthStartDay);

        $existing = BudgetPeriod::query()
            ->where('budget_id', $budget->id)
            ->whereDate('period_start', $start)
            ->whereDate('period_end', $end)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return BudgetPeriod::create([
            'budget_id' => $budget->id,
            'period_start' => $start,
            'period_end' => $end,
            'base_limit_minor' => $budget->limit_amount_minor,
            'rollover_amount_minor' => 0,
            'effective_limit_minor' => $budget->limit_amount_minor,
            'status' => 'open',
        ]);
    }

    /**
     * Tính toán số tiền đã dùng, còn lại, vượt hạn mức và % sử dụng cho một kỳ ngân sách.
     *
     * @return array{
     *     effective_limit_minor: int,
     *     spent_minor: int,
     *     remaining_minor: int,
     *     overspent_minor: int,
     *     utilization_pct: ?string,
     *     status_level: string
     * }
     */
    public function evaluatePeriod(Budget $budget, BudgetPeriod $period): array
    {
        $budget->loadMissing('rules');
        $categoryIds = $this->expandCategoryTargets($budget);
        $accountIds = $budget->rules->where('rule_type', 'account')->pluck('target_id')->map(fn ($id) => (int) $id)->all();

        $query = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->leftJoin('transaction_reversals', 'transaction_reversals.original_entry_id', '=', 'journal_entries.id')
            ->where('journal_entries.user_id', $budget->user_id)
            ->whereNull('transaction_reversals.id')
            ->where('journal_entries.entry_type', '!=', 'reversal')
            ->where('ledger_accounts.type', LedgerAccountType::Expense->value)
            ->whereBetween('journal_entries.effective_date', [
                $period->period_start->toDateString(),
                $period->period_end->toDateString(),
            ]);

        if ($categoryIds !== []) {
            $query->whereIn('journal_lines.category_id', $categoryIds);
        }

        if ($accountIds !== []) {
            $query->whereIn('journal_entries.transaction_id', function ($sub) use ($accountIds): void {
                $sub->select('id')
                    ->from('transactions')
                    ->whereIn('source_account_id', $accountIds);
            });
        }

        $rows = $query->groupBy('journal_lines.direction')
            ->selectRaw('journal_lines.direction, SUM(journal_lines.base_amount_minor) as total')
            ->get();

        $spentMinor = 0;
        foreach ($rows as $row) {
            $dir = $row->direction instanceof JournalDirection ? $row->direction : JournalDirection::from((string) $row->direction);
            $spentMinor += $dir === JournalDirection::Debit ? (int) $row->total : -(int) $row->total;
        }

        $effectiveLimit = (int) $period->effective_limit_minor;
        $remaining = $effectiveLimit - $spentMinor;
        $overspent = max(0, $spentMinor - $effectiveLimit);

        // Hạn mức bằng 0 -> trả null, tuyệt đối không chia cho 0
        $utilizationPct = MoneyMath::percentage($spentMinor, $effectiveLimit, 1);

        $statusLevel = 'normal';
        if ($utilizationPct !== null) {
            if (bccomp($utilizationPct, '100', 1) > 0) {
                $statusLevel = 'exceeded';
            } elseif (bccomp($utilizationPct, '80', 1) >= 0) {
                $statusLevel = 'warning';
            }
        } elseif ($spentMinor > 0) {
            $statusLevel = 'exceeded';
        }

        return [
            'effective_limit_minor' => $effectiveLimit,
            'spent_minor' => $spentMinor,
            'remaining_minor' => $remaining,
            'overspent_minor' => $overspent,
            'utilization_pct' => $utilizationPct,
            'status_level' => $statusLevel,
        ];
    }

    /**
     * Kiểm tra và ghi nhận ngưỡng cảnh báo (chống gửi trùng mỗi ngưỡng 1 lần/kỳ).
     *
     * @return list<int> Danh sách ngưỡng vừa mới kích hoạt
     */
    public function checkAndRecordAlerts(Budget $budget, BudgetPeriod $period): array
    {
        $eval = $this->evaluatePeriod($budget, $period);
        if ($eval['utilization_pct'] === null) {
            return [];
        }

        $thresholds = $budget->alert_thresholds ?? [50, 80, 100];
        $triggered = [];

        foreach ($thresholds as $threshold) {
            $thresholdInt = (int) $threshold;
            if (bccomp($eval['utilization_pct'], (string) $thresholdInt, 1) >= 0) {
                if ($this->recordAlertOnce($period->id, $thresholdInt)) {
                    $triggered[] = $thresholdInt;
                }
            }
        }

        if (bccomp($eval['utilization_pct'], '100', 1) > 0) {
            if ($this->recordAlertOnce($period->id, 101)) {
                $triggered[] = 101;
            }
        }

        return $triggered;
    }

    private function recordAlertOnce(int $periodId, int $threshold): bool
    {
        try {
            BudgetAlertLog::create([
                'budget_period_id' => $periodId,
                'threshold_percent' => $threshold,
                'triggered_at' => now('UTC'),
            ]);

            return true;
        } catch (QueryException) {
            // Đã kích hoạt ngưỡng này trong kỳ rồi
            return false;
        }
    }

    /**
     * @return list<int>
     */
    private function expandCategoryTargets(Budget $budget): array
    {
        $rootIds = $budget->rules->where('rule_type', 'category')->pluck('target_id')->map(fn ($id) => (int) $id)->all();
        if ($rootIds === []) {
            return [];
        }

        $childIds = Category::query()
            ->where('user_id', $budget->user_id)
            ->whereIn('parent_id', $rootIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return array_values(array_unique([...$rootIds, ...$childIds]));
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolvePeriodRange(Budget $budget, int $year, int $month, string $today, int $monthStartDay): array
    {
        return match ($budget->period_type) {
            PlanPeriodType::Daily => [$today, $today],
            PlanPeriodType::Weekly => array_values(DateBoundaryHelper::weekRange($today)),
            PlanPeriodType::Event => [
                $budget->start_date->toDateString(),
                ($budget->end_date ?? $budget->start_date)->toDateString(),
            ],
            default => array_values(DateBoundaryHelper::monthCycleRange($year, $month, $monthStartDay)),
        };
    }
}
