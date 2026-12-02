<?php

declare(strict_types=1);

namespace App\Enums;

enum ReconciliationStatus: string
{
    case Unreconciled = 'unreconciled';
    case Cleared = 'cleared';
    case Reconciled = 'reconciled';
}
