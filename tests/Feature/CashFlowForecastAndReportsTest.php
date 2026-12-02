<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Categories\Services\DefaultCategoriesService;
use App\Domain\Reports\Services\CashFlowService;
use App\Domain\Reports\Services\ForecastService;
use App\Domain\Reports\Services\ReportService;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\BillStatus;
use App\Enums\CategoryType;
use App\Enums\FinancialAccountType;
use App\Enums\RecurrenceFrequency;
use App\Enums\RecurrenceStatus;
use App\Enums\TransactionType;
use App\Models\Bill;
use App\Models\Category;
use App\Models\RecurringRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashFlowForecastAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_flow_excludes_internal_transfers_within_scope_and_preserves_closing_balance(): void
    {
        $user = User::factory()->create();
        $accountAction = app(CreateFinancialAccountAction::class);
        $txAction = app(CreateTransactionAction::class);

        $cash = $accountAction->execute($user->id, [
            'name' => 'Tiền mặt',
            'account_type' => FinancialAccountType::Cash,
            'opening_balance_minor' => 0,
        ]);

        $bank = $accountAction->execute($user->id, [
            'name' => 'Vietcombank',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 0,
        ]);

        // Số dư đầu kỳ trước 2026-12-01
        $txAction->execute($user->id, [
            'type' => TransactionType::Income,
            'title' => 'Số dư tháng 11',
            'amount_minor' => 10_000_000,
            'destination_account_id' => $bank->id,
            'effective_date' => '2026-11-25',
        ]);

        // Trong tháng 12:
        // 1. Chuyển nội bộ Bank -> Cash: 3.000.000đ (KHÔNG tính inflow/outflow khi xem cả 2)
        $txAction->execute($user->id, [
            'type' => TransactionType::Transfer,
            'title' => 'Rút tiền mặt',
            'amount_minor' => 3_000_000,
            'source_account_id' => $bank->id,
            'destination_account_id' => $cash->id,
            'effective_date' => '2026-12-02',
        ]);

        // 2. Lương vào Bank: 20.000.000đ
        $txAction->execute($user->id, [
            'type' => TransactionType::Income,
            'title' => 'Lương tháng 12',
            'amount_minor' => 20_000_000,
            'destination_account_id' => $bank->id,
            'effective_date' => '2026-12-05',
        ]);

        // 3. Chi tiêu từ Cash: 1.500.000đ
        $txAction->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Ăn uống',
            'amount_minor' => 1_500_000,
            'source_account_id' => $cash->id,
            'effective_date' => '2026-12-06',
        ]);

        $cashFlow = app(CashFlowService::class);
        $allScope = $cashFlow->analyze($user->id, '2026-12-01', '2026-12-31');

        $this->assertSame(10_000_000, $allScope['opening_balance']);
        $this->assertSame(20_000_000, $allScope['total_inflow']);
        $this->assertSame(1_500_000, $allScope['total_outflow']);
        $this->assertSame(18_500_000, $allScope['net_cash_flow']);
        $this->assertSame(28_500_000, $allScope['closing_balance']);

        // Khi thu hẹp phạm vi chỉ còn Tiền mặt, rút từ Bank -> Cash được tính là Inflow của Tiền mặt
        $cashOnly = $cashFlow->analyze($user->id, '2026-12-01', '2026-12-31', [$cash->id]);
        $this->assertSame(0, $cashOnly['opening_balance']);
        $this->assertSame(3_000_000, $cashOnly['total_inflow']);
        $this->assertSame(1_500_000, $cashOnly['total_outflow']);
        $this->assertSame(1_500_000, $cashOnly['closing_balance']);
    }

    public function test_forecast_prevents_double_counting_and_flags_deficit_risk(): void
    {
        $user = User::factory()->create();
        $bank = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Techcombank',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 3_000_000,
        ]);

        $rule = RecurringRule::create([
            'user_id' => $user->id,
            'title' => 'Tiền thuê nhà',
            'transaction_type' => TransactionType::Expense,
            'amount_minor' => 4_000_000,
            'source_account_id' => $bank->id,
            'frequency' => RecurrenceFrequency::Monthly,
            'interval_value' => 1,
            'day_of_month' => 10,
            'start_date' => '2026-12-01',
            'next_run_date' => '2026-12-10',
            'auto_post' => false,
            'status' => RecurrenceStatus::Active,
        ]);

        // Đã sinh hóa đơn cho kỳ 2026-12-10 gắn với $rule -> không được đếm trùng thêm 4tr từ $rule nữa
        Bill::create([
            'user_id' => $user->id,
            'name' => 'Tiền thuê nhà T12',
            'expected_amount_minor' => 4_000_000,
            'paid_amount_minor' => 0,
            'issue_date' => '2026-12-01',
            'due_date' => '2026-12-10',
            'status' => BillStatus::Unpaid,
            'recurring_rule_id' => $rule->id,
            'expected_account_id' => $bank->id,
        ]);

        // Lương vào ngày 2026-12-15: +10.000.000đ
        RecurringRule::create([
            'user_id' => $user->id,
            'title' => 'Nhận lương',
            'transaction_type' => TransactionType::Income,
            'amount_minor' => 10_000_000,
            'destination_account_id' => $bank->id,
            'frequency' => RecurrenceFrequency::Monthly,
            'interval_value' => 1,
            'day_of_month' => 15,
            'start_date' => '2026-12-01',
            'next_run_date' => '2026-12-15',
            'auto_post' => false,
            'status' => RecurrenceStatus::Active,
        ]);

        $forecast = app(ForecastService::class)->forecast($user->id, 20, 'baseline', '2026-12-02');

        // Chỉ trừ 4tr 1 lần (không phải 8tr), nên min_balance = 3tr - 4tr = -1tr vào 2026-12-10
        $this->assertTrue($forecast['has_deficit_risk']);
        $this->assertSame(-1_000_000, $forecast['min_balance']);
        $this->assertSame('2026-12-10', $forecast['min_balance_date']);
        $this->assertSame(9_000_000, $forecast['ending_balance']);

        // Kịch bản stress: Thu 70% (+7tr), Chi 125% (-5tr) => ending = 3 + 7 - 5 = 5tr
        $stress = app(ForecastService::class)->forecast($user->id, 20, 'stress', '2026-12-02');
        $this->assertSame(5_000_000, $stress['ending_balance']);
    }

    public function test_income_expense_report_calculates_savings_rate_and_detects_anomalies(): void
    {
        $user = User::factory()->create();
        app(DefaultCategoriesService::class)->ensureSeededForUser($user->id);

        $bank = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'ACB',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 50_000_000,
        ]);

        $food = Category::where('user_id', $user->id)->where('type', CategoryType::Expense)->firstOrFail();
        $txAction = app(CreateTransactionAction::class);

        // 3 tháng trước chi tổng 3.000.000đ -> TB 1.000.000đ/tháng
        $txAction->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Ăn uống tháng 10',
            'amount_minor' => 3_000_000,
            'source_account_id' => $bank->id,
            'category_id' => $food->id,
            'effective_date' => '2026-10-15',
        ]);

        // Tháng 12: Thu 20.000.000đ, Chi 2 lần giống nhau 1.000.000đ trong vòng 2 phút (tổng 2.000.000đ > 1.250.000đ)
        $txAction->execute($user->id, [
            'type' => TransactionType::Income,
            'title' => 'Lương',
            'amount_minor' => 20_000_000,
            'destination_account_id' => $bank->id,
            'effective_date' => '2026-12-02',
        ]);

        $txAction->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Quán ăn A',
            'amount_minor' => 1_000_000,
            'source_account_id' => $bank->id,
            'category_id' => $food->id,
            'effective_date' => '2026-12-02',
            'occurred_at' => '2026-12-02 12:00:00',
        ]);

        $txAction->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Quán ăn A',
            'amount_minor' => 1_000_000,
            'source_account_id' => $bank->id,
            'category_id' => $food->id,
            'effective_date' => '2026-12-02',
            'occurred_at' => '2026-12-02 12:02:00',
        ]);

        $report = app(ReportService::class)->incomeExpenseReport($user->id, '2026-12-01', '2026-12-31');

        $this->assertSame(20_000_000, $report['total_income']);
        $this->assertSame(2_000_000, $report['total_expense']);
        $this->assertSame(18_000_000, $report['net_savings']);
        $this->assertSame(90, $report['savings_rate']);

        $kinds = array_column($report['anomalies'], 'kind');
        $this->assertContains('category_spike', $kinds);
        $this->assertContains('duplicate_suspect', $kinds);
    }

    public function test_phase_9_routes_render_successfully(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('cash-flow.index'))->assertOk()->assertSee('Dòng Tiền');
        $this->actingAs($user)->get(route('forecast.index'))->assertOk()->assertSee('Dự Báo Dòng Tiền');
        $this->actingAs($user)->get(route('reports.index'))->assertOk()->assertSee('Báo Cáo Thu Chi');
    }
}
