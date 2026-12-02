<?php

declare(strict_types=1);

namespace App\Domain\DailyFinance\Services;

use App\Enums\DailyReviewStatus;
use App\Enums\JournalDirection;
use App\Enums\LedgerAccountType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Exceptions\FinancialInvariantException;
use App\Models\DailyFinanceReview;
use App\Models\FinancialAccount;
use App\Models\JournalLine;
use App\Models\Transaction;
use App\Services\AuditLogger;
use Illuminate\Support\Collection;

final class DailyFinanceService
{
    /**
     * Tổng hợp số liệu tài chính và trạng thái xác nhận của một ngày lịch cụ thể (Asia/Ho_Chi_Minh).
     *
     * @return array{
     *     date: string,
     *     review: DailyFinanceReview,
     *     opening_cash_minor: int,
     *     closing_cash_minor: int,
     *     income_minor: int,
     *     expense_minor: int,
     *     internal_transfer_minor: int,
     *     posted_transactions: Collection<int, Transaction>,
     *     pending_transactions: Collection<int, Transaction>
     * }
     */
    public function getSummaryForDate(int $userId, string $date): array
    {
        $review = $this->findOrCreateReview($userId, $date);

        $cashLedgerIds = FinancialAccount::query()
            ->where('user_id', $userId)
            ->where('include_in_available_cash', true)
            ->pluck('ledger_account_id')
            ->all();

        $openingCash = $cashLedgerIds !== []
            ? $this->sumCashBalanceBeforeDate($userId, $cashLedgerIds, $date)
            : 0;

        $closingCash = $cashLedgerIds !== []
            ? $this->sumCashBalanceUpToDate($userId, $cashLedgerIds, $date)
            : 0;

        $transactions = Transaction::query()
            ->with(['sourceAccount', 'destinationAccount', 'category', 'splits.category'])
            ->where('user_id', $userId)
            ->whereDate('effective_date', $date)
            ->whereIn('status', [TransactionStatus::Posted->value, TransactionStatus::Pending->value])
            ->orderByDesc('id')
            ->get();

        $posted = $transactions->where('status', TransactionStatus::Posted)->values();
        $pending = $transactions->where('status', TransactionStatus::Pending)->values();

        // Thu nhập & Chi tiêu ròng trong ngày từ Sổ cái kép
        $daySums = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->leftJoin('transaction_reversals', 'transaction_reversals.original_entry_id', '=', 'journal_entries.id')
            ->where('journal_entries.user_id', $userId)
            ->whereNull('transaction_reversals.id')
            ->where('journal_entries.entry_type', '!=', 'reversal')
            ->whereDate('journal_entries.effective_date', $date)
            ->whereIn('ledger_accounts.type', [LedgerAccountType::Income->value, LedgerAccountType::Expense->value])
            ->groupBy('ledger_accounts.type', 'journal_lines.direction')
            ->selectRaw('ledger_accounts.type as acct_type, journal_lines.direction, SUM(journal_lines.base_amount_minor) as total')
            ->get();

        $incomeMinor = 0;
        $expenseMinor = 0;
        foreach ($daySums as $row) {
            $dir = $row->direction instanceof JournalDirection ? $row->direction : JournalDirection::from((string) $row->direction);
            $amt = (int) $row->total;
            if ((string) $row->acct_type === LedgerAccountType::Income->value) {
                $incomeMinor += $dir === JournalDirection::Credit ? $amt : -$amt;
            } else {
                $expenseMinor += $dir === JournalDirection::Debit ? $amt : -$amt;
            }
        }

        $transferMinor = (int) $posted
            ->whereIn('type', [TransactionType::Transfer, TransactionType::SavingTransfer])
            ->sum('amount_minor');

        return [
            'date' => $date,
            'review' => $review,
            'opening_cash_minor' => $openingCash,
            'closing_cash_minor' => $closingCash,
            'income_minor' => $incomeMinor,
            'expense_minor' => $expenseMinor,
            'internal_transfer_minor' => $transferMinor,
            'posted_transactions' => $posted,
            'pending_transactions' => $pending,
        ];
    }

