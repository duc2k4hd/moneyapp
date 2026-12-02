<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Categories\Services\DefaultCategoriesService;
use App\Domain\Debts\Services\CreditCardService;
use App\Domain\Debts\Services\DebtService;
use App\Domain\Debts\Services\InstallmentService;
use App\Domain\Ledger\Services\LedgerIntegrityService;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\CategoryType;
use App\Enums\DebtDirection;
use App\Enums\DebtStatus;
use App\Enums\FinancialAccountType;
use App\Enums\InterestMethod;
use App\Enums\LedgerAccountType;
use App\Enums\TransactionType;
use App\Exceptions\FinancialInvariantException;
use App\Models\Category;
use App\Models\JournalLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebtCreditAndInstallmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_loan_and_repayment_separate_principal_from_interest_without_inflating_income_or_expense(): void
    {
        $user = User::factory()->create();
        $bank = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Vietcombank',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 20_000_000,
            'opening_date' => '2026-12-01',
        ]);

        $debtService = app(DebtService::class);
        $debt = $debtService->createDebt($user->id, [
            'direction' => DebtDirection::Payable,
            'name' => 'Vay mua máy tính',
            'counterparty_name' => 'Anh Minh',
            'principal_minor' => 10_000_000,
            'settlement_account_id' => $bank->id,
            'origin_date' => '2026-12-01',
        ]);

        // Ngân hàng tăng lên 30M, dư nợ = 10M
        $this->assertSame(30_000_000, $bank->fresh()->currentBalanceMinor());
        $this->assertSame(10_000_000, $debt->remainingPrincipalMinor());

        // Trả gốc 2M + lãi 200k
        $debtService->recordPayment($debt, $user->id, $bank->id, 2_000_000, 200_000, 0, '2026-12-02');

        $debt->refresh();
        $this->assertSame(27_800_000, $bank->fresh()->currentBalanceMinor());
        $this->assertSame(8_000_000, $debt->remainingPrincipalMinor());
        $this->assertSame(DebtStatus::Partial, $debt->status);

        // Kiểm tra Ledger: Thu nhập = 0, Chi phí = 200.000 (chỉ tính phần lãi!)
        $incomeSum = (int) JournalLine::join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->where('ledger_accounts.user_id', $user->id)
            ->where('ledger_accounts.type', LedgerAccountType::Income->value)
            ->sum('journal_lines.base_amount_minor');

        $expenseSum = (int) JournalLine::join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->where('ledger_accounts.user_id', $user->id)
            ->where('ledger_accounts.type', LedgerAccountType::Expense->value)
            ->sum('journal_lines.base_amount_minor');

        $this->assertSame(0, $incomeSum);
        $this->assertSame(200_000, $expenseSum);
        $this->assertTrue(app(LedgerIntegrityService::class)->verify($user->id)['is_balanced']);

        // Chặn trả gốc vượt dư nợ còn lại (8M)
        $this->expectException(FinancialInvariantException::class);
        $debtService->recordPayment($debt, $user->id, $bank->id, 9_000_000);
    }

    public function test_credit_card_purchase_and_payment_do_not_double_count_expense_or_inflate_cash(): void
    {
        $user = User::factory()->create();
        app(DefaultCategoriesService::class)->ensureSeededForUser($user->id);

        $bank = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Vietcombank',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 10_000_000,
            'opening_date' => '2026-12-01',
        ]);

        $ccService = app(CreditCardService::class);
        $card = $ccService->createCard($user->id, [
            'name' => 'Techcombank Visa',
            'bank_name' => 'Techcombank',
            'last_four' => '8888',
            'credit_limit_minor' => 30_000_000,
            'statement_day' => 20,
            'payment_due_day' => 5,
        ]);

        $this->assertFalse($card->financialAccount->include_in_available_cash);

        $shopCat = Category::where('user_id', $user->id)->where('type', CategoryType::Expense)->firstOrFail();

        // Quẹt thẻ 500k
        app(CreateTransactionAction::class)->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Mua sắm',
            'amount_minor' => 500_000,
            'source_account_id' => $card->financial_account_id,
            'category_id' => $shopCat->id,
            'effective_date' => '2026-12-02',
        ]);

        $this->assertSame(500_000, $card->fresh()->currentDebtMinor());
        $this->assertSame(29_500_000, $card->fresh()->availableLimitMinor());

        // Thanh toán thẻ 500k từ ngân hàng
        $ccService->payCard($card, $user->id, $bank->id, 500_000, '2026-12-02');

        $this->assertSame(0, $card->fresh()->currentDebtMinor());
        $this->assertSame(9_500_000, $bank->fresh()->currentBalanceMinor());

        // Chi phí ghi nhận duy nhất 500k
        $expenseSum = (int) JournalLine::join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->where('ledger_accounts.user_id', $user->id)
            ->where('ledger_accounts.type', LedgerAccountType::Expense->value)
            ->sum('journal_lines.base_amount_minor');

        $this->assertSame(500_000, $expenseSum);
    }

    public function test_installment_schedule_conserves_financed_principal_to_single_dong(): void
    {
        $user = User::factory()->create();
        $installment = app(InstallmentService::class)->createInstallment($user->id, [
            'name' => 'Trả góp iPhone',
            'total_price_minor' => 15_000_000,
            'down_payment_minor' => 5_000_000,
            'term_months' => 3,
            'interest_method' => InterestMethod::None,
            'start_date' => '2026-12-01',
        ]);

        $this->assertSame(10_000_000, $installment->financed_amount_minor);
        $this->assertSame([3_333_333, 3_333_333, 3_333_334], $installment->schedules->pluck('principal_minor')->all());
        $this->assertSame(10_000_000, $installment->schedules->sum('principal_minor'));
    }
}
