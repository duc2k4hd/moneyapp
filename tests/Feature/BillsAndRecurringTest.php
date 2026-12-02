<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Bills\Services\BillService;
use App\Domain\Categories\Services\DefaultCategoriesService;
use App\Domain\Recurrence\Services\RecurrenceDateCalculator;
use App\Domain\Recurrence\Services\RecurringEngineService;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\BillStatus;
use App\Enums\CategoryType;
use App\Enums\FinancialAccountType;
use App\Enums\OccurrenceStatus;
use App\Enums\RecurrenceFrequency;
use App\Enums\RecurrenceStatus;
use App\Enums\TransactionType;
use App\Models\Bill;
use App\Models\Category;
use App\Models\RecurringOccurrence;
use App\Models\RecurringRule;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillsAndRecurringTest extends TestCase
{
    use RefreshDatabase;

    public function test_recurrence_calculator_handles_day_31_across_leap_and_non_leap_february(): void
    {
        $calc = app(RecurrenceDateCalculator::class);
        $rule = new RecurringRule([
            'frequency' => RecurrenceFrequency::Monthly,
            'interval_value' => 1,
            'day_of_month' => 31,
            'is_end_of_month' => false,
            'start_date' => '2024-01-31',
        ]);

        // Năm nhuận 2024: 31/01 -> 29/02 -> 31/03
        $feb2024 = $calc->nextDate($rule, '2024-01-31');
        $this->assertSame('2024-02-29', $feb2024);
        $this->assertSame('2024-03-31', $calc->nextDate($rule, $feb2024));

        // Năm thường 2025: 31/01 -> 28/02 -> 31/03
        $feb2025 = $calc->nextDate($rule, '2025-01-31');
        $this->assertSame('2025-02-28', $feb2025);
        $this->assertSame('2025-03-31', $calc->nextDate($rule, $feb2025));
    }

    public function test_recurring_engine_is_idempotent_and_creates_pending_until_confirmed(): void
    {
        $user = User::factory()->create();
        app(DefaultCategoriesService::class)->ensureSeededForUser($user->id);

        $bank = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Vietcombank',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 10_000_000,
            'opening_date' => '2026-11-01',
        ]);
        $salaryCat = Category::where('user_id', $user->id)->where('type', CategoryType::Income)->firstOrFail();

        $rule = RecurringRule::create([
            'user_id' => $user->id,
            'title' => 'Nhận lương tháng',
            'transaction_type' => TransactionType::Income,
            'amount_minor' => 15_000_000,
            'destination_account_id' => $bank->id,
            'category_id' => $salaryCat->id,
            'frequency' => RecurrenceFrequency::Monthly,
            'interval_value' => 1,
            'day_of_month' => 1,
            'start_date' => '2026-12-01',
            'next_run_date' => '2026-12-01',
            'auto_post' => false,
            'status' => RecurrenceStatus::Active,
        ]);

        // Chạy 2 lần liên tiếp tới ngày 2026-12-02 -> chỉ sinh đúng 1 occurrence
        $this->artisan('moneyapp:generate-recurring-occurrences', ['--date' => '2026-12-02'])->assertExitCode(0);
        $this->artisan('moneyapp:generate-recurring-occurrences', ['--date' => '2026-12-02'])->assertExitCode(0);

        $this->assertSame(1, RecurringOccurrence::where('recurring_rule_id', $rule->id)->count());
        // Số dư chưa tự động cộng lương khi còn pending
        $this->assertSame(10_000_000, $bank->fresh()->currentBalanceMinor());

        // Xác nhận đã nhận lương -> cộng vào Ledger & số dư tăng 15M
        $occurrence = RecurringOccurrence::where('recurring_rule_id', $rule->id)->firstOrFail();
        app(RecurringEngineService::class)->confirmOccurrence($occurrence, $user->id);

        $this->assertSame(OccurrenceStatus::Confirmed, $occurrence->fresh()->status);
        $this->assertSame(25_000_000, $bank->fresh()->currentBalanceMinor());
    }

    public function test_bill_partial_payments_link_existing_transaction_and_overdue_status(): void
    {
        $user = User::factory()->create();
        app(DefaultCategoriesService::class)->ensureSeededForUser($user->id);

        $bank = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Vietcombank',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 5_000_000,
            'opening_date' => '2026-11-01',
        ]);
        $cat = Category::where('user_id', $user->id)->where('type', CategoryType::Expense)->firstOrFail();

        $bill = Bill::create([
            'user_id' => $user->id,
            'name' => 'Tiền điện tháng 11',
            'category_id' => $cat->id,
            'expected_amount_minor' => 1_000_000,
            'due_date' => '2026-11-30',
            'status' => BillStatus::Unpaid,
        ]);

        $this->assertTrue($bill->isOverdue('2026-12-02'));

        $billService = app(BillService::class);
        // Trả đợt 1: 400k
        $billService->payBill($bill, $user->id, 400_000, $bank->id, '2026-12-01');
        $bill->refresh();
        $this->assertSame(BillStatus::Partial, $bill->status);
        $this->assertSame(600_000, $bill->remainingAmountMinor());

        // Liên kết một giao dịch 600k đã nhập thủ công trước đó (không tạo thêm giao dịch)
        $manualTx = app(CreateTransactionAction::class)->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Trả nốt tiền điện',
            'amount_minor' => 600_000,
            'source_account_id' => $bank->id,
            'category_id' => $cat->id,
            'effective_date' => '2026-12-02',
        ]);

        $countBeforeLink = Transaction::count();
        $billService->linkExistingTransaction($bill, $manualTx);

        $this->assertSame($countBeforeLink, Transaction::count());
        $bill->refresh();
        $this->assertSame(BillStatus::Paid, $bill->status);
        $this->assertFalse($bill->isOverdue('2026-12-02'));
        $this->assertSame(4_000_000, $bank->fresh()->currentBalanceMinor());
    }
}