    public function confirmDay(int $userId, string $date, DailyReviewStatus $targetStatus, ?string $notes = null): DailyFinanceReview
    {
        if (! in_array($targetStatus, [DailyReviewStatus::Confirmed, DailyReviewStatus::NoActivity], true)) {
            throw new FinancialInvariantException('Trạng thái xác nhận ngày không hợp lệ.');
        }

        $hasPostedTx = Transaction::query()
            ->where('user_id', $userId)
            ->whereDate('effective_date', $date)
            ->where('status', TransactionStatus::Posted->value)
            ->exists();

        if ($targetStatus === DailyReviewStatus::NoActivity && $hasPostedTx) {
            throw new FinancialInvariantException('Ngày này đã có giao dịch ghi sổ, không thể xác nhận "Không phát sinh giao dịch".');
        }

        $review = $this->findOrCreateReview($userId, $date);

        $oldStatus = $review->status->value;

        $review->update([
            'status' => $targetStatus,
            'notes' => $notes ?? $review->notes,
            'confirmed_at' => now('UTC'),
        ]);

        AuditLogger::recordForModel($userId, $review, 'daily.confirmed', ['status' => $oldStatus], [
            'status' => $targetStatus->value,
            'review_date' => $date,
        ]);

        return $review;
    }

    public function reopenDay(int $userId, string $date): DailyFinanceReview
    {
        $review = $this->findOrCreateReview($userId, $date);

        $oldStatus = $review->status->value;
        $review->update([
            'status' => DailyReviewStatus::NotReviewed,
            'reopened_at' => now('UTC'),
        ]);

        AuditLogger::recordForModel($userId, $review, 'daily.reopened', ['status' => $oldStatus], [
            'status' => DailyReviewStatus::NotReviewed->value,
            'review_date' => $date,
        ]);

        return $review;
    }

    /**
     * Nếu ngày đã được xác nhận trước đó mà có biến động giao dịch, tự động chuyển sang needs_review.
     */
    public function markNeedsReviewIfConfirmed(int $userId, string $date): void
    {
        $review = DailyFinanceReview::query()
            ->where('user_id', $userId)
            ->whereDate('review_date', $date)
            ->first();

        if ($review !== null && in_array($review->status, [DailyReviewStatus::Confirmed, DailyReviewStatus::NoActivity], true)) {
            $review->update(['status' => DailyReviewStatus::NeedsReview]);
        }
    }

    private function findOrCreateReview(int $userId, string $date): DailyFinanceReview
    {
        $existing = DailyFinanceReview::query()
            ->where('user_id', $userId)
            ->whereDate('review_date', $date)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return DailyFinanceReview::create([
            'user_id' => $userId,
            'review_date' => $date,
            'status' => DailyReviewStatus::NotReviewed,
        ]);
    }

    /**
     * @param  list<int>  $ledgerIds
     */
    private function sumCashBalanceBeforeDate(int $userId, array $ledgerIds, string $date): int
    {
        return $this->sumCashBalance($userId, $ledgerIds, '<', $date);
    }

    /**
     * @param  list<int>  $ledgerIds
     */
    private function sumCashBalanceUpToDate(int $userId, array $ledgerIds, string $date): int
    {
        return $this->sumCashBalance($userId, $ledgerIds, '<=', $date);
    }

    /**
     * @param  list<int>  $ledgerIds
     */
    private function sumCashBalance(int $userId, array $ledgerIds, string $operator, string $date): int
    {
        $rows = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_entries.user_id', $userId)
            ->whereIn('journal_lines.ledger_account_id', $ledgerIds)
            ->whereDate('journal_entries.effective_date', $operator, $date)
            ->groupBy('journal_lines.direction')
            ->selectRaw('journal_lines.direction, SUM(journal_lines.amount_minor) as total')
            ->get();

        $balance = 0;
        foreach ($rows as $row) {
            $dir = $row->direction instanceof JournalDirection ? $row->direction : JournalDirection::from((string) $row->direction);
            $balance += $dir === JournalDirection::Debit ? (int) $row->total : -(int) $row->total;
        }

        return $balance;
    }
}
