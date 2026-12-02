<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Services;

use App\Domain\Ledger\DTOs\PostingLineDTO;
use App\Domain\Ledger\DTOs\PostingRequestDTO;
use App\Domain\Ledger\Services\SystemLedgerAccountService;
use App\Enums\JournalDirection;
use App\Enums\JournalEntryType;
use App\Enums\TransactionType;
use App\Exceptions\FinancialInvariantException;
use App\Models\Category;
use App\Models\FinancialAccount;
use App\Models\Transaction;

/**
 * Chuyển đổi một Transaction nghiệp vụ (kèm Split/Fee) thành PostingRequestDTO chuẩn Double-entry Ledger.
 */
final class TransactionLedgerMapper
{
    public function __construct(
        private readonly SystemLedgerAccountService $systemLedger,
    ) {}

    public function toPostingRequest(Transaction $tx): PostingRequestDTO
    {
        $tx->loadMissing(['sourceAccount', 'destinationAccount', 'category', 'splits.category', 'relatedTransaction.category']);

        $lines = match ($tx->type) {
            TransactionType::Income => $this->mapIncome($tx),
            TransactionType::Expense, TransactionType::CreditPurchase => $this->mapExpenseOrCreditPurchase($tx),
            TransactionType::Transfer, TransactionType::SavingTransfer => $this->mapTransfer($tx),
            TransactionType::Refund => $this->mapRefund($tx),
            TransactionType::CreditPayment => $this->mapCreditPayment($tx),
            TransactionType::LoanReceived => $this->mapLoanReceived($tx),
            TransactionType::Lending => $this->mapLending($tx),
            TransactionType::BalanceAdjustment => $this->mapAdjustment($tx),
            default => throw new FinancialInvariantException("Loại giao dịch {$tx->type->value} chưa hỗ trợ hạch toán tự động qua mapper chung."),
        };

        $entryType = $tx->type === TransactionType::BalanceAdjustment
            ? JournalEntryType::Adjustment
            : JournalEntryType::Normal;

        return new PostingRequestDTO(
            userId: (int) $tx->user_id,
            entryType: $entryType,
            effectiveDate: $tx->effective_date->toDateString(),
            description: $tx->title,
            lines: $lines,
            transactionId: (int) $tx->id,
            createdBy: (int) $tx->user_id,
        );
    }

    /**
     * @return non-empty-array<PostingLineDTO>
     */
    private function mapIncome(Transaction $tx): array
    {
        $dest = $this->requireAccount($tx->destinationAccount, 'Tài khoản nhận thu nhập');
        $incomeLedgerId = $tx->category?->ledger_account_id
            ?? $this->systemLedger->getSystemAccount($tx->user_id, SystemLedgerAccountService::INCOME_UNCATEGORIZED)->id;

        $lines = [
            new PostingLineDTO(
                ledgerAccountId: $dest->ledger_account_id,
                direction: JournalDirection::Debit,
                amountMinor: $tx->amount_minor,
                financialAccountId: $dest->id,
                currencyCode: $tx->currency_code,
                exchangeRate: (string) $tx->exchange_rate,
                baseAmountMinor: $tx->base_amount_minor,
                memo: $tx->title,
            ),
            new PostingLineDTO(
                ledgerAccountId: $incomeLedgerId,
                direction: JournalDirection::Credit,
                amountMinor: $tx->amount_minor,
                categoryId: $tx->category_id,
                currencyCode: $tx->currency_code,
                exchangeRate: (string) $tx->exchange_rate,
                baseAmountMinor: $tx->base_amount_minor,
                memo: $tx->title,
            ),
        ];

        if ($tx->fee_amount_minor > 0) {
            $feeLedger = $this->systemLedger->getSystemAccount($tx->user_id, SystemLedgerAccountService::EXPENSE_BANK_FEE);
            $lines[] = new PostingLineDTO($feeLedger->id, JournalDirection::Debit, $tx->fee_amount_minor, memo: 'Phí giao dịch');
            $lines[] = new PostingLineDTO($dest->ledger_account_id, JournalDirection::Credit, $tx->fee_amount_minor, $dest->id, memo: 'Trừ phí giao dịch');
        }

        return $lines;
    }

