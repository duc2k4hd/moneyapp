<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionSplit extends Model
{
    protected $fillable = [
        'transaction_id',
        'category_id',
        'amount_minor',
        'base_amount_minor',
        'notes',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'base_amount_minor' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
