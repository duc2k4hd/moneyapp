<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Services;

use App\Domain\Ledger\DTOs\PostingLineDTO;
use App\Domain\Ledger\DTOs\PostingRequestDTO;
use App\Enums\JournalDirection;
use App\Enums\JournalEntryType;
use App\Exceptions\FinancialInvariantException;
use App\Models\AccountBalanceProjection;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\TransactionReversal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Dịch vụ trung tâm duy nhất được phép ghi bút toán kép và cập nhật bảng chiếu số dư.
 */
final class LedgerPostingService
{
    /**
     * Ghi nhận một bút toán mới (bất biến) và cập nhật đồng bộ account_balance_projections.
     */
    public function post(PostingRequestDTO $dto): JournalEntry
    {
        return DB::transaction(function () use ($dto): JournalEntry {
            // 1. Thu thập và sắp xếp ID tài khoản tăng dần để chống deadlock khi ghi song song
            $ledgerIds = array_values(array_unique(array_map(
                static fn (PostingLineDTO $l): int => $l->ledgerAccountId,
                $dto->lines
            )));
            sort($ledgerIds);

            $lockedAccounts = LedgerAccount::query()
                ->where('user_id', $dto->userId)
                ->whereIn('id', $ledgerIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($lockedAccounts->count() !== count($ledgerIds)) {
                throw new FinancialInvariantException('Một hoặc nhiều tài khoản Sổ cái không tồn tại hoặc không thuộc quyền sở hữu.');
            }

            // 2. Tạo mã bút toán duy nhất
            $entryNumber = $this->generateEntryNumber($dto->effectiveDate);

            $journalEntry = JournalEntry::create([
                'user_id' => $dto->userId,
                'entry_number' => $entryNumber,
                'transaction_id' => $dto->transactionId,
                'entry_type' => $dto->entryType,
                'effective_date' => $dto->effectiveDate,
                'posted_at' => now('UTC'),
                'description' => $dto->description,
                'total_debit_minor' => $dto->totalDebitMinor,
                'total_credit_minor' => $dto->totalCreditMinor,
                'created_by' => $dto->createdBy ?? $dto->userId,
            ]);

            // 3. Ghi các dòng bút toán và tính delta cho bảng chiếu số dư
            $projectionDeltas = [];
            foreach (array_values($dto->lines) as $order => $line) {
                JournalLine::create([
                    'journal_entry_id' => $journalEntry->id,
                    'ledger_account_id' => $line->ledgerAccountId,
                    'financial_account_id' => $line->financialAccountId,
                    'category_id' => $line->categoryId,
                    'direction' => $line->direction,
                    'amount_minor' => $line->amountMinor,
                    'currency_code' => $line->currencyCode,
                    'exchange_rate' => $line->exchangeRate,
                    'base_amount_minor' => $line->effectiveBaseAmountMinor(),
                    'memo' => $line->memo,
                    'line_order' => $order,
                ]);

                if ($line->financialAccountId !== null) {
                    /** @var LedgerAccount $ledgerAccount */
                    $ledgerAccount = $lockedAccounts->get($line->ledgerAccountId);
                    $delta = $this->computeSignedDelta(
                        $ledgerAccount->type->isDebitNormal(),
                        $line->direction,
                        $line->amountMinor
                    );
                    $projectionDeltas[$line->financialAccountId] = ($projectionDeltas[$line->financialAccountId] ?? 0) + $delta;
                }
            }

            // 4. Cập nhật đồng bộ account_balance_projections theo thứ tự ID tăng dần
            if ($projectionDeltas !== []) {
                ksort($projectionDeltas);
                $this->applyProjectionDeltas($projectionDeltas, $journalEntry->id);
            }

            return $journalEntry->load('lines');
        }, attempts: 3);
    }

    /**
     * Đảo một bút toán đã ghi sổ (tạo bút toán đối ứng ngược chiều, tuyệt đối không sửa/xóa bản gốc).
     */
    public function reverse(
        JournalEntry $originalEntry,
        int $userId,
        string $reason,
        string $reversalType = 'void',
        ?string $reversalEffectiveDate = null,
    ): JournalEntry {
        return DB::transaction(function () use ($originalEntry, $userId, $reason, $reversalType, $reversalEffectiveDate): JournalEntry {
            $alreadyReversed = TransactionReversal::query()
                ->where('original_entry_id', $originalEntry->id)
                ->lockForUpdate()
                ->exists();

            if ($alreadyReversed) {
                throw new FinancialInvariantException("Bút toán {$originalEntry->entry_number} đã được đảo trước đó.");
            }

            $originalLines = $originalEntry->lines()->get();
            if ($originalLines->isEmpty()) {
                throw new FinancialInvariantException('Không tìm thấy dòng bút toán để đảo.');
            }

            $reversedLines = [];
            foreach ($originalLines as $line) {
                $reversedLines[] = new PostingLineDTO(
                    ledgerAccountId: (int) $line->ledger_account_id,
                    direction: $line->direction->opposite(),
                    amountMinor: (int) $line->amount_minor,
                    financialAccountId: $line->financial_account_id !== null ? (int) $line->financial_account_id : null,
                    categoryId: $line->category_id !== null ? (int) $line->category_id : null,
                    currencyCode: (string) $line->currency_code,
                    exchangeRate: (string) $line->exchange_rate,
                    baseAmountMinor: (int) $line->base_amount_minor,
                    memo: 'Đảo bút toán: '.($line->memo ?? $originalEntry->description),
                );
            }

            $reversalDto = new PostingRequestDTO(
                userId: $originalEntry->user_id,
                entryType: JournalEntryType::Reversal,
                effectiveDate: $reversalEffectiveDate ?? $originalEntry->effective_date->toDateString(),
                description: "Đảo {$originalEntry->entry_number}: {$reason}",
                lines: $reversedLines,
                transactionId: $originalEntry->transaction_id,
                createdBy: $userId,
            );

            $reversalEntry = $this->post($reversalDto);

            TransactionReversal::create([
                'original_transaction_id' => $originalEntry->transaction_id,
                'original_entry_id' => $originalEntry->id,
                'reversal_entry_id' => $reversalEntry->id,
                'reversal_type' => $reversalType,
                'reason' => $reason,
                'reversed_by' => $userId,
                'reversed_at' => now('UTC'),
            ]);

            return $reversalEntry;
        }, attempts: 3);
    }

    private function computeSignedDelta(bool $isDebitNormal, JournalDirection $direction, int $amountMinor): int
    {
        if ($isDebitNormal) {
            return $direction === JournalDirection::Debit ? $amountMinor : -$amountMinor;
        }

        return $direction === JournalDirection::Credit ? $amountMinor : -$amountMinor;
    }

    /**
     * @param  array<int, int>  $projectionDeltas
     */
    private function applyProjectionDeltas(array $projectionDeltas, int $journalEntryId): void
    {
        $projections = AccountBalanceProjection::query()
            ->whereIn('financial_account_id', array_keys($projectionDeltas))
            ->orderBy('financial_account_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('financial_account_id');

        foreach ($projectionDeltas as $accountId => $delta) {
            /** @var AccountBalanceProjection|null $proj */
            $proj = $projections->get($accountId);
            if ($proj === null) {
                throw new FinancialInvariantException("Thiếu bảng chiếu số dư cho tài khoản #{$accountId}.");
            }

            $proj->forceFill([
                'posted_balance_minor' => $proj->posted_balance_minor + $delta,
                'last_journal_entry_id' => $journalEntryId,
                'version' => $proj->version + 1,
                'updated_at' => now('UTC'),
            ])->save();
        }
    }

    private function generateEntryNumber(string $effectiveDate): string
    {
        $ym = str_replace('-', '', substr($effectiveDate, 0, 7));

        return 'JE-'.$ym.'-'.strtoupper(Str::random(8));
    }
}
