<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GoalStatus;
use App\Enums\SavingFundType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SavingsGoal extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'fund_type',
        'financial_account_id',
        'target_amount',
        'current_amount',
        'planned_monthly_amount',
        'interest_rate_bps',
        'target_date',
        'status',
        'icon',
        'color',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'fund_type' => SavingFundType::class,
            'status' => GoalStatus::class,
            'target_amount' => 'integer',
            'current_amount' => 'integer',
            'planned_monthly_amount' => 'integer',
            'interest_rate_bps' => 'integer',
            'target_date' => 'immutable_date:Y-m-d',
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

    public function allocations(): HasMany
    {
        return $this->hasMany(SavingsAllocation::class)->orderByDesc('occurred_date')->orderByDesc('id');
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(SavingsContribution::class)->orderByDesc('occurred_date')->orderByDesc('id');
    }

    public function effectiveBalance(): int
    {
        if ($this->fund_type === SavingFundType::LinkedAccount && $this->financialAccount !== null) {
            return (int) ($this->financialAccount->balanceProjection?->posted_balance_minor ?? $this->current_amount);
        }

        return (int) $this->current_amount;
    }

    public function progressPercent(): int
    {
        if ($this->target_amount <= 0) {
            return 0;
        }

        $pct = (int) floor(($this->effectiveBalance() * 100) / $this->target_amount);

        return min(100, max(0, $pct));
    }

    public function estimatedMonthsToTarget(): ?int
    {
        $remaining = max(0, $this->target_amount - $this->effectiveBalance());
        if ($remaining === 0) {
            return 0;
        }

        if ($this->planned_monthly_amount <= 0) {
            return null;
        }

        return (int) ceil($remaining / $this->planned_monthly_amount);
    }
}
