<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountBalanceProjection extends Model
{
    protected $primaryKey = 'financial_account_id';

    public $incrementing = false;

    public const CREATED_AT = null;

    protected $fillable = [
        'financial_account_id',
        'ledger_account_id',
        'posted_balance_minor',
        'cleared_balance_minor',
        'reconciled_balance_minor',
        'last_journal_entry_id',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'posted_balance_minor' => 'integer',
            'cleared_balance_minor' => 'integer',
            'reconciled_balance_minor' => 'integer',
            'version' => 'integer',
            'updated_at' => 'datetime',
        ];
    }

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class);
    }

    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }
}
