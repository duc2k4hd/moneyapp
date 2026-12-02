<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BudgetRolloverMode;
use App\Enums\PlanPeriodType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Budget extends Model
{
    protected $fillable = [
        'user_id',
        'parent_budget_id',
        'name',
        'period_type',
        'limit_amount_minor',
        'rollover_mode',
        'rollover_cap_minor',
        'alert_thresholds',
        'is_active',
        'start_date',
        'end_date',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'period_type' => PlanPeriodType::class,
            'limit_amount_minor' => 'integer',
            'rollover_mode' => BudgetRolloverMode::class,
            'rollover_cap_minor' => 'integer',
            'alert_thresholds' => 'array',
            'is_active' => 'boolean',
            'start_date' => 'immutable_date:Y-m-d',
            'end_date' => 'immutable_date:Y-m-d',
            'version' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_budget_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_budget_id');
    }

    public function rules(): HasMany
    {
        return $this->hasMany(BudgetRule::class);
    }

    public function periods(): HasMany
    {
        return $this->hasMany(BudgetPeriod::class)->orderByDesc('period_start');
    }
}
