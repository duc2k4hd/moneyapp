<?php

declare(strict_types=1);

namespace App\Enums;

enum GoalStatus: string
{
    case Active = 'active';
    case Completed = 'completed';
    case Paused = 'paused';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Đang thực hiện',
            self::Completed => 'Đã đạt mục tiêu',
            self::Paused => 'Tạm dừng',
            self::Cancelled => 'Đã hủy',
        };
    }
}