    /**
     * @return non-empty-array<PostingLineDTO>
     */
    private function mapExpenseOrCreditPurchase(Transaction $tx): array
    {
        $src = $this->requireAccount($tx->sourceAccount, 'Tài khoản chi tiêu');
        $lines = [];

        if ($tx->splits->isNotEmpty()) {
            foreach ($tx->splits as $split) {
                $lines[] = new PostingLineDTO(
                    ledgerAccountId: $split->category->ledger_account_id,
                    direction: JournalDirection::Debit,
                    amountMinor: $split->amount_minor,
                    categoryId: $split->category_id,
                    currencyCode: $tx->currency_code,
                    exchangeRate: (string) $tx->exchange_rate,
                    baseAmountMinor: $split->base_amount_minor,
                    memo: $split->notes ?? $tx->title,
                );
            }
        } else {
            $expenseLedgerId = $tx->category?->ledger_account_id
                ?? $this->systemLedger->getSystemAccount($tx->user_id, SystemLedgerAccountService::EXPENSE_UNCATEGORIZED)->id;

            $lines[] = new PostingLineDTO(
                ledgerAccountId: $expenseLedgerId,
                direction: JournalDirection::Debit,
                amountMinor: $tx->amount_minor,
                categoryId: $tx->category_id,
                currencyCode: $tx->currency_code,
                exchangeRate: (string) $tx->exchange_rate,
                baseAmountMinor: $tx->base_amount_minor,
                memo: $tx->title,
            );
        }

        if ($tx->fee_amount_minor > 0) {
            $feeLedger = $this->systemLedger->getSystemAccount($tx->user_id, SystemLedgerAccountService::EXPENSE_BANK_FEE);
            $lines[] = new PostingLineDTO($feeLedger->id, JournalDirection::Debit, $tx->fee_amount_minor, memo: 'Phí giao dịch');
        }

        $totalCredit = $tx->amount_minor + $tx->fee_amount_minor;
        $lines[] = new PostingLineDTO(
            ledgerAccountId: $src->ledger_account_id,
            direction: JournalDirection::Credit,
            amountMinor: $totalCredit,
            financialAccountId: $src->id,
            currencyCode: $tx->currency_code,
            exchangeRate: (string) $tx->exchange_rate,
            baseAmountMinor: $tx->base_amount_minor + $tx->fee_amount_minor,
            memo: $tx->title,
        );

        return $lines;
    }

    /**
     * @return non-empty-array<PostingLineDTO>
     */
    private function mapTransfer(Transaction $tx): array
    {
        $src = $this->requireAccount($tx->sourceAccount, 'Tài khoản nguồn');
        $dst = $this->requireAccount($tx->destinationAccount, 'Tài khoản đích');

        if ($src->id === $dst->id) {
            throw new FinancialInvariantException('Không thể chuyển tiền đến cùng một tài khoản.');
        }

        $lines = [
            new PostingLineDTO(
                ledgerAccountId: $dst->ledger_account_id,
                direction: JournalDirection::Debit,
                amountMinor: $tx->amount_minor,
                financialAccountId: $dst->id,
                currencyCode: $tx->currency_code,
                exchangeRate: (string) $tx->exchange_rate,
                baseAmountMinor: $tx->base_amount_minor,
                memo: "Nhận chuyển từ {$src->name}",
            ),
        ];

        if ($tx->fee_amount_minor > 0) {
            $feeLedger = $this->systemLedger->getSystemAccount($tx->user_id, SystemLedgerAccountService::EXPENSE_BANK_FEE);
            $lines[] = new PostingLineDTO($feeLedger->id, JournalDirection::Debit, $tx->fee_amount_minor, memo: 'Phí chuyển tiền');
        }

        $lines[] = new PostingLineDTO(
            ledgerAccountId: $src->ledger_account_id,
            direction: JournalDirection::Credit,
            amountMinor: $tx->amount_minor + $tx->fee_amount_minor,
            financialAccountId: $src->id,
            currencyCode: $tx->currency_code,
            exchangeRate: (string) $tx->exchange_rate,
            baseAmountMinor: $tx->base_amount_minor + $tx->fee_amount_minor,
            memo: "Chuyển sang {$dst->name}",
        );

        return $lines;
    }

