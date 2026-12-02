<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Categories\Services\DefaultCategoriesService;
use App\Domain\Ledger\Services\LedgerIntegrityService;
use App\Domain\Transactions\Actions\CreateRefundAction;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Domain\Transactions\Actions\UpdateTransactionAction;
use App\Domain\Transactions\Actions\VoidTransactionAction;
use App\Enums\CategoryType;
use App\Enums\FinancialAccountType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Exceptions\FinancialInvariantException;
use App\Exceptions\StaleObjectException;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_and_pending_transactions_do_not_change_account_balance(): void
    {
        $user = User::factory()->create();
        app(DefaultCategoriesService::class)->ensureSeededForUser($user->id);
        $wallet = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Ví mặt',
            'account_type' => FinancialAccountType::Cash,
            'opening_balance_minor' => 1_000_000,
            'opening_date' => '2026-12-01',
        ]);
        $cat = Category::where('user_id', $user->id)->where('type', CategoryType::Expense)->firstOrFail();

        $txAction = app(CreateTransactionAction::class);

        $txAction->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Nháp',
            'amount_minor' => 200_000,
            'source_account_id' => $wallet->id,
            'category_id' => $cat->id,
            'status' => TransactionStatus::Draft,
        ]);

        $txAction->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Chờ xác nhận',
            'amount_minor' => 300_000,
            'source_account_id' => $wallet->id,
            'category_id' => $cat->id,
            'status' => TransactionStatus::Pending,
        ]);

        $this->assertSame(1_000_000, $wallet->fresh()->currentBalanceMinor());
    }

    public function test_split_transaction_validates_sum_and_updates_balance_once(): void
    {
        $user = User::factory()->create();
        app(DefaultCategoriesService::class)->ensureSeededForUser($user->id);
        $wallet = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Vietcombank',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 2_000_000,
            'opening_date' => '2026-12-01',
        ]);
        $cats = Category::where('user_id', $user->id)->where('type', CategoryType::Expense)->limit(3)->get();
        $txAction = app(CreateTransactionAction::class);

        $tx = $txAction->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Đi siêu thị',
            'amount_minor' => 500_000,
            'source_account_id' => $wallet->id,
            'splits' => [
                ['category_id' => $cats[0]->id, 'amount_minor' => 300_000],
                ['category_id' => $cats[1]->id, 'amount_minor' => 150_000],
                ['category_id' => $cats[2]->id, 'amount_minor' => 50_000],
            ],
        ]);

        $this->assertCount(3, $tx->splits);
        $this->assertSame(1_500_000, $wallet->fresh()->currentBalanceMinor());
        $this->assertTrue(app(LedgerIntegrityService::class)->verify($user->id)['is_balanced']);

        // Tổng split không khớp -> bị chặn
        $this->expectException(FinancialInvariantException::class);
        $txAction->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Split sai',
            'amount_minor' => 500_000,
            'source_account_id' => $wallet->id,
            'splits' => [
                ['category_id' => $cats[0]->id, 'amount_minor' => 300_000],
                ['category_id' => $cats[1]->id, 'amount_minor' => 100_000],
            ],
        ]);
    }

    public function test_edit_and_void_posted_transaction_uses_reversal_and_optimistic_lock(): void
    {
        $user = User::factory()->create();
        app(DefaultCategoriesService::class)->ensureSeededForUser($user->id);
        $wallet = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Ví mặt',
            'account_type' => FinancialAccountType::Cash,
            'opening_balance_minor' => 1_000_000,
            'opening_date' => '2026-12-01',
        ]);
        $cat = Category::where('user_id', $user->id)->where('type', CategoryType::Expense)->firstOrFail();

        $tx = app(CreateTransactionAction::class)->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Ăn trưa',
            'amount_minor' => 100_000,
            'source_account_id' => $wallet->id,
            'category_id' => $cat->id,
        ]);

        $this->assertSame(900_000, $wallet->fresh()->currentBalanceMinor());

        // Sửa từ 100k thành 150k -> tạo reversal + bút toán mới
        $updated = app(UpdateTransactionAction::class)->execute($tx, ['amount_minor' => 150_000], 1);
        $this->assertSame(850_000, $wallet->fresh()->currentBalanceMinor());
        $this->assertSame(2, $updated->version);

        // Hủy giao dịch -> tạo reversal, trả số dư về 1.000.000
        app(VoidTransactionAction::class)->execute($updated, $user->id, 'Nhập nhầm');
        $this->assertSame(1_000_000, $wallet->fresh()->currentBalanceMinor());
        $this->assertSame(TransactionStatus::Voided, $updated->fresh()->status);
        $this->assertTrue(app(LedgerIntegrityService::class)->verify($user->id)['is_balanced']);

        // Optimistic lock kiểm tra khi dùng version cũ trên giao dịch mới
        $tx2 = app(CreateTransactionAction::class)->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Cà phê',
            'amount_minor' => 50_000,
            'source_account_id' => $wallet->id,
            'category_id' => $cat->id,
        ]);
        app(UpdateTransactionAction::class)->execute($tx2, ['amount_minor' => 60_000], 1);
        $this->expectException(StaleObjectException::class);
        app(UpdateTransactionAction::class)->execute($tx2, ['amount_minor' => 70_000], 1);
    }

    public function test_refund_reduces_net_expense_and_blocks_over_refund(): void
    {
        $user = User::factory()->create();
        app(DefaultCategoriesService::class)->ensureSeededForUser($user->id);
        $wallet = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Ví mặt',
            'account_type' => FinancialAccountType::Cash,
            'opening_balance_minor' => 2_000_000,
            'opening_date' => '2026-12-01',
        ]);
        $cat = Category::where('user_id', $user->id)->where('type', CategoryType::Expense)->firstOrFail();

        $expense = app(CreateTransactionAction::class)->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Ăn uống',
            'amount_minor' => 100_000,
            'source_account_id' => $wallet->id,
            'category_id' => $cat->id,
            'effective_date' => now('Asia/Ho_Chi_Minh')->toDateString(),
        ]);

        app(CreateRefundAction::class)->execute($expense, $user->id, ['amount_minor' => 40_000]);
        $this->assertSame(1_940_000, $wallet->fresh()->currentBalanceMinor());
        $this->assertSame(60_000, $expense->fresh()->refundableRemainingMinor());

        // Kiểm tra Dashboard tính chi tiêu ròng = 60.000 (không tăng thu nhập)
        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertOk();
        $response->assertSee('60.000 ₫');

        // Hoàn vượt 60k còn lại -> từ chối
        $this->expectException(FinancialInvariantException::class);
        app(CreateRefundAction::class)->execute($expense->fresh(), $user->id, ['amount_minor' => 70_000]);
    }
}
