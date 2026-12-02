<?php

declare(strict_types=1);

namespace App\Domain\Ledger\DTOs;

use App\Enums\JournalDirection;
use App\Exceptions\FinancialInvariantException;

final readonly class PostingLineDTO
{
    public function __construct(
        public int $ledgerAccountId,
        public JournalDirection $direction,
        public int $amountMinor,
        public ?int $financialAccountId = null,
        public ?int $categoryId = null,
        public string $currencyCode = 'VND',
        public string $exchangeRate = '1.00000000',
        public ?int $baseAmountMinor = null,
        public ?string $memo = null,
    ) {
        if ($this->amountMinor <= 0) {
            throw new FinancialInvariantException('Số tiền của từng dòng bút toán phải lớn hơn 0.');
        }

        $effectiveBase = $this->effectiveBaseAmountMinor();
        if ($effectiveBase <= 0) {
            throw new FinancialInvariantException('Số tiền quy đổi của dòng bút toán phải lớn hơn 0.');
        }
    }

    public function effectiveBaseAmountMinor(): int
    {
        return $this->baseAmountMinor ?? $this->amountMinor;
    }
}
