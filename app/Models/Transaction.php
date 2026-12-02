<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CashFlowGroup;
use App\Enums\ReconciliationStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    protected $fillable = [
        'user_id',
        'code',
        'type',
        'title',
        'amount_minor',
        'currency_code',
        'exchange_rate',
        'base_amount_minor',
        'fee_amount_minor',
        'source_account_id',
        'destination_account_id',
        'category_id',
        'payee_id',
        'payment_method',
        'occurred_at',
        'effective_date',
        'due_date',
        'status',
        'reconciliation_status',
        'cash_flow_group',
        'is_reconciliation_adjustment',
        'related_transaction_id',
        'bank_reference',
        'external_id',
        'fingerprint',
        'source_origin',
        'notes',
        'posted_at',
        'voided_at',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'status' => TransactionStatus::class,
            'reconciliation_status' => ReconciliationStatus::class,
            'cash_flow_group' => CashFlowGroup::class,
            'amount_minor' => 'integer',
            'base_amount_minor' => 'integer',
            'fee_amount_minor' => 'integer',
            'is_reconciliation_adjustment' => 'boolean',
            'occurred_at' => 'datetime',
            'effective_date' => 'date',
            'due_date' => 'date',
            'posted_at' => 'datetime',
            'voided_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sourceAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'source_account_id');
    }

    public function destinationAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'destination_account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function payee(): BelongsTo
    {
        return $this->belongsTo(Payee::class);
    }

    public function relatedTransaction(): BelongsTo
    {
        return $this->belongsTo(self::class, 'related_transaction_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(self::class, 'related_transaction_id')
            ->where('type', TransactionType::Refund)
            ->where('status', TransactionStatus::Posted);
    }

    public function splits(): HasMany
    {
        return $this->hasMany(TransactionSplit::class)->orderBy('sort_order');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'transaction_tags');
    }

    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    public function activeJournalEntry(): ?JournalEntry
    {
        return $this->journalEntries()
            ->whereDoesntHave('reversalRecord')
            ->latest('id')
            ->first();
    }

    public function refundedAmountMinor(): int
    {
        return (int) $this->refunds()->sum('amount_minor');
    }

    public function refundableRemainingMinor(): int
    {
        return max(0, $this->amount_minor - $this->refundedAmountMinor());
    }
}
