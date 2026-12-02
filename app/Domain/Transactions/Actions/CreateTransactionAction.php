<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Actions;

use App\Domain\DailyFinance\Services\DailyFinanceService;
use App\Domain\Ledger\Services\IdempotencyService;
use App\Domain\Ledger\Services\LedgerPostingService;
use App\Domain\Transactions\Services\TransactionLedgerMapper;
use App\Enums\FinancialAccountType;
use App\Enums\ReconciliationStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Exceptions\FinancialInvariantException;
use App\Models\FinancialAccount;
use App\Models\Transaction;
use App\Models\TransactionSplit;
use App\Services\AuditLogger;
use App\Services\DateBoundaryHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateTransactionAction
{
    public function __construct(
        private readonly LedgerPostingService $ledgerPosting,
        private readonly TransactionLedgerMapper $mapper,
        private readonly IdempotencyService $idempotency,
        private readonly DailyFinanceService $dailyFinance,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(int $userId, array $data, ?string $idempotencyKey = null): Transaction
    {
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $outcome = $this->idempotency->execute($userId, 'transaction.create', $idempotencyKey, function () use ($userId, $data): Transaction {
                return $this->createInternal($userId, $data);
            });

            if ($outcome['replayed']) {
                $txId = $outcome['result']['id'] ?? null;

                return Transaction::where('user_id', $userId)->findOrFail($txId);
            }

            return $outcome['result'];
        }

        return $this->createInternal($userId, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createInternal(int $userId, array $data): Transaction
    {
        return DB::transaction(function () use ($userId, $data): Transaction {
            $type = $data['type'] instanceof TransactionType
                ? $data['type']
                : TransactionType::from((string) $data['type']);

            $status = isset($data['status'])
                ? ($data['status'] instanceof TransactionStatus ? $data['status'] : TransactionStatus::from((string) $data['status']))
                : TransactionStatus::Posted;

            $amountMinor = (int) $data['amount_minor'];
            $feeMinor = (int) ($data['fee_amount_minor'] ?? 0);

            if ($amountMinor <= 0) {
                throw new FinancialInvariantException('Số tiền giao dịch phải lớn hơn 0.');
            }

            $sourceAccount = ! empty($data['source_account_id'])
                ? FinancialAccount::with('balanceProjection')->where('user_id', $userId)->findOrFail((int) $data['source_account_id'])
                : null;
            $destAccount = ! empty($data['destination_account_id'])
                ? FinancialAccount::with('balanceProjection')->where('user_id', $userId)->findOrFail((int) $data['destination_account_id'])
                : null;

            // Nếu chi tiêu bằng thẻ tín dụng -> tự động chuẩn hóa thành credit_purchase
            if ($type === TransactionType::Expense && $sourceAccount?->account_type === FinancialAccountType::CreditCard) {
                $type = TransactionType::CreditPurchase;
            }

            // Kiểm tra số dư âm nếu ví nguồn không cho phép âm và giao dịch ở trạng thái posted
            if ($status === TransactionStatus::Posted && $sourceAccount !== null && ! $sourceAccount->allow_negative) {
                if ($sourceAccount->account_type !== FinancialAccountType::CreditCard
                    && $sourceAccount->account_type !== FinancialAccountType::Payable) {
                    $needed = $amountMinor + $feeMinor;
                    if ($sourceAccount->currentBalanceMinor() < $needed) {
                        throw new FinancialInvariantException(
                            "Số dư tài khoản {$sourceAccount->name} không đủ để thực hiện giao dịch này."
                        );
                    }
                }
            }

            $occurredAt = DateBoundaryHelper::toUtcForStorage($data['occurred_at'] ?? DateBoundaryHelper::now());
            $effectiveDate = ! empty($data['effective_date'])
                ? (string) $data['effective_date']
                : DateBoundaryHelper::toEffectiveDate($occurredAt);

            $splits = $data['splits'] ?? [];
            if ($splits !== []) {
                $splitSum = array_sum(array_map(static fn (array $s): int => (int) $s['amount_minor'], $splits));
                if ($splitSum !== $amountMinor) {
                    throw new FinancialInvariantException(
                        "Tổng các khoản phân bổ ({$splitSum}) phải bằng chính xác tổng giao dịch ({$amountMinor})."
                    );
                }
            }

            $tx = Transaction::create([
                'user_id' => $userId,
                'code' => 'TX-'.strtoupper(Str::random(10)),
                'type' => $type,
                'title' => (string) ($data['title'] ?: $type->label()),
                'amount_minor' => $amountMinor,
                'currency_code' => (string) ($data['currency_code'] ?? 'VND'),
                'exchange_rate' => (string) ($data['exchange_rate'] ?? '1.00000000'),
                'base_amount_minor' => (int) ($data['base_amount_minor'] ?? $amountMinor),
                'fee_amount_minor' => $feeMinor,
                'source_account_id' => $sourceAccount?->id,
                'destination_account_id' => $destAccount?->id,
                'category_id' => $splits === [] ? ($data['category_id'] ?? null) : null,
                'payee_id' => $data['payee_id'] ?? null,
                'payment_method' => $data['payment_method'] ?? null,
                'occurred_at' => $occurredAt,
                'effective_date' => $effectiveDate,
                'due_date' => $data['due_date'] ?? null,
                'status' => $status,
                'reconciliation_status' => ReconciliationStatus::Unreconciled,
                'cash_flow_group' => $type->cashFlowGroup(),
                'is_reconciliation_adjustment' => (bool) ($data['is_reconciliation_adjustment'] ?? false),
                'related_transaction_id' => $data['related_transaction_id'] ?? null,
                'bank_reference' => $data['bank_reference'] ?? null,
                'external_id' => $data['external_id'] ?? null,
                'fingerprint' => $data['fingerprint'] ?? null,
                'source_origin' => (string) ($data['source_origin'] ?? 'manual'),
                'notes' => $data['notes'] ?? null,
                'posted_at' => $status === TransactionStatus::Posted ? now('UTC') : null,
                'version' => 1,
            ]);

            foreach (array_values($splits) as $idx => $split) {
                $splitAmount = (int) $split['amount_minor'];
                if ($splitAmount <= 0) {
                    throw new FinancialInvariantException('Mỗi dòng chia danh mục phải có số tiền > 0.');
                }

                TransactionSplit::create([
                    'transaction_id' => $tx->id,
                    'category_id' => (int) $split['category_id'],
                    'amount_minor' => $splitAmount,
                    'base_amount_minor' => $splitAmount,
                    'notes' => $split['notes'] ?? null,
                    'sort_order' => $idx,
                ]);
            }

            if (! empty($data['tag_ids'])) {
                $tx->tags()->sync($data['tag_ids']);
            }

            if ($status === TransactionStatus::Posted) {
                $postingDto = $this->mapper->toPostingRequest($tx);
                $this->ledgerPosting->post($postingDto);
                $this->dailyFinance->markNeedsReviewIfConfirmed($userId, $effectiveDate);
            }

            AuditLogger::recordForModel($userId, $tx, 'transaction.created', null, [
                'code' => $tx->code,
                'type' => $type->value,
                'amount_minor' => $amountMinor,
                'status' => $status->value,
            ]);

            return $tx->fresh(['sourceAccount', 'destinationAccount', 'category', 'splits.category', 'tags']);
        });
    }
}
