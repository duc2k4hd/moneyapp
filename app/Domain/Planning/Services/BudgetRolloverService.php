<?php

declare(strict_types=1);

namespace App\Domain\Planning\Services;

use App\Enums\BudgetRolloverMode;
use App\Models\Budget;
use App\Models\BudgetPeriod;
use App\Models\BudgetRollover;
use Illuminate\Support\Facades\DB;

/**
 * Chuyển số dư ngân sách giữa các kỳ. Không bao giờ thay đổi Ledger hay số dư ví thật.
 */
final class BudgetRolloverService
{
    public function __construct(
        private readonly BudgetEvaluationService $evaluator,
    ) {}

    public function closeAndRollover(
        Budget $budget,
        BudgetPeriod $currentPeriod,
        string $nextStart,
        string $nextEnd,
    ): BudgetPeriod {
        return DB::transaction(function () use ($budget, $currentPeriod, $nextStart, $nextEnd): BudgetPeriod {
            $eval = $this->evaluator->evaluatePeriod($budget, $currentPeriod);
            $remaining = $eval['remaining_minor'];

            $rolloverAmount = match ($budget->rollover_mode) {
                BudgetRolloverMode::None => 0,
                BudgetRolloverMode::SurplusOnly => max(0, $remaining),
                BudgetRolloverMode::SurplusAndDeficit => $remaining,
            };

            if ($budget->rollover_cap_minor !== null && $rolloverAmount > $budget->rollover_cap_minor) {
                $rolloverAmount = $budget->rollover_cap_minor;
            }

            $currentPeriod->update(['status' => 'closed']);

            $effectiveNext = max(0, $budget->limit_amount_minor + $rolloverAmount);

            $nextPeriod = BudgetPeriod::create([
                'budget_id' => $budget->id,
                'period_start' => $nextStart,
                'period_end' => $nextEnd,
                'base_limit_minor' => $budget->limit_amount_minor,
                'rollover_amount_minor' => $rolloverAmount,
                'effective_limit_minor' => $effectiveNext,
                'status' => 'open',
            ]);

            if ($rolloverAmount !== 0) {
                BudgetRollover::create([
                    'from_period_id' => $currentPeriod->id,
                    'to_period_id' => $nextPeriod->id,
                    'amount_minor' => $rolloverAmount,
                ]);
            }

            return $nextPeriod;
        });
    }
}
