<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Categories\Services\DefaultCategoriesService;
use App\Domain\Planning\Services\BudgetEvaluationService;
use App\Domain\Planning\Services\BudgetRolloverService;
use App\Domain\Planning\Services\FinancialPlanService;
use App\Domain\Transactions\Actions\CreateRefundAction;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\BudgetRolloverMode;
use App\Enums\CategoryType;
use App\Enums\FinancialAccountType;
use App\Enums\PlanItemType;
use App\Enums\PlanPeriodType;
use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\BudgetRule;
use App\Models\Category;
use App\Models\FinancialPlanItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetAndPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_budget_handles_zero_limit_refund_and_excludes_internal_transfer(): void
    {
        $user = User::factory()->create();
        app(DefaultCategoriesService::class)->ensureSeededForUser($user->id);

        $bank = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Vietcombank',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 10_000_000,
            'opening_date' => '2026-12-01',
        ]);
        $cash = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Tiền mặt',
            'account_type' => FinancialAccountType::Cash,
            'opening_balance_minor' => 2_000_000,
            'opening_date' => '2026-12-01',
        ]);

        $foodCat = Category::where('user_id', $user->id)->where('name', 'Ăn Uống')->firstOrFail();
        $today = now('Asia/Ho_Chi_Minh')->toDateString();

        // Ngân sách Ăn Uống = 1.000.000đ
        $budget = Budget::create([
            'user_id' => $user->id,
            'name' => 'Ngân sách Ăn uống',
            'period_type' => PlanPeriodType::Monthly,
            'limit_amount_minor' => 1_000_000,
            'rollover_mode' => BudgetRolloverMode::SurplusOnly,
            'alert_thresholds' => [50, 80, 100],
            'start_date' => $today,
        ]);
        BudgetRule::create(['budget_id' => $budget->id, 'rule_type' => 'category', 'target_id' => $foodCat->id]);

        // Chi 850k (85% -> kích hoạt ngưỡng 50% và 80%)
        $tx = app(CreateTransactionAction::class)->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Tiệc gia đình',
            'amount_minor' => 850_000,
            'source_account_id' => $cash->id,
            'category_id' => $foodCat->id,
            'effective_date' => $today,
        ]);

        // Chuyển tiền nội bộ 2.000.000đ KHÔNG được tính vào chi tiêu ngân sách
        app(CreateTransactionAction::class)->execute($user->id, [
            'type' => TransactionType::Transfer,
            'title' => 'Rút ATM',
            'amount_minor' => 2_000_000,
            'source_account_id' => $bank->id,
            'destination_account_id' => $cash->id,
            'effective_date' => $today,
        ]);

        $evaluator = app(BudgetEvaluationService::class);
        $period = $evaluator->getOrCreateCurrentPeriod($budget);
        $eval = $evaluator->evaluatePeriod($budget, $period);

        $this->assertSame(850_000, $eval['spent_minor']);
        $this->assertSame(150_000, $eval['remaining_minor']);
        $this->assertSame('85.0', $eval['utilization_pct']);

        // Cảnh báo ngưỡng 50 & 80 chỉ kích hoạt 1 lần
        $firstAlerts = $evaluator->checkAndRecordAlerts($budget, $period);
        $this->assertSame([50, 80], $firstAlerts);
        $this->assertSame([], $evaluator->checkAndRecordAlerts($budget, $period));

        // Hoàn tiền 50k -> chi tiêu ròng ngân sách giảm còn 800k
        app(CreateRefundAction::class)->execute($tx, $user->id, [
            'amount_minor' => 50_000,
            'effective_date' => $today,
        ]);

        $afterRefund = $evaluator->evaluatePeriod($budget, $period);
        $this->assertSame(800_000, $afterRefund['spent_minor']);
        $this->assertSame(200_000, $afterRefund['remaining_minor']);

        // Rollover 200k sang kỳ sau không đổi số dư ví
        $nextPeriod = app(BudgetRolloverService::class)->closeAndRollover($budget, $period, '2027-01-01', '2027-01-31');
        $this->assertSame(200_000, $nextPeriod->rollover_amount_minor);
        $this->assertSame(1_200_000, $nextPeriod->effective_limit_minor);
        $this->assertSame(8_000_000, $bank->fresh()->currentBalanceMinor());

        // Ngân sách hạn mức 0đ trả utilization_pct = null (không lỗi chia 0)
        $zeroBudget = Budget::create([
            'user_id' => $user->id,
            'name' => 'Ngân sách 0đ',
            'period_type' => PlanPeriodType::Monthly,
            'limit_amount_minor' => 0,
            'rollover_mode' => BudgetRolloverMode::None,
            'start_date' => $today,
        ]);
        $zeroPeriod = $evaluator->getOrCreateCurrentPeriod($zeroBudget);
        $this->assertNull($evaluator->evaluatePeriod($zeroBudget, $zeroPeriod)['utilization_pct']);
    }

    public function test_financial_plan_compares_with_actual_and_carries_over_uncompleted_items(): void
    {
        $user = User::factory()->create();
        app(DefaultCategoriesService::class)->ensureSeededForUser($user->id);

        $bank = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Vietcombank',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 5_000_000,
            'opening_date' => '2026-12-01',
        ]);
        $salaryCat = Category::where('user_id', $user->id)->where('type', CategoryType::Income)->firstOrFail();

        $planService = app(FinancialPlanService::class);
        $planDec = $planService->createPlan($user->id, [
            'title' => 'Kế hoạch T12',
            'period_type' => PlanPeriodType::Monthly,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]);

        FinancialPlanItem::create([
            'financial_plan_id' => $planDec->id,
            'item_type' => PlanItemType::ExpectedIncome,
            'title' => 'Lương T12',
            'planned_amount_minor' => 15_000_000,
            'planned_date' => '2026-12-10',
            'status' => 'completed',
        ]);
        FinancialPlanItem::create([
            'financial_plan_id' => $planDec->id,
            'item_type' => PlanItemType::ExpectedExpense,
            'title' => 'Mua bàn làm việc',
            'planned_amount_minor' => 2_500_000,
            'planned_date' => '2026-12-20',
            'status' => 'planned',
        ]);

        app(CreateTransactionAction::class)->execute($user->id, [
            'type' => TransactionType::Income,
            'title' => 'Nhận lương T12',
            'amount_minor' => 15_000_000,
            'destination_account_id' => $bank->id,
            'category_id' => $salaryCat->id,
            'effective_date' => '2026-12-10',
        ]);

        $comparison = $planService->compareWithActual($planDec);
        $this->assertSame(15_000_000, $comparison['planned_income_minor']);
        $this->assertSame(15_000_000, $comparison['actual_income_minor']);
        $this->assertSame(2_500_000, $comparison['planned_expense_minor']);
        $this->assertSame(0, $comparison['actual_expense_minor']);

        // Carry-over sang T1 chỉ chuyển mục 'planned'
        $planJan = $planService->createPlan($user->id, [
            'title' => 'Kế hoạch T1',
            'period_type' => PlanPeriodType::Monthly,
            'start_date' => '2027-01-01',
            'end_date' => '2027-01-31',
        ]);
        $moved = $planService->carryOverUncompleted($planDec, $planJan);
        $this->assertSame(1, $moved);
        $this->assertSame(1, $planJan->items()->count());
    }
}
