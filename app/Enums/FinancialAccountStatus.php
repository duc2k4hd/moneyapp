<?php

declare(strict_types=1);

namespace App\Enums;

enum FinancialAccountStatus: string
{
    case Active = 'active';
    case Archived = 'archived';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Đang hoạt động',
            self::Archived => 'Đã lưu trữ',
            self::Closed => 'Đã đóng',
        };
    }
}
