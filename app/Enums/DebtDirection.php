<?php

declare(strict_types=1);

namespace App\Enums;

enum DebtDirection: string
{
    case Payable = 'payable';
    case Receivable = 'receivable';

    public function label(): string
    {
        return $this === self::Payable ? 'Tôi đang nợ' : 'Người khác nợ tôi';
    }
}
