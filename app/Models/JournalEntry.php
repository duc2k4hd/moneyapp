<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\JournalEntryType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * Bút toán Sổ Cái Kép (Append-Only). Tuyệt đối cấm UPDATE hoặc DELETE sau khi ghi sổ.
 */
class JournalEntry extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'entry_number',
        'transaction_id',
        'entry_type',
        'effective_date',
        'posted_at',
        'description',
        'total_debit_minor',
        'total_credit_minor',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'entry_type' => JournalEntryType::class,
            'effective_date' => 'date',
            'posted_at' => 'datetime',
            'total_debit_minor' => 'integer',
            'total_credit_minor' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Bản ghi journal_entries là bất biến, không được phép sửa trực tiếp. Hãy tạo bút toán đảo.');
        });

        static::deleting(function (): void {
            throw new LogicException('Bản ghi journal_entries là bất biến, không được phép xóa vật lý.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class)->orderBy('line_order');
    }

    public function reversalRecord(): HasOne
    {
        return $this->hasOne(TransactionReversal::class, 'original_entry_id');
    }

    public function isReversed(): bool
    {
        return $this->reversalRecord()->exists();
    }
}
