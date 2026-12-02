<?php

declare(strict_types=1);

namespace App\Enums;

enum PlanPeriodType: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Yearly = 'yearly';
    case Event = 'event';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Theo ngày',
            self::Weekly => 'Theo tuần',
            self::Monthly => 'Theo tháng',
            self::Quarterly => 'Theo quý',
            self::Yearly => 'Theo năm',
            self::Event => 'Theo sự kiện',
        };
    }
}
