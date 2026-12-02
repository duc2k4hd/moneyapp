<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OccurrenceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringOccurrence extends Model
{
    protected $fillable = [
        'recurring_rule_id',
        'scheduled_date',
        'expected_amount_minor',
        'status',
        'transaction_id',
        'bill_id',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'immutable_date:Y-m-d',
            'expected_amount_minor' => 'integer',
            'status' => OccurrenceStatus::class,
            'processed_at' => 'datetime',
        ];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(RecurringRule::class, 'recurring_rule_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
