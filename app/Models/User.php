<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'avatar_path',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'two_factor_confirmed_at',
    'pin_hash',
    'pin_failed_attempts',
    'pin_locked_until',
    'last_login_at',
    'is_admin',
    'is_active',
    'managed_by_admin_id',
])]
#[Hidden([
    'password',
    'remember_token',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'pin_hash',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'pin_hash' => 'hashed',
            'pin_failed_attempts' => 'integer',
            'pin_locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function settings(): HasOne
    {
        return $this->hasOne(UserSetting::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    public function hasPinEnabled(): bool
    {
        return $this->pin_hash !== null;
    }

    /**
     * Lấy hoặc khởi tạo bản ghi cài đặt mặc định cho người dùng.
     */
    public function getOrCreateSettings(): UserSetting
    {
        return $this->settings()->firstOrCreate(
            ['user_id' => $this->id],
            [
                'default_currency_code' => (string) config('moneyapp.default_currency', 'VND'),
                'week_starts_on' => (int) config('moneyapp.week_starts_on', 1),
                'month_start_day' => 1,
                'allow_negative_balance' => false,
                'low_balance_threshold_minor' => (int) config('moneyapp.defaults.low_balance_threshold_minor', 500_000),
                'privacy_mode' => (bool) config('moneyapp.defaults.privacy_mode', false),
                'ui_density' => 'comfortable',
                'sidebar_collapsed' => false,
                'default_landing_page' => 'dashboard',
                'daily_reminder_enabled' => true,
                'daily_reminder_time' => (string) config('moneyapp.defaults.daily_reminder_time', '22:00'),
                'email_privacy_mode' => (bool) config('moneyapp.defaults.email_privacy_mode', true),
                'budget_alert_thresholds' => config('moneyapp.defaults.budget_alert_thresholds', [50, 80, 100]),
            ]
        );
    }
}
