<?php

declare(strict_types=1);

namespace App\Enums;

enum ExpenseNature: string
{
    case Fixed = 'fixed';
    case Variable = 'variable';
    case Essential = 'essential';
    case Discretionary = 'discretionary';
}
