<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankSheetSyncLog extends Model
{
    protected $fillable = [
        'bank_sheet_sync_id',
        'transaction_id',
        'reference_code',
        'fingerprint',
        'transaction_at',
        'direction',
        'amount_minor',
        'accumulated_minor',
        'content',
    ];

    protected function casts(): array
    {
        return [
            'transaction_at' => 'datetime',
            'amount_minor' => 'integer',
            'accumulated_minor' => 'integer',
        ];
    }

    public function sync(): BelongsTo
    {
        return $this->belongsTo(BankSheetSync::class, 'bank_sheet_sync_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
