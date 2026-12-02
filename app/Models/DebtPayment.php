<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DebtPayment extends Model
{
    protected $fillable = [
        'debt_id',
        'transaction_id',
        'principal_minor',
        'interest_minor',
        'fee_minor',
        'paid_date',
    ];

    protected function casts(): array
    {
        return [
            'principal_minor' => 'integer',
            'interest_minor' => 'integer',
            'fee_minor' => 'integer',
            'paid_date' => 'immutable_date:Y-m-d',
        ];
    }

    public function debt(): BelongsTo
    {
        return $this->belongsTo(Debt::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
