<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DailyReviewStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyFinanceReview extends Model
{
    protected $fillable = [
        'user_id',
        'review_date',
        'status',
        'notes',
        'confirmed_at',
        'reopened_at',
    ];

    protected function casts(): array
    {
        return [
            'review_date' => 'immutable_date:Y-m-d',
            'status' => DailyReviewStatus::class,
            'confirmed_at' => 'datetime',
            'reopened_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
