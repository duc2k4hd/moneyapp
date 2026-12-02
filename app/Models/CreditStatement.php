<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditStatement extends Model
{
    protected $fillable = [
        'credit_card_id',
        'period_start',
        'period_end',
        'due_date',
        'statement_balance_minor',
        'minimum_payment_minor',
        'paid_amount_minor',
        'status',
        'reconciled_at',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'immutable_date:Y-m-d',
            'period_end' => 'immutable_date:Y-m-d',
            'due_date' => 'immutable_date:Y-m-d',
            'statement_balance_minor' => 'integer',
            'minimum_payment_minor' => 'integer',
            'paid_amount_minor' => 'integer',
            'reconciled_at' => 'datetime',
        ];
    }

    public function creditCard(): BelongsTo
    {
        return $this->belongsTo(CreditCard::class);
    }
}
