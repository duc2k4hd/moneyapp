<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reconciliation extends Model
{
    protected $fillable = [
        'user_id',
        'financial_account_id',
        'reconciled_date',
        'statement_balance_minor',
        'system_balance_minor',
        'difference_minor',
        'adjustment_transaction_id',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'reconciled_date' => 'immutable_date:Y-m-d',
            'statement_balance_minor' => 'integer',
            'system_balance_minor' => 'integer',
            'difference_minor' => 'integer',
        ];
    }

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class);
    }

    public function adjustmentTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'adjustment_transaction_id');
    }
}
