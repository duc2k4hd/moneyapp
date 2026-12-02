<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BudgetRollover extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['from_period_id', 'to_period_id', 'amount_minor'];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer'];
    }
}
