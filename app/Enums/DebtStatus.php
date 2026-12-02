<?php

declare(strict_types=1);

namespace App\Enums;

enum DebtStatus: string
{
    case Active = 'active';
    case Partial = 'partial';
    case Settled = 'settled';
    case WrittenOff = 'written_off';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Đang theo dõi',
            self::Partial => 'Trả một phần',
            self::Settled => 'Đã tất toán',
            self::WrittenOff => 'Đã xóa nợ',
        };
    }
}
