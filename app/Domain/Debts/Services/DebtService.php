<?php

declare(strict_types=1);

namespace App\Domain\Debts\Services;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Ledger\DTOs\PostingLineDTO;
use App\Domain\Ledger\DTOs\PostingRequestDTO;
use App\Domain\Ledger\Services\LedgerPostingService;
use App\Domain\Ledger\Services\SystemLedgerAccountService;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\DebtDirection;
use App\Enums\DebtStatus;
use App\Enums\FinancialAccountType;
use App\Enums\InterestMethod;
use App\Enums\JournalDirection;
use App\Enums\JournalEntryType;
use App\Enums\ReconciliationStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Exceptions\FinancialInvariantException;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\FinancialAccount;
use App\Models\Transaction;
use App\Services\AuditLogger;
use App\Services\DateBoundaryHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DebtService
{
    public function __construct(
        private readonly CreateFinancialAccountAction $createAccount,
        private readonly CreateTransactionAction $createTransaction,
        private readonly LedgerPostingService $ledgerPosting,
        private readonly SystemLedgerAccountService $systemLedger,
    ) {}

    /**
     * Tạo khoản vay (payable) hoặc cho vay (receivable) và ghi nhận giải ngân vào Ledger nếu có ví nguồn/đích.
     *
     * @param  array<string, mixed>  $data
     */
    public function createDebt(int $userId, array $data): Debt
    {
        return DB::transaction(function () use ($userId, $data): Debt {
            $direction = $data['direction'] instanceof DebtDirection
                ? $data['direction']
                : DebtDirection::from((string) $data['direction']);

            $principalMinor = (int) $data['principal_minor'];
            if ($principalMinor <= 0) {
                throw new FinancialInvariantException('Số tiền gốc công nợ phải lớn hơn 0.');
            }

            $originDate = (string) ($data['origin_date'] ?? DateBoundaryHelper::todayString());
            $settlementAccountId = ! empty($data['settlement_account_id']) ? (int) $data['settlement_account_id'] : null;

            // Mỗi khoản nợ có 1 tài khoản Ledger riêng (Payable hoặc Receivable)
            $debtAccount = $this->createAccount->execute($userId, [
                'name' => 'Công nợ: '.(string) $data['name'],
                'account_type' => $direction === DebtDirection::Payable
                    ? FinancialAccountType::Payable
                    : FinancialAccountType::Receivable,
                'opening_balance_minor' => $settlementAccountId === null ? $principalMinor : 0,
                'opening_date' => $originDate,
                'include_in_available_cash' => false,
                'include_in_net_worth' => true,
            ]);

            $debt = Debt::create([
                'user_id' => $userId,
                'direction' => $direction,
                'name' => (string) $data['name'],
                'counterparty_name' => (string) $data['counterparty_name'],
                'financial_account_id' => $debtAccount->id,
                'settlement_account_id' => $settlementAccountId,
                'origin_date' => $originDate,
                'due_date' => $data['due_date'] ?? null,
                'principal_minor' => $principalMinor,
                'interest_rate_bps' => (int) ($data['interest_rate_bps'] ?? 0),
                'interest_method' => $data['interest_method'] ?? InterestMethod::None,
                'status' => DebtStatus::Active,
                'notes' => $data['notes'] ?? null,
            ]);

            // Nếu giải ngân thực tế qua ví tiền -> ghi giao dịch LoanReceived hoặc Lending
            if ($settlementAccountId !== null) {
                if ($direction === DebtDirection::Payable) {
                    $this->createTransaction->execute($userId, [
                        'type' => TransactionType::LoanReceived,
                        'title' => "Nhận vay: {$debt->name}",
                        'amount_minor' => $principalMinor,
                        'source_account_id' => $debtAccount->id,
                        'destination_account_id' => $settlementAccountId,
                        'effective_date' => $originDate,
                        'status' => TransactionStatus::Posted,
                    ]);
                } else {
                    $this->createTransaction->execute($userId, [
                        'type' => TransactionType::Lending,
                        'title' => "Cho vay: {$debt->name}",
                        'amount_minor' => $principalMinor,
                        'source_account_id' => $settlementAccountId,
                        'destination_account_id' => $debtAccount->id,
                        'effective_date' => $originDate,
                        'status' => TransactionStatus::Posted,
                    ]);
                }
            }

            return $debt->fresh('financialAccount');
        });
    }

    /**
     * Trả nợ / Thu hồi nợ tách bạch Gốc + Lãi + Phí trong cùng một bút toán cân bằng.
     */
    public function recordPayment(
        Debt $debt,
        int $userId,
        int $settlementAccountId,
        int $principalMinor,
        int $interestMinor = 0,
        int $feeMinor = 0,
        ?string $paidDate = null,
    ): DebtPayment {
        if ($debt->user_id !== $userId) {
            throw new FinancialInvariantException('Không có quyền thao tác khoản nợ này.');
        }

        if (in_array($debt->status, [DebtStatus::Settled, DebtStatus::WrittenOff], true)) {
            throw new FinancialInvariantException('Khoản nợ đã tất toán hoặc đã xóa nợ.');
        }

        if ($principalMinor < 0 || $interestMinor < 0 || $feeMinor < 0) {
            throw new FinancialInvariantException('Số tiền gốc, lãi và phí không được âm.');
        }

        $totalMinor = $principalMinor + $interestMinor + $feeMinor;
        if ($totalMinor <= 0) {
            throw new FinancialInvariantException('Tổng số tiền thanh toán phải lớn hơn 0.');
        }

        $remainingPrincipal = $debt->remainingPrincipalMinor();
        if ($principalMinor > $remainingPrincipal) {
            throw new FinancialInvariantException("Số tiền gốc thanh toán vượt quá dư nợ gốc còn lại ({$remainingPrincipal} ₫).");
        }

        return DB::transaction(function () use ($debt, $userId, $settlementAccountId, $principalMinor, $interestMinor, $feeMinor, $totalMinor, $paidDate): DebtPayment {
            $date = $paidDate ?? DateBoundaryHelper::todayString();
            $wallet = FinancialAccount::where('user_id', $userId)->findOrFail($settlementAccountId);
            $debtAccount = $debt->financialAccount;

            $isPayable = $debt->direction === DebtDirection::Payable;
            $txType = $isPayable ? TransactionType::LoanRepayment : TransactionType::DebtCollection;

            $tx = Transaction::create([
                'user_id' => $userId,
                'code' => 'TX-'.strtoupper(Str::random(10)),
                'type' => $txType,
                'title' => ($isPayable ? 'Trả nợ: ' : 'Thu hồi nợ: ').$debt->name,
                'amount_minor' => $totalMinor,
                'currency_code' => 'VND',
                'exchange_rate' => '1.00000000',
                'base_amount_minor' => $totalMinor,
                'fee_amount_minor' => $feeMinor,
                'source_account_id' => $isPayable ? $wallet->id : $debtAccount->id,
                'destination_account_id' => $isPayable ? $debtAccount->id : $wallet->id,
                'occurred_at' => DateBoundaryHelper::toUtcForStorage($date.' '.DateBoundaryHelper::now()->format('H:i:s')),
                'effective_date' => $date,
                'status' => TransactionStatus::Posted,
                'reconciliation_status' => ReconciliationStatus::Unreconciled,
                'cash_flow_group' => $txType->cashFlowGroup(),
                'source_origin' => 'debt',
                'posted_at' => now('UTC'),
                'version' => 1,
            ]);

            $lines = [];
            if ($isPayable) {
                // Trả nợ: Debit Liability (gốc) + Debit Interest Expense + Debit Fee Expense / Credit Wallet
                if ($principalMinor > 0) {
                    $lines[] = new PostingLineDTO($debtAccount->ledger_account_id, JournalDirection::Debit, $principalMinor, $debtAccount->id, memo: 'Trả gốc vay');
                }
                if ($interestMinor > 0) {
                    $intLedger = $this->systemLedger->getSystemAccount($userId, SystemLedgerAccountService::EXPENSE_INTEREST);
                    $lines[] = new PostingLineDTO($intLedger->id, JournalDirection::Debit, $interestMinor, memo: 'Trả lãi vay');
                }
                if ($feeMinor > 0) {
                    $feeLedger = $this->systemLedger->getSystemAccount($userId, SystemLedgerAccountService::EXPENSE_BANK_FEE);
                    $lines[] = new PostingLineDTO($feeLedger->id, JournalDirection::Debit, $feeMinor, memo: 'Phí trả nợ');
                }
                $lines[] = new PostingLineDTO($wallet->ledger_account_id, JournalDirection::Credit, $totalMinor, $wallet->id, memo: $tx->title);
            } else {
                // Thu hồi nợ: Debit Wallet / Credit Receivable (gốc) + Credit Interest Income
                $lines[] = new PostingLineDTO($wallet->ledger_account_id, JournalDirection::Debit, $totalMinor, $wallet->id, memo: $tx->title);
                if ($principalMinor > 0) {
                    $lines[] = new PostingLineDTO($debtAccount->ledger_account_id, JournalDirection::Credit, $principalMinor, $debtAccount->id, memo: 'Thu hồi gốc cho vay');
                }
                if ($interestMinor > 0) {
                    $intLedger = $this->systemLedger->getSystemAccount($userId, SystemLedgerAccountService::INCOME_INTEREST);
                    $lines[] = new PostingLineDTO($intLedger->id, JournalDirection::Credit, $interestMinor, memo: 'Thu lãi cho vay');
                }
                if ($feeMinor > 0) {
                    $incOther = $this->systemLedger->getSystemAccount($userId, SystemLedgerAccountService::INCOME_UNCATEGORIZED);
                    $lines[] = new PostingLineDTO($incOther->id, JournalDirection::Credit, $feeMinor, memo: 'Thu phí');
                }
            }

            $this->ledgerPosting->post(new PostingRequestDTO(
                userId: $userId,
                entryType: JournalEntryType::Normal,
                effectiveDate: $date,
                description: $tx->title,
                lines: $lines,
                transactionId: $tx->id,
                createdBy: $userId,
            ));

            $payment = DebtPayment::create([
                'debt_id' => $debt->id,
                'transaction_id' => $tx->id,
                'principal_minor' => $principalMinor,
                'interest_minor' => $interestMinor,
                'fee_minor' => $feeMinor,
                'paid_date' => $date,
            ]);

            $newPrincipalPaid = $debt->principal_paid_minor + $principalMinor;
            $newStatus = $newPrincipalPaid >= $debt->principal_minor ? DebtStatus::Settled : DebtStatus::Partial;

            $debt->update([
                'principal_paid_minor' => $newPrincipalPaid,
                'interest_paid_minor' => $debt->interest_paid_minor + $interestMinor,
                'fee_paid_minor' => $debt->fee_paid_minor + $feeMinor,
                'status' => $newStatus,
                'version' => $debt->version + 1,
            ]);

            return $payment;
        });
    }

    public function writeOff(Debt $debt, int $userId, string $reason): Debt
    {
        if ($debt->user_id !== $userId) {
            throw new FinancialInvariantException('Không có quyền xóa nợ.');
        }

        $remaining = $debt->remainingPrincipalMinor();

        return DB::transaction(function () use ($debt, $userId, $remaining, $reason): Debt {
            if ($remaining > 0) {
                $equityAdj = $this->systemLedger->getSystemAccount($userId, SystemLedgerAccountService::EQUITY_ADJUSTMENT);
                $debtAcc = $debt->financialAccount;
                $isPayable = $debt->direction === DebtDirection::Payable;

                $lines = $isPayable
                    ? [
                        new PostingLineDTO($debtAcc->ledger_account_id, JournalDirection::Debit, $remaining, $debtAcc->id, memo: "Xóa nợ: {$reason}"),
                        new PostingLineDTO($equityAdj->id, JournalDirection::Credit, $remaining, memo: "Xóa nợ: {$reason}"),
                    ]
                    : [
                        new PostingLineDTO($equityAdj->id, JournalDirection::Debit, $remaining, memo: "Xóa nợ không thu hồi: {$reason}"),
                        new PostingLineDTO($debtAcc->ledger_account_id, JournalDirection::Credit, $remaining, $debtAcc->id, memo: "Xóa nợ không thu hồi: {$reason}"),
                    ];

                $this->ledgerPosting->post(new PostingRequestDTO(
                    userId: $userId,
                    entryType: JournalEntryType::Adjustment,
                    effectiveDate: DateBoundaryHelper::todayString(),
                    description: "Xóa nợ {$debt->name}: {$reason}",
                    lines: $lines,
                    createdBy: $userId,
                ));
            }

            $debt->update(['status' => DebtStatus::WrittenOff, 'version' => $debt->version + 1]);
            AuditLogger::recordForModel($userId, $debt, 'debt.written_off', null, ['remaining_minor' => $remaining], $reason);

            return $debt;
        });
    }
}
