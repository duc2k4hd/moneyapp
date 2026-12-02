<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\JournalDirection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Dòng bút toán Sổ Cái Kép (Append-Only).
 */
class JournalLine extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'journal_entry_id',
        'ledger_account_id',
        'financial_account_id',
        'category_id',
        'direction',
        'amount_minor',
        'currency_code',
        'exchange_rate',
        'base_amount_minor',
        'memo',
        'line_order',
    ];

    protected function casts(): array
    {
        return [
            'direction' => JournalDirection::class,
            'amount_minor' => 'integer',
            'base_amount_minor' => 'integer',
            'line_order' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Bản ghi journal_lines là bất biến, không được phép sửa trực tiếp.');
        });

        static::deleting(function (): void {
            throw new LogicException('Bản ghi journal_lines là bất biến, không được phép xóa vật lý.');
        });
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class);
    }
}
