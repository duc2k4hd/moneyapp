<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Services;

use App\Enums\JournalDirection;
use App\Models\AccountBalanceProjection;
use App\Models\FinancialAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use Illuminate\Support\Facades\DB;

/**
 * Kiểm tra tính cân bằng toàn bộ Sổ Cái Kép và dựng lại bảng chiếu số dư từ journal_lines.
 */
final class LedgerIntegrityService
{
    /**
     * @return array{
     *     is_balanced: bool,
     *     unbalanced_entries: list<array{id: int, entry_number: string, debit: int, credit: int}>,
     *     projection_mismatches: list<array{financial_account_id: int, name: string, projection: int, ledger: int, diff: int}>
     * }
     */
    public function verify(int $userId): array
    {
        // 1. Kiểm tra cân bằng từng JournalEntry trực tiếp từ journal_lines
        $unbalanced = [];
        $entrySums = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_entries.user_id', $userId)
            ->groupBy('journal_entries.id', 'journal_entries.entry_number')
            ->selectRaw("
                journal_entries.id,
                journal_entries.entry_number,
                SUM(CASE WHEN journal_lines.direction = 'debit' THEN journal_lines.base_amount_minor ELSE 0 END) as sum_debit,
                SUM(CASE WHEN journal_lines.direction = 'credit' THEN journal_lines.base_amount_minor ELSE 0 END) as sum_credit
            ")
            ->get();

        foreach ($entrySums as $row) {
            $debit = (int) $row->sum_debit;
            $credit = (int) $row->sum_credit;
            if ($debit !== $credit || $debit <= 0) {
                $unbalanced[] = [
                    'id' => (int) $row->id,
                    'entry_number' => (string) $row->entry_number,
                    'debit' => $debit,
                    'credit' => $credit,
                ];
            }
        }

        // 2. So sánh account_balance_projections với tổng tính lại từ journal_lines
        $mismatches = [];
        $accounts = FinancialAccount::query()
            ->with(['ledgerAccount', 'balanceProjection'])
            ->where('user_id', $userId)
            ->get();

        $ledgerBalances = $this->computeLedgerBalancesByLedgerId($userId);

        foreach ($accounts as $account) {
            $ledgerBalance = $this->computeAccountBalanceFromMap(
                $account->ledgerAccount->type->isDebitNormal(),
                $ledgerBalances[$account->ledger_account_id] ?? ['debit' => 0, 'credit' => 0]
            );
            $projectionBalance = (int) ($account->balanceProjection?->posted_balance_minor ?? 0);

            if ($ledgerBalance !== $projectionBalance) {
                $mismatches[] = [
                    'financial_account_id' => $account->id,
                    'name' => $account->name,
                    'projection' => $projectionBalance,
                    'ledger' => $ledgerBalance,
                    'diff' => $projectionBalance - $ledgerBalance,
                ];
            }
        }

        return [
            'is_balanced' => $unbalanced === [] && $mismatches === [],
            'unbalanced_entries' => $unbalanced,
            'projection_mismatches' => $mismatches,
        ];
    }

    /**
     * Dựng lại toàn bộ số dư account_balance_projections của user từ journal_lines.
     */
    public function rebuildProjections(int $userId): int
    {
        return DB::transaction(function () use ($userId): int {
            $accounts = FinancialAccount::query()
                ->with('ledgerAccount')
                ->where('user_id', $userId)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $ledgerBalances = $this->computeLedgerBalancesByLedgerId($userId);
            $latestEntryId = JournalEntry::query()
                ->where('user_id', $userId)
                ->max('id');

            $updatedCount = 0;

            foreach ($accounts as $account) {
                $balance = $this->computeAccountBalanceFromMap(
                    $account->ledgerAccount->type->isDebitNormal(),
                    $ledgerBalances[$account->ledger_account_id] ?? ['debit' => 0, 'credit' => 0]
                );

                AccountBalanceProjection::updateOrCreate(
                    ['financial_account_id' => $account->id],
                    [
                        'ledger_account_id' => $account->ledger_account_id,
                        'posted_balance_minor' => $balance,
                        'last_journal_entry_id' => $latestEntryId,
                        'updated_at' => now('UTC'),
                    ]
                );

                $updatedCount++;
            }

            return $updatedCount;
        });
    }

    /**
     * @return array<int, array{debit: int, credit: int}>
     */
    private function computeLedgerBalancesByLedgerId(int $userId): array
    {
        $rows = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_entries.user_id', $userId)
            ->groupBy('journal_lines.ledger_account_id', 'journal_lines.direction')
            ->selectRaw('journal_lines.ledger_account_id, journal_lines.direction, SUM(journal_lines.amount_minor) as total')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $lid = (int) $row->ledger_account_id;
            $dir = $row->direction instanceof JournalDirection
                ? $row->direction
                : JournalDirection::from((string) $row->direction);
            $map[$lid] ??= ['debit' => 0, 'credit' => 0];
            if ($dir === JournalDirection::Debit) {
                $map[$lid]['debit'] += (int) $row->total;
            } else {
                $map[$lid]['credit'] += (int) $row->total;
            }
        }

        return $map;
    }

    /**
     * @param  array{debit: int, credit: int}  $totals
     */
    private function computeAccountBalanceFromMap(bool $isDebitNormal, array $totals): int
    {
        return $isDebitNormal
            ? ($totals['debit'] - $totals['credit'])
            : ($totals['credit'] - $totals['debit']);
    }
}
