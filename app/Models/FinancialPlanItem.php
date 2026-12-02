<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PlanItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialPlanItem extends Model
{
    protected $fillable = [
        'financial_plan_id',
        'item_type',
        'title',
        'category_id',
        'financial_account_id',
        'planned_amount_minor',
        'planned_date',
        'status',
        'linked_transaction_id',
        'carried_from_item_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'item_type' => PlanItemType::class,
            'planned_amount_minor' => 'integer',
            'planned_date' => 'immutable_date:Y-m-d',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(FinancialPlan::class, 'financial_plan_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function linkedTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'linked_transaction_id');
    }
}
