<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AssetType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvestmentHolding extends Model
{
    public const int QUANTITY_SCALE = 1_000_000;

    protected $fillable = [
        'user_id',
        'financial_account_id',
        'symbol',
        'name',
        'asset_type',
        'quantity_scaled',
        'avg_cost_minor',
        'total_cost_minor',
        'market_price_minor',
        'realized_gain_minor',
    ];

    protected function casts(): array
    {
        return [
            'asset_type' => AssetType::class,
            'quantity_scaled' => 'integer',
            'avg_cost_minor' => 'integer',
            'total_cost_minor' => 'integer',
            'market_price_minor' => 'integer',
            'realized_gain_minor' => 'integer',
        ];
    }

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InvestmentTransaction::class)->orderByDesc('occurred_date')->orderByDesc('id');
    }

    public function marketValueMinor(): int
    {
        if ($this->quantity_scaled <= 0 || $this->market_price_minor <= 0) {
            return 0;
        }

        $val = bcdiv(
            bcmul((string) $this->quantity_scaled, (string) $this->market_price_minor, 0),
            (string) self::QUANTITY_SCALE,
            0
        );

        return (int) $val;
    }

    public function unrealizedGainMinor(): int
    {
        if ($this->quantity_scaled <= 0) {
            return 0;
        }

        return $this->marketValueMinor() - (int) $this->total_cost_minor;
    }
}
