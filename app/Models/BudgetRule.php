<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetRule extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['budget_id', 'rule_type', 'target_id'];

    protected function casts(): array
    {
        return ['target_id' => 'integer'];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }
}
