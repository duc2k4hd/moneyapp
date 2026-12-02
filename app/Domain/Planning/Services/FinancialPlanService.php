<?php

declare(strict_types=1);

namespace App\Domain\Planning\Services;

use App\Enums\JournalDirection;
use App\Enums\LedgerAccountType;
use App\Enums\PlanItemType;
use App\Enums\PlanPeriodType;
use App\Models\FinancialPlan;
use App\Models\FinancialPlanItem;
use App\Models\JournalLine;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class FinancialPlanService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createPlan(int $userId, array $data): FinancialPlan
    {
        return FinancialPlan::create([
            'user_id' => $userId,
            'title' => (string) $data['title'],
            'period_type' => $data['period_type'] ?? PlanPeriodType::Monthly,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'status' => 'active',
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function clonePlan(FinancialPlan $source, string $newTitle, string $newStart, string $newEnd): FinancialPlan
    {
        return DB::transaction(function () use ($source, $newTitle, $newStart, $newEnd): FinancialPlan {
            $newPlan = FinancialPlan::create([
                'user_id' => $source->user_id,
                'title' => $newTitle,
                'period_type' => $source->period_type,
                'start_date' => $newStart,
                'end_date' => $newEnd,
                'status' => 'active',
                'notes' => $source->notes,
            ]);

            $startCarbon = CarbonImmutable::parse($newStart);
            $endCarbon = CarbonImmutable::parse($newEnd);

            foreach ($source->items as $item) {
                $dayOffset = $source->start_date->diffInDays($item->planned_date, false);
                $targetDate = $startCarbon->addDays(max(0, $dayOffset));
                if ($targetDate->gt($endCarbon)) {
                    $targetDate = $endCarbon;
                }

                FinancialPlanItem::create([
                    'financial_plan_id' => $newPlan->id,
                    'item_type' => $item->item_type,
                    'title' => $item->title,
                    'category_id' => $item->category_id,
                    'financial_account_id' => $item->financial_account_id,
                    'planned_amount_minor' => $item->planned_amount_minor,
                    'planned_date' => $targetDate->toDateString(),
                    'status' => 'planned',
                ]);
            }

            return $newPlan->load('items');
        });
    }

    /**
     * Chỉ chuyển các mục dự kiến (status = planned) chưa thực hiện sang kế hoạch tiếp theo;
     * tuyệt đối không thay đổi ngày của giao dịch đã phát sinh.
     */
    public function carryOverUncompleted(FinancialPlan $fromPlan, FinancialPlan $toPlan): int
    {
        return DB::transaction(function () use ($fromPlan, $toPlan): int {
            $items = $fromPlan->items()->where('status', 'planned')->get();
            $count = 0;

            foreach ($items as $item) {
                FinancialPlanItem::create([
                    'financial_plan_id' => $toPlan->id,
                    'item_type' => $item->item_type,
                    'title' => $item->title,
                    'category_id' => $item->category_id,
                    'financial_account_id' => $item->financial_account_id,
                    'planned_amount_minor' => $item->planned_amount_minor,
                    'planned_date' => $toPlan->start_date->toDateString(),
                    'status' => 'planned',
                    'carried_from_item_id' => $item->id,
                ]);

                $item->update(['status' => 'carried_over']);
                $count++;
            }

            return $count;
        });
    }

    /**
     * @return array{
     *     planned_income_minor: int,
     *     planned_expense_minor: int,
     *     actual_income_minor: int,
     *     actual_expense_minor: int
     * }
     */
    public function compareWithActual(FinancialPlan $plan): array
    {
        $plan->loadMissing('items');

        $plannedIncome = (int) $plan->items->where('item_type', PlanItemType::ExpectedIncome)->sum('planned_amount_minor');
        $plannedExpense = (int) $plan->items->whereIn('item_type', [
            PlanItemType::ExpectedExpense,
            PlanItemType::BillObligation,
        ])->sum('planned_amount_minor');

        $rows = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->leftJoin('transaction_reversals', 'transaction_reversals.original_entry_id', '=', 'journal_entries.id')
            ->where('journal_entries.user_id', $plan->user_id)
            ->whereNull('transaction_reversals.id')
            ->where('journal_entries.entry_type', '!=', 'reversal')
            ->whereBetween('journal_entries.effective_date', [$plan->start_date->toDateString(), $plan->end_date->toDateString()])
            ->whereIn('ledger_accounts.type', [LedgerAccountType::Income->value, LedgerAccountType::Expense->value])
            ->groupBy('ledger_accounts.type', 'journal_lines.direction')
            ->selectRaw('ledger_accounts.type as acct_type, journal_lines.direction, SUM(journal_lines.base_amount_minor) as total')
            ->get();

        $actualIncome = 0;
        $actualExpense = 0;
        foreach ($rows as $row) {
            $dir = $row->direction instanceof JournalDirection ? $row->direction : JournalDirection::from((string) $row->direction);
            $amt = (int) $row->total;
            if ((string) $row->acct_type === LedgerAccountType::Income->value) {
                $actualIncome += $dir === JournalDirection::Credit ? $amt : -$amt;
            } else {
                $actualExpense += $dir === JournalDirection::Debit ? $amt : -$amt;
            }
        }

        return [
            'planned_income_minor' => $plannedIncome,
            'planned_expense_minor' => $plannedExpense,
            'actual_income_minor' => $actualIncome,
            'actual_expense_minor' => $actualExpense,
        ];
    }
}
