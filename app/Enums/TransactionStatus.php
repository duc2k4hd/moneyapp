<?php

declare(strict_types=1);

namespace App\Enums;

enum TransactionStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Posted = 'posted';
    case Voided = 'voided';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Nháp',
            self::Pending => 'Chờ xác nhận',
            self::Posted => 'Đã ghi sổ',
            self::Voided => 'Đã hủy',
        };
    }
}
