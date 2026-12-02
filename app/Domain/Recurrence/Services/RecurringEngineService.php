<?php

declare(strict_types=1);

namespace App\Domain\Recurrence\Services;

use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Domain\Transactions\Actions\UpdateTransactionAction;
use App\Enums\OccurrenceStatus;
use App\Enums\RecurrenceStatus;
use App\Enums\TransactionStatus;
use App\Exceptions\FinancialInvariantException;
use App\Models\RecurringOccurrence;
use App\Models\RecurringRule;
use App\Models\Transaction;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class RecurringEngineService
{
    public function __construct(
        private readonly RecurrenceDateCalculator $calculator,
        private readonly CreateTransactionAction $createTransaction,
        private readonly UpdateTransactionAction $updateTransaction,
    ) {}

    /**
     * Sinh các occurrence đến hạn tính tới $upToDate (idempotent, an toàn khi downtime).
     */
    public function generateDueOccurrences(string $upToDate, ?int $userId = null): int
    {
        $rules = RecurringRule::query()
            ->where('status', RecurrenceStatus::Active->value)
            ->whereNotNull('next_run_date')
            ->whereDate('next_run_date', '<=', $upToDate)
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->get();

        $createdCount = 0;

        foreach ($rules as $rule) {
            while ($rule->next_run_date !== null && $rule->next_run_date->toDateString() <= $upToDate) {
                $scheduledDate = $rule->next_run_date->toDateString();

                $created = DB::transaction(function () use ($rule, $scheduledDate): bool {
                    try {
                        $txStatus = $rule->auto_post ? TransactionStatus::Posted : TransactionStatus::Pending;

                        $tx = $this->createTransaction->execute($rule->user_id, [
                            'type' => $rule->transaction_type,
                            'title' => $rule->title,
                            'amount_minor' => $rule->amount_minor,
                            'source_account_id' => $rule->source_account_id,
                            'destination_account_id' => $rule->destination_account_id,
                            'category_id' => $rule->category_id,
                            'payee_id' => $rule->payee_id,
                            'effective_date' => $scheduledDate,
                            'occurred_at' => $scheduledDate.' 08:00:00',
                            'status' => $txStatus,
                            'source_origin' => 'recurring',
                        ]);

                        RecurringOccurrence::create([
                            'recurring_rule_id' => $rule->id,
                            'scheduled_date' => $scheduledDate,
                            'expected_amount_minor' => $rule->amount_minor,
                            'status' => $rule->auto_post ? OccurrenceStatus::AutoPosted : OccurrenceStatus::Pending,
                            'transaction_id' => $tx->id,
                            'processed_at' => $rule->auto_post ? now('UTC') : null,
                        ]);

                        return true;
                    } catch (QueryException) {
                        // UNIQUE(recurring_rule_id, scheduled_date) ngăn trùng occurrence
                        return false;
                    }
                });

                if ($created) {
                    $createdCount++;
                }

                $nextDate = $this->calculator->nextDate($rule, $scheduledDate);
                $rule->update([
                    'next_run_date' => $nextDate,
                    'status' => $nextDate === null ? RecurrenceStatus::Ended : $rule->status,
                ]);
                $rule->refresh();
            }
        }

        return $createdCount;
    }

    public function confirmOccurrence(RecurringOccurrence $occurrence, int $userId, ?int $overrideAmountMinor = null): Transaction
    {
        if ($occurrence->rule->user_id !== $userId) {
            throw new FinancialInvariantException('Không có quyền xác nhận kỳ định kỳ này.');
        }

        if ($occurrence->status === OccurrenceStatus::Confirmed || $occurrence->status === OccurrenceStatus::AutoPosted) {
            throw new FinancialInvariantException('Kỳ định kỳ này đã được xác nhận ghi sổ.');
        }

        return DB::transaction(function () use ($occurrence, $overrideAmountMinor): Transaction {
            $tx = $occurrence->transaction;
            if ($tx === null) {
                throw new FinancialInvariantException('Thiếu giao dịch liên kết với kỳ định kỳ.');
            }

            $updatedTx = $this->updateTransaction->execute($tx, [
                'amount_minor' => $overrideAmountMinor ?? $tx->amount_minor,
                'status' => TransactionStatus::Posted,
            ], $tx->version);

            $occurrence->update([
                'status' => OccurrenceStatus::Confirmed,
                'processed_at' => now('UTC'),
            ]);

            return $updatedTx;
        });
    }

    public function skipOccurrence(RecurringOccurrence $occurrence, int $userId): void
    {
        if ($occurrence->rule->user_id !== $userId) {
            throw new FinancialInvariantException('Không có quyền thao tác kỳ định kỳ này.');
        }

        $occurrence->update([
            'status' => OccurrenceStatus::Skipped,
            'processed_at' => now('UTC'),
        ]);
    }
}
