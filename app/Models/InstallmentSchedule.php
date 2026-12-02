<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstallmentSchedule extends Model
{
    protected $fillable = [
        'installment_id',
        'period_no',
        'due_date',
        'principal_minor',
        'interest_minor',
        'fee_minor',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'period_no' => 'integer',
            'due_date' => 'immutable_date:Y-m-d',
            'principal_minor' => 'integer',
            'interest_minor' => 'integer',
            'fee_minor' => 'integer',
        ];
    }

    public function installment(): BelongsTo
    {
        return $this->belongsTo(Installment::class);
    }

    public function totalMinor(): int
    {
        return $this->principal_minor + $this->interest_minor + $this->fee_minor;
    }
}
