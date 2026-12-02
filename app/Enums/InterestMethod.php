<?php

declare(strict_types=1);

namespace App\Enums;

enum InterestMethod: string
{
    case None = 'none';
    case Fixed = 'fixed';
    case ReducingBalance = 'reducing_balance';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Không lãi suất (0%)',
            self::Fixed => 'Lãi cố định trên gốc',
            self::ReducingBalance => 'Dư nợ giảm dần',
            self::Manual => 'Nhập lịch thủ công',
        };
    }
}
