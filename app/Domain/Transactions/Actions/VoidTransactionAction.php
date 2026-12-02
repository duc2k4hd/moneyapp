<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Actions;

use App\Domain\DailyFinance\Services\DailyFinanceService;
use App\Domain\Ledger\Services\LedgerPostingService;
use App\Enums\TransactionStatus;
use App\Exceptions\FinancialInvariantException;
use App\Models\Transaction;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

final class VoidTransactionAction
{
    public function __construct(
        private readonly LedgerPostingService $ledgerPosting,
        private readonly DailyFinanceService $dailyFinance,
    ) {}

    public function execute(Transaction $transaction, int $userId, string $reason = 'Người dùng hủy giao dịch'): Transaction
    {
        if ($transaction->status === TransactionStatus::Voided) {
            throw new FinancialInvariantException('Giao dịch này đã bị hủy trước đó.');
        }

        return DB::transaction(function () use ($transaction, $userId, $reason): Transaction {
            if ($transaction->status === TransactionStatus::Posted) {
                $activeEntry = $transaction->activeJournalEntry();
                if ($activeEntry !== null) {
                    $this->ledgerPosting->reverse($activeEntry, $userId, $reason, 'void');
                }
                $this->dailyFinance->markNeedsReviewIfConfirmed($userId, $transaction->effective_date->toDateString());
            }

            $oldStatus = $transaction->status->value;

            $transaction->update([
                'status' => TransactionStatus::Voided,
                'voided_at' => now('UTC'),
                'version' => $transaction->version + 1,
            ]);

            AuditLogger::recordForModel($userId, $transaction, 'transaction.voided', ['status' => $oldStatus], [
                'status' => TransactionStatus::Voided->value,
            ], $reason);

            return $transaction;
        });
    }
}
