<?php

declare(strict_types=1);

namespace App\Enums;

enum OccurrenceStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case AutoPosted = 'auto_posted';
    case Skipped = 'skipped';
    case Modified = 'modified';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Chờ xác nhận',
            self::Confirmed => 'Đã xác nhận',
            self::AutoPosted => 'Tự động ghi sổ',
            self::Skipped => 'Đã bỏ qua',
            self::Modified => 'Đã chỉnh sửa',
        };
    }
}
