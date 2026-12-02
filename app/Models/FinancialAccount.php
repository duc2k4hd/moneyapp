<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FinancialAccountStatus;
use App\Enums\FinancialAccountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FinancialAccount extends Model
{
    protected $fillable = [
        'user_id',
        'ledger_account_id',
        'name',
        'account_type',
        'currency_code',
        'institution_name',
        'last_four',
        'icon',
        'color',
        'opening_balance_minor',
        'opening_date',
        'allow_negative',
        'low_balance_threshold_minor',
        'include_in_net_worth',
        'include_in_available_cash',
        'status',
        'sort_order',
        'notes',
        'closed_at',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'account_type' => FinancialAccountType::class,
            'status' => FinancialAccountStatus::class,
            'opening_balance_minor' => 'integer',
            'opening_date' => 'date',
            'allow_negative' => 'boolean',
            'low_balance_threshold_minor' => 'integer',
            'include_in_net_worth' => 'boolean',
            'include_in_available_cash' => 'boolean',
            'sort_order' => 'integer',
            'closed_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }

    public function balanceProjection(): HasOne
    {
        return $this->hasOne(AccountBalanceProjection::class, 'financial_account_id');
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class, 'financial_account_id');
    }

    public function currentBalanceMinor(): int
    {
        return (int) ($this->balanceProjection?->posted_balance_minor ?? 0);
    }
}
