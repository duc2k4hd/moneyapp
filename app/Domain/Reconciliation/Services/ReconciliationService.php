<?php

declare(strict_types=1);

namespace App\Domain\Reconciliation\Services;

use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\JournalDirection;
use App\Enums\LedgerAccountType;
use App\Enums\TransactionType;
use App\Models\FinancialAccount;
use App\Models\Reconciliation;
use Illuminate\Support\Facades\DB;

final class ReconciliationService
{
    public function __construct(
        private readonly CreateTransactionAction $createTransaction,
    ) {}

    public function reconcile(
        int $userId,
        int $financialAccountId,
        string $reconciledDate,
        int $statementBalanceMinor,
        bool $createAdjustment = false,
        ?string $notes = null
    ): Reconciliation {
        $account = FinancialAccount::with('ledgerAccount')
            ->where('user_id', $userId)
            ->findOrFail($financialAccountId);

        return DB::transaction(function () use ($userId, $account, $reconciledDate, $statementBalanceMinor, $createAdjustment, $notes): Reconciliation {
            $row = DB::table('journal_lines')
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
                ->where('journal_entries.user_id', $userId)
                ->where('journal_lines.financial_account_id', $account->id)
                ->whereDate('journal_entries.effective_date', '<=', $reconciledDate)
                ->selectRaw(
                    'COALESCE(SUM(CASE WHEN journal_lines.direction = ? THEN journal_lines.base_amount_minor ELSE 0 END), 0) as total_debit,
                     COALESCE(SUM(CASE WHEN journal_lines.direction = ? THEN journal_lines.base_amount_minor ELSE 0 END), 0) as total_credit',
                    [JournalDirection::Debit->value, JournalDirection::Credit->value]
                )
                ->first();

            $debit = (int) ($row->total_debit ?? 0);
            $credit = (int) ($row->total_credit ?? 0);

            $systemBalance = $account->ledgerAccount?->type === LedgerAccountType::Liability
                ? ($credit - $debit)
                : ($debit - $credit);

            $diff = $statementBalanceMinor - $systemBalance;
            $adjustmentTxId = null;
            $status = $diff === 0 ? 'matched' : 'pending';

            if ($diff !== 0 && $createAdjustment) {
                $payload = [
                    'type' => TransactionType::BalanceAdjustment,
                    'title' => 'Điều chỉnh đối soát số dư: '.$account->name,
                    'amount_minor' => abs($diff),
                    'effective_date' => $reconciledDate,
                    'note' => $notes ?? 'Tạo tự động từ chức năng đối soát số dư.',
                ];

                if ($diff > 0) {
                    $payload['destination_account_id'] = $account->id;
                } else {
                    $payload['source_account_id'] = $account->id;
                }

                $tx = $this->createTransaction->execute($userId, $payload);
                $adjustmentTxId = $tx->id;
                $status = 'adjusted';
            }

            return Reconciliation::create([
                'user_id' => $userId,
                'financial_account_id' => $account->id,
                'reconciled_date' => $reconciledDate,
                'statement_balance_minor' => $statementBalanceMinor,
                'system_balance_minor' => $systemBalance,
                'difference_minor' => $diff,
                'adjustment_transaction_id' => $adjustmentTxId,
                'status' => $status,
                'notes' => $notes,
            ]);
        });
    }
}
