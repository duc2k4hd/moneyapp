<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LedgerAccountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LedgerAccount extends Model
{
    protected $fillable = [
        'user_id',
        'code',
        'name',
        'type',
        'is_system',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => LedgerAccountType::class,
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function financialAccount(): HasOne
    {
        return $this->hasOne(FinancialAccount::class);
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }
}
