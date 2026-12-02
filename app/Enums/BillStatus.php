<?php

declare(strict_types=1);

namespace App\Enums;

enum BillStatus: string
{
    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Chưa Thanh Toán',
            self::Partial => 'Thanh Toán Một Phần',
            self::Paid => 'Đã Thanh Toán',
            self::Cancelled => 'Đã Hủy',
        };
    }
}
