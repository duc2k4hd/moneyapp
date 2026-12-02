<?php

declare(strict_types=1);

namespace App\Enums;

enum RecurrenceStatus: string
{
    case Active = 'active';
    case Paused = 'paused';
    case Ended = 'ended';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Đang hoạt động',
            self::Paused => 'Tạm dừng',
            self::Ended => 'Đã kết thúc',
        };
    }
}