    /**
     * @return non-empty-array<PostingLineDTO>
     */
    private function mapRefund(Transaction $tx): array
    {
        $dest = $this->requireAccount($tx->destinationAccount, 'Tài khoản nhận hoàn tiền');
        /** @var Category|null $cat */
        $cat = $tx->category ?? $tx->relatedTransaction?->category;
        $expenseLedgerId = $cat?->ledger_account_id
            ?? $this->systemLedger->getSystemAccount($tx->user_id, SystemLedgerAccountService::EXPENSE_UNCATEGORIZED)->id;

        // Hoàn tiền chi phí: Debit Ví/Thẻ nhận hoàn, Credit Expense của danh mục gốc (giảm chi phí ròng)
        return [
            new PostingLineDTO(
                ledgerAccountId: $dest->ledger_account_id,
                direction: JournalDirection::Debit,
                amountMinor: $tx->amount_minor,
                financialAccountId: $dest->id,
                currencyCode: $tx->currency_code,
                exchangeRate: (string) $tx->exchange_rate,
                baseAmountMinor: $tx->base_amount_minor,
                memo: $tx->title,
            ),
            new PostingLineDTO(
                ledgerAccountId: $expenseLedgerId,
                direction: JournalDirection::Credit,
                amountMinor: $tx->amount_minor,
                categoryId: $cat?->id,
                currencyCode: $tx->currency_code,
                exchangeRate: (string) $tx->exchange_rate,
                baseAmountMinor: $tx->base_amount_minor,
                memo: $tx->title,
            ),
        ];
    }

    /**
     * @return non-empty-array<PostingLineDTO>
     */
    private function mapCreditPayment(Transaction $tx): array
    {
        $src = $this->requireAccount($tx->sourceAccount, 'Tài khoản thanh toán');
        $card = $this->requireAccount($tx->destinationAccount, 'Thẻ tín dụng');

        return [
            new PostingLineDTO($card->ledger_account_id, JournalDirection::Debit, $tx->amount_minor, $card->id, memo: $tx->title),
            new PostingLineDTO($src->ledger_account_id, JournalDirection::Credit, $tx->amount_minor, $src->id, memo: $tx->title),
        ];
    }

    /**
     * @return non-empty-array<PostingLineDTO>
     */
    private function mapLoanReceived(Transaction $tx): array
    {
        $dest = $this->requireAccount($tx->destinationAccount, 'Tài khoản nhận tiền vay');
        $loanAccount = $tx->sourceAccount;
        $loanLedgerId = $loanAccount?->ledger_account_id
            ?? $this->systemLedger->getSystemAccount($tx->user_id, SystemLedgerAccountService::LIABILITY_LOANS_PAYABLE)->id;

        return [
            new PostingLineDTO($dest->ledger_account_id, JournalDirection::Debit, $tx->amount_minor, $dest->id, memo: $tx->title),
            new PostingLineDTO($loanLedgerId, JournalDirection::Credit, $tx->amount_minor, $loanAccount?->id, memo: $tx->title),
        ];
    }

    /**
     * @return non-empty-array<PostingLineDTO>
     */
    private function mapLending(Transaction $tx): array
    {
        $src = $this->requireAccount($tx->sourceAccount, 'Tài khoản cho vay');
        $receivableAccount = $tx->destinationAccount;
        $receivableLedgerId = $receivableAccount?->ledger_account_id
            ?? $this->systemLedger->getSystemAccount($tx->user_id, SystemLedgerAccountService::ASSET_LOANS_RECEIVABLE)->id;

        return [
            new PostingLineDTO($receivableLedgerId, JournalDirection::Debit, $tx->amount_minor, $receivableAccount?->id, memo: $tx->title),
            new PostingLineDTO($src->ledger_account_id, JournalDirection::Credit, $tx->amount_minor, $src->id, memo: $tx->title),
        ];
    }

    /**
     * @return non-empty-array<PostingLineDTO>
     */
    private function mapAdjustment(Transaction $tx): array
    {
        $equityAdj = $this->systemLedger->getSystemAccount($tx->user_id, SystemLedgerAccountService::EQUITY_ADJUSTMENT);

        if ($tx->destinationAccount !== null) {
            return [
                new PostingLineDTO($tx->destinationAccount->ledger_account_id, JournalDirection::Debit, $tx->amount_minor, $tx->destinationAccount->id, memo: $tx->title),
                new PostingLineDTO($equityAdj->id, JournalDirection::Credit, $tx->amount_minor, memo: $tx->title),
            ];
        }

        $src = $this->requireAccount($tx->sourceAccount, 'Tài khoản điều chỉnh');

        return [
            new PostingLineDTO($equityAdj->id, JournalDirection::Debit, $tx->amount_minor, memo: $tx->title),
            new PostingLineDTO($src->ledger_account_id, JournalDirection::Credit, $tx->amount_minor, $src->id, memo: $tx->title),
        ];
    }

    private function requireAccount(?FinancialAccount $account, string $label): FinancialAccount
    {
        if ($account === null) {
            throw new FinancialInvariantException("Thiếu {$label} cho giao dịch.");
        }

        return $account;
    }
}
