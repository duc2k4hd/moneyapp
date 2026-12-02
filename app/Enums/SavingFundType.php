<?php

declare(strict_types=1);

namespace App\Enums;

enum SavingFundType: string
{
    case LinkedAccount = 'linked_account';
    case VirtualAllocation = 'virtual_allocation';

    public function label(): string
    {
        return match ($this) {
            self::LinkedAccount => 'Tài khoản tiết kiệm thực',
            self::VirtualAllocation => 'Quỹ ảo trích từ ví',
        };
    }
}
