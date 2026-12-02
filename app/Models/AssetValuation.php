<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetValuation extends Model
{
    protected $fillable = [
        'user_id',
        'asset_id',
        'valuation_amount',
        'valued_at',
        'source',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'valuation_amount' => 'integer',
            'valued_at' => 'immutable_date:Y-m-d',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
