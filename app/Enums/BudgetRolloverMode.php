<?php

declare(strict_types=1);

namespace App\Enums;

enum BudgetRolloverMode: string
{
    case None = 'none';
    case SurplusOnly = 'surplus_only';
    case SurplusAndDeficit = 'surplus_and_deficit';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Không chuyển dư',
            self::SurplusOnly => 'Chỉ chuyển phần dư',
            self::SurplusAndDeficit => 'Chuyển cả phần dư và phần vượt',
        };
    }
}
