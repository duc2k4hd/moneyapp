<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstallmentPayment extends Model
{
    protected $fillable = [
        'installment_schedule_id',
        'transaction_id',
        'amount_minor',
        'paid_date',
    ];

    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'paid_date' => 'immutable_date:Y-m-d',
        ];
    }
}
