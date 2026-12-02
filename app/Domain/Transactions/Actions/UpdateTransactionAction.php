<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Actions;

use App\Domain\DailyFinance\Services\DailyFinanceService;
use App\Domain\Ledger\Services\LedgerPostingService;
use App\Domain\Transactions\Services\TransactionLedgerMapper;
use App\Enums\TransactionStatus;
use App\Exceptions\FinancialInvariantException;
use App\Exceptions\StaleObjectException;
use App\Models\Transaction;
use App\Models\TransactionSplit;
use App\Services\AuditLogger;
use App\Services\DateBoundaryHelper;
use Illuminate\Support\Facades\DB;

final class UpdateTransactionAction
{
    public function __construct(
        private readonly LedgerPostingService $ledgerPosting,
        private readonly TransactionLedgerMapper $mapper,
        private readonly DailyFinanceService $dailyFinance,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Transaction $transaction, array $data, int $expectedVersion): Transaction
    {
        if ($transaction->status === TransactionStatus::Voided) {
            throw new FinancialInvariantException('Không thể chỉnh sửa giao dịch đã hủy.');
        }

        return DB::transaction(function () use ($transaction, $data, $expectedVersion): Transaction {
            $oldSnapshot = $transaction->only(['title', 'amount_minor', 'source_account_id', 'destination_account_id', 'category_id', 'effective_date', 'status']);
            $wasPosted = $transaction->status === TransactionStatus::Posted;

            if ($wasPosted) {
                $activeEntry = $transaction->activeJournalEntry();
                if ($activeEntry !== null) {
                    $this->ledgerPosting->reverse($activeEntry, (int) $transaction->user_id, 'Chỉnh sửa giao dịch '.$transaction->code, 'edit_replace');
                }
            }

            $amountMinor = (int) ($data['amount_minor'] ?? $transaction->amount_minor);
            $splits = $data['splits'] ?? null;

            if (is_array($splits) && $splits !== []) {
                $splitSum = array_sum(array_map(static fn (array $s): int => (int) $s['amount_minor'], $splits));
                if ($splitSum !== $amountMinor) {
                    throw new FinancialInvariantException('Tổng các khoản phân bổ phải bằng tổng giao dịch.');
                }
            }

            $occurredAt = isset($data['occurred_at'])
                ? DateBoundaryHelper::toUtcForStorage($data['occurred_at'])
                : $transaction->occurred_at;

            $effectiveDate = $data['effective_date'] ?? DateBoundaryHelper::toEffectiveDate($occurredAt);
            $newStatus = isset($data['status'])
                ? ($data['status'] instanceof TransactionStatus ? $data['status'] : TransactionStatus::from((string) $data['status']))
                : $transaction->status;

            $affected = Transaction::query()
                ->where('id', $transaction->id)
                ->where('version', $expectedVersion)
                ->update([
                    'title' => (string) ($data['title'] ?? $transaction->title),
                    'amount_minor' => $amountMinor,
                    'base_amount_minor' => $amountMinor,
                    'fee_amount_minor' => (int) ($data['fee_amount_minor'] ?? $transaction->fee_amount_minor),
                    'source_account_id' => $data['source_account_id'] ?? $transaction->source_account_id,
                    'destination_account_id' => $data['destination_account_id'] ?? $transaction->destination_account_id,
                    'category_id' => (is_array($splits) && $splits !== []) ? null : ($data['category_id'] ?? $transaction->category_id),
                    'occurred_at' => $occurredAt,
                    'effective_date' => $effectiveDate,
                    'status' => $newStatus->value,
                    'notes' => $data['notes'] ?? $transaction->notes,
                    'posted_at' => $newStatus === TransactionStatus::Posted ? ($transaction->posted_at ?? now('UTC')) : null,
                    'version' => $expectedVersion + 1,
                    'updated_at' => now('UTC'),
                ]);

            if ($affected === 0) {
                throw new StaleObjectException('Giao dịch đã bị thay đổi ở phiên khác. Vui lòng tải lại.');
            }

            $transaction->refresh();

            if (is_array($splits)) {
                $transaction->splits()->delete();
                foreach (array_values($splits) as $idx => $split) {
                    TransactionSplit::create([
                        'transaction_id' => $transaction->id,
                        'category_id' => (int) $split['category_id'],
                        'amount_minor' => (int) $split['amount_minor'],
                        'base_amount_minor' => (int) $split['amount_minor'],
                        'notes' => $split['notes'] ?? null,
                        'sort_order' => $idx,
                    ]);
                }
            }

            if ($newStatus === TransactionStatus::Posted) {
                $this->ledgerPosting->post($this->mapper->toPostingRequest($transaction));
                $this->dailyFinance->markNeedsReviewIfConfirmed((int) $transaction->user_id, $oldSnapshot['effective_date']->toDateString());
                $this->dailyFinance->markNeedsReviewIfConfirmed((int) $transaction->user_id, (string) $effectiveDate);
            }

            AuditLogger::recordForModel($transaction->user_id, $transaction, 'transaction.updated', $oldSnapshot, $transaction->only(array_keys($oldSnapshot)));

            return $transaction->fresh(['sourceAccount', 'destinationAccount', 'category', 'splits.category']);
        });
    }
}
