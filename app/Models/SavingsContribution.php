<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavingsContribution extends Model
{
    protected $fillable = [
        'user_id',
        'savings_goal_id',
        'transaction_id',
        'contribution_type',
        'amount',
        'occurred_date',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'occurred_date' => 'immutable_date:Y-m-d',
        ];
    }

    public function savingsGoal(): BelongsTo
    {
        return $this->belongsTo(SavingsGoal::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
