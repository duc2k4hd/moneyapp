<?php

declare(strict_types=1);

namespace App\Enums;

enum CategoryType: string
{
    case Income = 'income';
    case Expense = 'expense';

    public function label(): string
    {
        return $this === self::Income ? 'Thu nhập' : 'Chi tiêu';
    }
}
