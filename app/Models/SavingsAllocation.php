<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavingsAllocation extends Model
{
    protected $fillable = [
        'user_id',
        'savings_goal_id',
        'financial_account_id',
        'direction',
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

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class);
    }
}
