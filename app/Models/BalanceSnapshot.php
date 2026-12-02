<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BalanceSnapshot extends Model
{
    protected $fillable = [
        'user_id',
        'snapshot_date',
        'total_assets',
        'total_liabilities',
        'net_worth',
        'available_cash',
        'breakdown_json',
    ];

    protected function casts(): array
    {
        return [
            'snapshot_date' => 'immutable_date:Y-m-d',
            'total_assets' => 'integer',
            'total_liabilities' => 'integer',
            'net_worth' => 'integer',
            'available_cash' => 'integer',
            'breakdown_json' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
