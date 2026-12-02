<?php

declare(strict_types=1);

namespace App\Domain\Ledger\DTOs;

use App\Enums\JournalDirection;
use App\Enums\JournalEntryType;
use App\Exceptions\UnbalancedJournalException;

final readonly class PostingRequestDTO
{
    public int $totalDebitMinor;

    public int $totalCreditMinor;

    /**
     * @param  non-empty-array<PostingLineDTO>  $lines
     */
    public function __construct(
        public int $userId,
        public JournalEntryType $entryType,
        public string $effectiveDate,
        public string $description,
        public array $lines,
        public ?int $transactionId = null,
        public ?int $createdBy = null,
    ) {
        if (count($this->lines) < 2) {
            throw new UnbalancedJournalException('Một bút toán kép bắt buộc phải có ít nhất 2 dòng.');
        }

        $debitSum = 0;
        $creditSum = 0;

        foreach ($this->lines as $line) {
            if (! $line instanceof PostingLineDTO) {
                throw new UnbalancedJournalException('Dòng bút toán không đúng định dạng PostingLineDTO.');
            }

            if ($line->direction === JournalDirection::Debit) {
                $debitSum += $line->effectiveBaseAmountMinor();
            } else {
                $creditSum += $line->effectiveBaseAmountMinor();
            }
        }

        if ($debitSum <= 0 || $debitSum !== $creditSum) {
            throw new UnbalancedJournalException(
                "Bút toán mất cân bằng: Debit ({$debitSum}) != Credit ({$creditSum})."
            );
        }

        $this->totalDebitMinor = $debitSum;
        $this->totalCreditMinor = $creditSum;
    }
}
