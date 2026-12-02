<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RecurrenceFrequency;
use App\Enums\RecurrenceStatus;
use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecurringRule extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'transaction_type',
        'amount_minor',
        'source_account_id',
        'destination_account_id',
        'category_id',
        'payee_id',
        'frequency',
        'interval_value',
        'day_of_month',
        'is_end_of_month',
        'day_of_week',
        'start_date',
        'end_date',
        'next_run_date',
        'auto_post',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'transaction_type' => TransactionType::class,
            'amount_minor' => 'integer',
            'frequency' => RecurrenceFrequency::class,
            'interval_value' => 'integer',
            'day_of_month' => 'integer',
            'is_end_of_month' => 'boolean',
            'day_of_week' => 'integer',
            'start_date' => 'immutable_date:Y-m-d',
            'end_date' => 'immutable_date:Y-m-d',
            'next_run_date' => 'immutable_date:Y-m-d',
            'auto_post' => 'boolean',
            'status' => RecurrenceStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(RecurringOccurrence::class)->orderByDesc('scheduled_date');
    }
}
