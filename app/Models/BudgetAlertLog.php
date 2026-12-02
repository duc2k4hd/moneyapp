<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BudgetAlertLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['budget_period_id', 'threshold_percent', 'triggered_at'];

    protected function casts(): array
    {
        return [
            'threshold_percent' => 'integer',
            'triggered_at' => 'datetime',
        ];
    }
}
