<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Assets\Services\AssetAndNetWorthService;
use App\Domain\Assets\Services\InvestmentService;
use App\Domain\Ledger\Services\LedgerIntegrityService;
use App\Domain\Savings\Services\SavingsService;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\AssetType;
use App\Enums\FinancialAccountType;
use App\Enums\GoalStatus;
use App\Enums\SavingFundType;
use App\Enums\TransactionType;
use App\Exceptions\FinancialInvariantException;
use App\Models\BalanceSnapshot;
use App\Models\InvestmentHolding;
use App\Models\JournalEntry;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavingsAssetsAndNetWorthTest extends TestCase
{
    use RefreshDatabase;

    public function test_virtual_fund_allocation_does_not_touch_ledger_or_double_count_assets(): void
    {
        $user = User::factory()->create();
        $bank = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Vietcombank',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 10_000_000,
        ]);

        $savings = app(SavingsService::class);
        $netWorth = app(AssetAndNetWorthService::class);

        $beforeNetWorth = $netWorth->netWorthAt($user->id, '2026-12-02');
        $entriesBefore = JournalEntry::where('user_id', $user->id)->count();

        $goal = $savings->createGoal($user->id, [
            'name' => 'Quỹ du lịch Nhật Bản',
            'fund_type' => SavingFundType::VirtualAllocation,
            'financial_account_id' => $bank->id,
            'target_amount' => 15_000_000,
            'planned_monthly_amount' => 0,
        ]);

        $this->assertNull($goal->estimatedMonthsToTarget());

        $savings->allocateVirtual($user->id, $goal, 4_000_000, '2026-12-02', 'Trích tháng 12');

        $this->assertSame(6_000_000, $savings->availableUnallocatedBalance($user->id, $bank->id));
        $this->assertSame($entriesBefore, JournalEntry::where('user_id', $user->id)->count());

        $afterNetWorth = $netWorth->netWorthAt($user->id, '2026-12-02');
        $this->assertSame($beforeNetWorth['total_assets'], $afterNetWorth['total_assets']);
        $this->assertSame($beforeNetWorth['net_worth'], $afterNetWorth['net_worth']);

        $this->expectException(FinancialInvariantException::class);
        $savings->allocateVirtual($user->id, $goal, 7_000_000, '2026-12-02');
    }

    public function test_linked_saving_transfer_is_not_expense_and_interest_is_income(): void
    {
        $user = User::factory()->create();
        $accountAction = app(CreateFinancialAccountAction::class);

        $wallet = $accountAction->execute($user->id, [
            'name' => 'Tiền mặt',
            'account_type' => FinancialAccountType::Cash,
            'opening_balance_minor' => 20_000_000,
        ]);

        $savingAcc = $accountAction->execute($user->id, [
            'name' => 'Sổ tiết kiệm Techcombank',
            'account_type' => FinancialAccountType::Saving,
            'opening_balance_minor' => 0,
        ]);

        $savings = app(SavingsService::class);
        $goal = $savings->createGoal($user->id, [
            'name' => 'Quỹ khẩn cấp',
            'fund_type' => SavingFundType::LinkedAccount,
            'financial_account_id' => $savingAcc->id,
            'target_amount' => 10_000_000,
            'planned_monthly_amount' => 2_500_000,
        ]);

        $savings->depositLinked($user->id, $goal, $wallet->id, 9_500_000, '2026-12-02');
        $savings->recordInterest($user->id, $goal, 500_000, '2026-12-02');

        $goal->refresh()->load('financialAccount.balanceProjection');
        $this->assertSame(10_000_000, $goal->effectiveBalance());
        $this->assertSame(GoalStatus::Completed, $goal->status);
        $this->assertSame(0, $goal->estimatedMonthsToTarget());

        $expenseCount = Transaction::where('user_id', $user->id)
            ->where('type', TransactionType::Expense)
            ->count();
        $this->assertSame(0, $expenseCount);

        $incomeSum = (int) Transaction::where('user_id', $user->id)
            ->where('type', TransactionType::Income)
            ->sum('amount_minor');
        $this->assertSame(500_000, $incomeSum);

        $audit = app(LedgerIntegrityService::class)->verify($user->id);
        $this->assertTrue($audit['is_balanced'], json_encode($audit));
        $this->assertEmpty($audit['projection_mismatches'], json_encode($audit));
    }

    public function test_historical_net_worth_uses_historical_valuation_and_prevents_double_counting(): void
    {
        $user = User::factory()->create();
        $accountAction = app(CreateFinancialAccountAction::class);

        $invAccount = $accountAction->execute($user->id, [
            'name' => 'TK Chứng khoán SSI',
            'account_type' => FinancialAccountType::Investment,
            'opening_balance_minor' => 0,
        ]);

        app(CreateTransactionAction::class)->execute($user->id, [
            'type' => TransactionType::Income,
            'title' => 'Vốn đầu tư ban đầu',
            'amount_minor' => 50_000_000,
            'destination_account_id' => $invAccount->id,
            'effective_date' => '2026-10-15',
        ]);

        $assetService = app(AssetAndNetWorthService::class);

        // Tài sản độc lập: mua vàng ngày 2026-10-15 giá 100tr
        $gold = $assetService->createAsset($user->id, [
            'name' => 'Vàng miếng SJC',
            'asset_type' => AssetType::Gold,
            'purchase_date' => '2026-10-15',
            'purchase_price' => 100_000_000,
            'current_valuation' => 100_000_000,
        ]);

        // Tài sản gắn với tài khoản đầu tư -> chống đếm trùng (is_standalone = false)
        $linkedAsset = $assetService->createAsset($user->id, [
            'name' => 'Danh mục SSI',
            'asset_type' => AssetType::Stock,
            'financial_account_id' => $invAccount->id,
            'purchase_date' => '2026-10-15',
            'purchase_price' => 50_000_000,
            'current_valuation' => 50_000_000,
        ]);
        $this->assertFalse($linkedAsset->is_standalone);

        // Định giá hôm nay (2026-12-02) vàng tăng lên 120tr
        $assetService->recordValuation($user->id, $gold, 120_000_000, '2026-12-02', 'manual');

        // Kiểm tra Net Worth lịch sử ngày 2026-11-01 vẫn là 50tr (SSI) + 100tr (Vàng lúc đó) = 150tr
        $novSummary = $assetService->netWorthAt($user->id, '2026-11-01');
        $this->assertSame(150_000_000, $novSummary['total_assets']);
        $this->assertSame(150_000_000, $novSummary['net_worth']);

        // Kiểm tra Net Worth ngày 2026-12-02 là 50tr + 120tr = 170tr (không đếm trùng linkedAsset)
        $decSummary = $assetService->netWorthAt($user->id, '2026-12-02');
        $this->assertSame(170_000_000, $decSummary['total_assets']);
        $this->assertSame(170_000_000, $decSummary['net_worth']);
    }

    public function test_investment_weighted_average_cost_and_realized_gain_balance_ledger(): void
    {
        $user = User::factory()->create();
        $accountAction = app(CreateFinancialAccountAction::class);

        $bank = $accountAction->execute($user->id, [
            'name' => 'MB Bank',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 50_000_000,
        ]);

        $invAcc = $accountAction->execute($user->id, [
            'name' => 'TCBS',
            'account_type' => FinancialAccountType::Investment,
            'opening_balance_minor' => 0,
        ]);

        $invService = app(InvestmentService::class);
        $scale = InvestmentHolding::QUANTITY_SCALE;

        // Mua lần 1: 100 cổ phiếu VNM giá 60.000đ = 6.000.000đ
        $invService->buy($user->id, $invAcc->id, $bank->id, 'VNM', 'Vinamilk', AssetType::Stock, 100 * $scale, 60_000, 0, '2026-12-01');
        // Mua lần 2: 100 cổ phiếu VNM giá 80.000đ = 8.000.000đ -> Avg Cost = 70.000đ
        $invService->buy($user->id, $invAcc->id, $bank->id, 'VNM', 'Vinamilk', AssetType::Stock, 100 * $scale, 80_000, 0, '2026-12-01');

        $holding = InvestmentHolding::where('user_id', $user->id)->where('symbol', 'VNM')->firstOrFail();
        $this->assertSame(200 * $scale, $holding->quantity_scaled);
        $this->assertSame(70_000, $holding->avg_cost_minor);
        $this->assertSame(14_000_000, $holding->total_cost_minor);

        // Bán 100 cổ phiếu giá 90.000đ, phí 100.000đ -> Proceeds = 8.900.000đ, Cost = 7.000.000đ -> Realized Gain = 1.900.000đ
        $sellTx = $invService->sell($user->id, $holding, $bank->id, 100 * $scale, 90_000, 100_000, '2026-12-02');
        $this->assertSame(1_900_000, $sellTx->realized_gain_minor);

        $holding->refresh();
        $this->assertSame(100 * $scale, $holding->quantity_scaled);
        $this->assertSame(7_000_000, $holding->total_cost_minor);
        $this->assertSame(1_900_000, $holding->realized_gain_minor);

        $audit = app(LedgerIntegrityService::class)->verify($user->id);
        $this->assertTrue($audit['is_balanced'], json_encode($audit));
        $this->assertEmpty($audit['projection_mismatches'], json_encode($audit));
    }

    public function test_savings_assets_and_net_worth_pages_and_snapshot_endpoint_work(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('savings.index'))
            ->assertOk()
            ->assertSee('Tiết Kiệm');

        $this->actingAs($user)
            ->get(route('assets.index'))
            ->assertOk()
            ->assertSee('Tài Sản');

        $this->actingAs($user)
            ->get(route('net-worth.index'))
            ->assertOk()
            ->assertSee('Giá Trị Tài Sản Ròng');

        $this->actingAs($user)
            ->post(route('net-worth.snapshots.store'), ['snapshot_date' => '2026-12-02'])
            ->assertRedirect(route('net-worth.index'));

        $this->assertSame(1, BalanceSnapshot::where('user_id', $user->id)->count());
    }
}
