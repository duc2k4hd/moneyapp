<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InterestMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Installment extends Model
{
    protected $fillable = [
        'user_id',
        'debt_id',
        'credit_card_id',
        'name',
        'total_price_minor',
        'down_payment_minor',
        'financed_amount_minor',
        'term_months',
        'interest_rate_bps',
        'interest_method',
        'conversion_fee_minor',
        'start_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total_price_minor' => 'integer',
            'down_payment_minor' => 'integer',
            'financed_amount_minor' => 'integer',
            'term_months' => 'integer',
            'interest_rate_bps' => 'integer',
            'interest_method' => InterestMethod::class,
            'conversion_fee_minor' => 'integer',
            'start_date' => 'immutable_date:Y-m-d',
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(InstallmentSchedule::class)->orderBy('period_no');
    }
}
