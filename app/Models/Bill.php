<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BillStatus;
use App\Services\DateBoundaryHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bill extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'payee_id',
        'category_id',
        'expected_account_id',
        'recurring_rule_id',
        'expected_amount_minor',
        'actual_amount_minor',
        'paid_amount_minor',
        'issue_date',
        'due_date',
        'paid_at',
        'status',
        'reminder_days',
        'notes',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'expected_amount_minor' => 'integer',
            'actual_amount_minor' => 'integer',
            'paid_amount_minor' => 'integer',
            'issue_date' => 'immutable_date:Y-m-d',
            'due_date' => 'immutable_date:Y-m-d',
            'paid_at' => 'datetime',
            'status' => BillStatus::class,
            'reminder_days' => 'array',
            'version' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function expectedAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'expected_account_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BillPayment::class);
    }

    public function targetAmountMinor(): int
    {
        return $this->actual_amount_minor ?? $this->expected_amount_minor;
    }

    public function remainingAmountMinor(): int
    {
        return max(0, $this->targetAmountMinor() - $this->paid_amount_minor);
    }

    public function isOverdue(?string $today = null): bool
    {
        if (! in_array($this->status, [BillStatus::Unpaid, BillStatus::Partial], true)) {
            return false;
        }

        if ($this->remainingAmountMinor() <= 0) {
            return false;
        }

        $todayStr = $today ?? DateBoundaryHelper::todayString();

        return $this->due_date->toDateString() < $todayStr;
    }
}
