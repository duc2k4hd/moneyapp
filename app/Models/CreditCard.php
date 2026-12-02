<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CreditCard extends Model
{
    protected $fillable = [
        'user_id',
        'financial_account_id',
        'bank_name',
        'last_four',
        'credit_limit_minor',
        'statement_day',
        'payment_due_day',
        'grace_days',
    ];

    protected function casts(): array
    {
        return [
            'credit_limit_minor' => 'integer',
            'statement_day' => 'integer',
            'payment_due_day' => 'integer',
            'grace_days' => 'integer',
        ];
    }

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class);
    }

    public function statements(): HasMany
    {
        return $this->hasMany(CreditStatement::class)->orderByDesc('period_end');
    }

    public function currentDebtMinor(): int
    {
        return $this->financialAccount->currentBalanceMinor();
    }

    public function availableLimitMinor(): int
    {
        return $this->credit_limit_minor - $this->currentDebtMinor();
    }
}
