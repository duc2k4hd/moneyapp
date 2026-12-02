<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSetting extends Model
{
    protected $fillable = [
        'user_id',
        'default_currency_code',
        'week_starts_on',
        'month_start_day',
        'allow_negative_balance',
        'low_balance_threshold_minor',
        'privacy_mode',
        'ui_density',
        'sidebar_collapsed',
        'default_landing_page',
        'daily_reminder_enabled',
        'daily_reminder_time',
        'email_privacy_mode',
        'budget_alert_thresholds',
    ];

    protected function casts(): array
    {
        return [
            'week_starts_on' => 'integer',
            'month_start_day' => 'integer',
            'allow_negative_balance' => 'boolean',
            'low_balance_threshold_minor' => 'integer',
            'privacy_mode' => 'boolean',
            'sidebar_collapsed' => 'boolean',
            'daily_reminder_enabled' => 'boolean',
            'email_privacy_mode' => 'boolean',
            'budget_alert_thresholds' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
