<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudgetPeriod extends Model
{
    protected $fillable = [
        'budget_id',
        'period_start',
        'period_end',
        'base_limit_minor',
        'rollover_amount_minor',
        'effective_limit_minor',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'immutable_date:Y-m-d',
            'period_end' => 'immutable_date:Y-m-d',
            'base_limit_minor' => 'integer',
            'rollover_amount_minor' => 'integer',
            'effective_limit_minor' => 'integer',
        ];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function alertLogs(): HasMany
    {
        return $this->hasMany(BudgetAlertLog::class);
    }
}
