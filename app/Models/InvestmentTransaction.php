<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestmentTransaction extends Model
{
    protected $fillable = [
        'user_id',
        'investment_holding_id',
        'transaction_id',
        'action',
        'quantity_scaled',
        'unit_price_minor',
        'fee_minor',
        'gross_amount_minor',
        'realized_gain_minor',
        'occurred_date',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'quantity_scaled' => 'integer',
            'unit_price_minor' => 'integer',
            'fee_minor' => 'integer',
            'gross_amount_minor' => 'integer',
            'realized_gain_minor' => 'integer',
            'occurred_date' => 'immutable_date:Y-m-d',
        ];
    }

    public function holding(): BelongsTo
    {
        return $this->belongsTo(InvestmentHolding::class, 'investment_holding_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
