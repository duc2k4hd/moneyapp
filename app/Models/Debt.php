<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DebtDirection;
use App\Enums\DebtStatus;
use App\Enums\InterestMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Debt extends Model
{
    protected $fillable = [
        'user_id',
        'direction',
        'name',
        'counterparty_name',
        'payee_id',
        'financial_account_id',
        'settlement_account_id',
        'origin_date',
        'due_date',
        'principal_minor',
        'principal_paid_minor',
        'interest_accrued_minor',
        'interest_paid_minor',
        'fee_paid_minor',
        'interest_rate_bps',
        'interest_method',
        'status',
        'notes',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'direction' => DebtDirection::class,
            'interest_method' => InterestMethod::class,
            'status' => DebtStatus::class,
            'origin_date' => 'immutable_date:Y-m-d',
            'due_date' => 'immutable_date:Y-m-d',
            'principal_minor' => 'integer',
            'principal_paid_minor' => 'integer',
            'interest_accrued_minor' => 'integer',
            'interest_paid_minor' => 'integer',
            'fee_paid_minor' => 'integer',
            'interest_rate_bps' => 'integer',
            'version' => 'integer',
        ];
    }

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DebtPayment::class)->orderByDesc('paid_date');
    }

    public function remainingPrincipalMinor(): int
    {
        return max(0, $this->principal_minor - $this->principal_paid_minor);
    }
}
