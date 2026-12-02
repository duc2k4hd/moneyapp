<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AssetType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    protected $fillable = [
        'user_id',
        'financial_account_id',
        'name',
        'asset_type',
        'is_standalone',
        'include_in_net_worth',
        'purchase_date',
        'purchase_price',
        'current_valuation',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'asset_type' => AssetType::class,
            'is_standalone' => 'boolean',
            'include_in_net_worth' => 'boolean',
            'purchase_date' => 'immutable_date:Y-m-d',
            'purchase_price' => 'integer',
            'current_valuation' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class);
    }

    public function valuations(): HasMany
    {
        return $this->hasMany(AssetValuation::class)->orderByDesc('valued_at')->orderByDesc('id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(AssetTransaction::class)->orderByDesc('occurred_date')->orderByDesc('id');
    }
}
