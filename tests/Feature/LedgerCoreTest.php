<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Ledger\DTOs\PostingLineDTO;
use App\Domain\Ledger\DTOs\PostingRequestDTO;
use App\Domain\Ledger\Services\IdempotencyService;
use App\Domain\Ledger\Services\LedgerIntegrityService;
use App\Domain\Ledger\Services\LedgerPostingService;
use App\Domain\Ledger\Services\SystemLedgerAccountService;
use App\Enums\FinancialAccountType;
use App\Enums\JournalDirection;
use App\Enums\JournalEntryType;
use App\Enums\LedgerAccountType;
use App\Exceptions\FinancialInvariantException;
use App\Exceptions\UnbalancedJournalException;
use App\Models\AccountBalanceProjection;
use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class LedgerCoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_unbalanced_journal_request_is_rejected(): void
    {
        $this->expectException(UnbalancedJournalException::class);

        new PostingRequestDTO(
            userId: 1,
            entryType: JournalEntryType::Normal,
            effectiveDate: '2026-12-02',
            description: 'Mất cân bằng',
            lines: [
                new PostingLineDTO(1, JournalDirection::Debit, 100_000),
                new PostingLineDTO(2, JournalDirection::Credit, 90_000),
            ],
        );
    }

    public function test_posted_journal_entry_and_lines_are_immutable(): void
    {
        $user = User::factory()->create();
        $creator = app(CreateFinancialAccountAction::class);

        $cash = $creator->execute($user->id, [
            'name' => 'Ví tiền mặt',
            'account_type' => FinancialAccountType::Cash,
            'opening_balance_minor' => 2_000_000,
            'opening_date' => '2026-12-01',
        ]);

        $entry = JournalEntry::firstOrFail();

        $this->expectException(LogicException::class);
        $entry->update(['description' => 'Sửa trái phép']);
    }

    public function test_reversal_restores_exact_balance_and_blocks_double_reversal(): void
    {
        $user = User::factory()->create();
        $creator = app(CreateFinancialAccountAction::class);
        $posting = app(LedgerPostingService::class);
        $sys = app(SystemLedgerAccountService::class);

        $cash = $creator->execute($user->id, [
            'name' => 'Ví tiền mặt',
            'account_type' => FinancialAccountType::Cash,
            'opening_balance_minor' => 1_000_000,
            'opening_date' => '2026-12-01',
        ]);

        $expenseAcc = $sys->getSystemAccount($user->id, SystemLedgerAccountService::EXPENSE_UNCATEGORIZED);

        $entry = $posting->post(new PostingRequestDTO(
            userId: $user->id,
            entryType: JournalEntryType::Normal,
            effectiveDate: '2026-12-02',
            description: 'Ăn trưa',
            lines: [
                new PostingLineDTO($expenseAcc->id, JournalDirection::Debit, 150_000),
                new PostingLineDTO($cash->ledger_account_id, JournalDirection::Credit, 150_000, $cash->id),
            ],
        ));

        $this->assertSame(850_000, $cash->fresh()->currentBalanceMinor());

        $posting->reverse($entry, $user->id, 'Nhập nhầm số tiền');
        $this->assertSame(1_000_000, $cash->fresh()->currentBalanceMinor());

        $this->expectException(FinancialInvariantException::class);
        $posting->reverse($entry, $user->id, 'Đảo lần 2');
    }

    public function test_integrity_service_detects_projection_drift_and_rebuilds(): void
    {
        $user = User::factory()->create();
        $creator = app(CreateFinancialAccountAction::class);
        $integrity = app(LedgerIntegrityService::class);

        $bank = $creator->execute($user->id, [
            'name' => 'Vietcombank',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 5_000_000,
            'opening_date' => '2026-12-01',
        ]);

        $this->assertTrue($integrity->verify($user->id)['is_balanced']);

        // Giả lập sai lệch bảng chiếu
        AccountBalanceProjection::where('financial_account_id', $bank->id)
            ->update(['posted_balance_minor' => 4_999_999]);

        $brokenReport = $integrity->verify($user->id);
        $this->assertFalse($brokenReport['is_balanced']);
        $this->assertCount(1, $brokenReport['projection_mismatches']);

        // Chạy lệnh rebuild
        $this->artisan('moneyapp:rebuild-balance-projections', ['--user' => $user->id])->assertExitCode(0);
        $this->artisan('moneyapp:reconcile-ledger', ['--user' => $user->id])->assertExitCode(0);

        $this->assertSame(5_000_000, $bank->fresh()->currentBalanceMinor());
    }

    public function test_idempotency_service_prevents_duplicate_execution(): void
    {
        $user = User::factory()->create();
        $idempotency = app(IdempotencyService::class);
        $counter = 0;

        $first = $idempotency->execute($user->id, 'tx.create', 'uuid-1234', function () use (&$counter) {
            $counter++;

            return ['id' => 99, 'amount' => 50_000];
        });

        $second = $idempotency->execute($user->id, 'tx.create', 'uuid-1234', function () use (&$counter) {
            $counter++;

            return ['id' => 100, 'amount' => 50_000];
        });

        $this->assertSame(1, $counter);
        $this->assertFalse($first['replayed']);
        $this->assertTrue($second['replayed']);
        $this->assertSame(['id' => 99, 'amount' => 50_000], $second['result']);
    }

    public function test_section_51_mandatory_financial_acceptance_scenario_on_ledger(): void
    {
        $user = User::factory()->create();
        $creator = app(CreateFinancialAccountAction::class);
        $posting = app(LedgerPostingService::class);
        $sys = app(SystemLedgerAccountService::class);
        $integrity = app(LedgerIntegrityService::class);

        // Số dư ban đầu: Ngân hàng 20M, Tiền mặt 2M, Tiết kiệm 5M
        $bank = $creator->execute($user->id, ['name' => 'Ngân hàng', 'account_type' => FinancialAccountType::Bank, 'opening_balance_minor' => 20_000_000, 'opening_date' => '2026-12-01']);
        $cash = $creator->execute($user->id, ['name' => 'Tiền mặt', 'account_type' => FinancialAccountType::Cash, 'opening_balance_minor' => 2_000_000, 'opening_date' => '2026-12-01']);
        $saving = $creator->execute($user->id, ['name' => 'Tiết kiệm', 'account_type' => FinancialAccountType::Saving, 'opening_balance_minor' => 5_000_000, 'opening_date' => '2026-12-01']);
        $loan = $creator->execute($user->id, ['name' => 'Khoản vay', 'account_type' => FinancialAccountType::Payable, 'opening_balance_minor' => 0, 'opening_date' => '2026-12-01']);
        $card = $creator->execute($user->id, ['name' => 'Thẻ tín dụng', 'account_type' => FinancialAccountType::CreditCard, 'opening_balance_minor' => 0, 'opening_date' => '2026-12-01']);

        $salaryIncome = LedgerAccount::create(['user_id' => $user->id, 'name' => 'Lương', 'type' => LedgerAccountType::Income]);
        $foodExpense = LedgerAccount::create(['user_id' => $user->id, 'name' => 'Ăn uống', 'type' => LedgerAccountType::Expense]);
        $shoppingExpense = LedgerAccount::create(['user_id' => $user->id, 'name' => 'Mua sắm', 'type' => LedgerAccountType::Expense]);
        $interestExpense = $sys->getSystemAccount($user->id, SystemLedgerAccountService::EXPENSE_INTEREST);

        // 1. Nhận lương 15M vào ngân hàng
        $posting->post(new PostingRequestDTO($user->id, JournalEntryType::Normal, '2026-12-02', 'Nhận lương', [
            new PostingLineDTO($bank->ledger_account_id, JournalDirection::Debit, 15_000_000, $bank->id),
            new PostingLineDTO($salaryIncome->id, JournalDirection::Credit, 15_000_000),
        ]));
        // 2. Chi ăn uống 100k bằng tiền mặt
        $posting->post(new PostingRequestDTO($user->id, JournalEntryType::Normal, '2026-12-02', 'Ăn uống', [
            new PostingLineDTO($foodExpense->id, JournalDirection::Debit, 100_000),
            new PostingLineDTO($cash->ledger_account_id, JournalDirection::Credit, 100_000, $cash->id),
        ]));
        // 3. Rút ATM 2M từ ngân hàng sang tiền mặt
        $posting->post(new PostingRequestDTO($user->id, JournalEntryType::Normal, '2026-12-02', 'Rút ATM', [
            new PostingLineDTO($cash->ledger_account_id, JournalDirection::Debit, 2_000_000, $cash->id),
            new PostingLineDTO($bank->ledger_account_id, JournalDirection::Credit, 2_000_000, $bank->id),
        ]));
        // 4. Chuyển 5M từ ngân hàng sang tiết kiệm
        $posting->post(new PostingRequestDTO($user->id, JournalEntryType::Normal, '2026-12-02', 'Chuyển tiết kiệm', [
            new PostingLineDTO($saving->ledger_account_id, JournalDirection::Debit, 5_000_000, $saving->id),
            new PostingLineDTO($bank->ledger_account_id, JournalDirection::Credit, 5_000_000, $bank->id),
        ]));
        // 5. Nhận khoản vay 10M vào ngân hàng
        $posting->post(new PostingRequestDTO($user->id, JournalEntryType::Normal, '2026-12-02', 'Nhận vay', [
            new PostingLineDTO($bank->ledger_account_id, JournalDirection::Debit, 10_000_000, $bank->id),
            new PostingLineDTO($loan->ledger_account_id, JournalDirection::Credit, 10_000_000, $loan->id),
        ]));
        // 6 & 7. Trả gốc vay 2M + lãi vay 200k từ ngân hàng
        $posting->post(new PostingRequestDTO($user->id, JournalEntryType::Normal, '2026-12-02', 'Trả gốc và lãi vay', [
            new PostingLineDTO($loan->ledger_account_id, JournalDirection::Debit, 2_000_000, $loan->id),
            new PostingLineDTO($interestExpense->id, JournalDirection::Debit, 200_000),
            new PostingLineDTO($bank->ledger_account_id, JournalDirection::Credit, 2_200_000, $bank->id),
        ]));
        // 8. Mua hàng bằng thẻ tín dụng 500k
        $posting->post(new PostingRequestDTO($user->id, JournalEntryType::Normal, '2026-12-02', 'Mua hàng thẻ tín dụng', [
            new PostingLineDTO($shoppingExpense->id, JournalDirection::Debit, 500_000),
            new PostingLineDTO($card->ledger_account_id, JournalDirection::Credit, 500_000, $card->id),
        ]));
        // 9. Thanh toán thẻ tín dụng 500k từ ngân hàng
        $posting->post(new PostingRequestDTO($user->id, JournalEntryType::Normal, '2026-12-02', 'Thanh toán thẻ tín dụng', [
            new PostingLineDTO($card->ledger_account_id, JournalDirection::Debit, 500_000, $card->id),
            new PostingLineDTO($bank->ledger_account_id, JournalDirection::Credit, 500_000, $bank->id),
        ]));
        // 10. Hoàn tiền 50k cho khoản ăn uống vào tiền mặt
        $posting->post(new PostingRequestDTO($user->id, JournalEntryType::Normal, '2026-12-02', 'Hoàn tiền ăn uống', [
            new PostingLineDTO($cash->ledger_account_id, JournalDirection::Debit, 50_000, $cash->id),
            new PostingLineDTO($foodExpense->id, JournalDirection::Credit, 50_000),
        ]));

        // Khẳng định kết quả bắt buộc đến 1 đồng
        $this->assertSame(35_300_000, $bank->fresh()->currentBalanceMinor());
        $this->assertSame(3_950_000, $cash->fresh()->currentBalanceMinor());
        $this->assertSame(10_000_000, $saving->fresh()->currentBalanceMinor());
        $this->assertSame(8_000_000, $loan->fresh()->currentBalanceMinor());
        $this->assertSame(0, $card->fresh()->currentBalanceMinor());

        $totalAssets = $bank->fresh()->currentBalanceMinor() + $cash->fresh()->currentBalanceMinor() + $saving->fresh()->currentBalanceMinor();
        $totalLiabilities = $loan->fresh()->currentBalanceMinor() + $card->fresh()->currentBalanceMinor();
        $netWorth = $totalAssets - $totalLiabilities;

        $this->assertSame(49_250_000, $totalAssets);
        $this->assertSame(41_250_000, $netWorth);
        $this->assertTrue($integrity->verify($user->id)['is_balanced']);
    }
}
