<?php

declare(strict_types=1);

namespace App\Enums;

enum LedgerAccountType: string
{
    case Asset = 'asset';
    case Liability = 'liability';
    case Equity = 'equity';
    case Income = 'income';
    case Expense = 'expense';

    public function isDebitNormal(): bool
    {
        return match ($this) {
            self::Asset, self::Expense => true,
            self::Liability, self::Equity, self::Income => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Asset => 'Tài sản',
            self::Liability => 'Nợ phải trả',
            self::Equity => 'Vốn & Điều chỉnh',
            self::Income => 'Thu nhập',
            self::Expense => 'Chi phí',
        };
    }
}
