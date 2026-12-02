<?php

declare(strict_types=1);

namespace App\Enums;

enum RecurrenceFrequency: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Hàng ngày',
            self::Weekly => 'Hàng tuần',
            self::Monthly => 'Hàng tháng',
            self::Quarterly => 'Hàng quý',
            self::Yearly => 'Hàng năm',
        };
    }
}
