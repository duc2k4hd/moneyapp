<?php

declare(strict_types=1);

namespace App\Enums;

enum JournalEntryType: string
{
    case Normal = 'normal';
    case Opening = 'opening';
    case Reversal = 'reversal';
    case Adjustment = 'adjustment';
}
