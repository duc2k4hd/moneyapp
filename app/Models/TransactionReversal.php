<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionReversal extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'original_transaction_id',
        'original_entry_id',
        'reversal_entry_id',
        'reversal_type',
        'reason',
        'reversed_by',
        'reversed_at',
    ];

    protected function casts(): array
    {
        return [
            'reversed_at' => 'datetime',
        ];
    }

    public function originalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'original_entry_id');
    }

    public function reversalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'reversal_entry_id');
    }
}
