<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankSheetSync extends Model
{
    protected $fillable = [
        'user_id',
        'financial_account_id',
        'created_by_admin_id',
        'bank_name',
        'bank_account_number',
        'normalized_account_number',
        'spreadsheet_id',
        'sheet_gid',
        'daily_sync_time',
        'month_end_sync_enabled',
        'is_active',
        'last_synced_at',
        'last_synced_tx_at',
        'last_auto_sync_date',
        'last_sync_status',
        'last_sync_message',
    ];

    protected function casts(): array
    {
        return [
            'month_end_sync_enabled' => 'boolean',
            'is_active' => 'boolean',
            'last_synced_at' => 'datetime',
            'last_synced_tx_at' => 'datetime',
            'last_auto_sync_date' => 'immutable_date:Y-m-d',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(BankSheetSyncLog::class)->orderByDesc('transaction_at');
    }

    public function csvExportUrl(): string
    {
        $url = 'https://docs.google.com/spreadsheets/d/'.$this->spreadsheet_id.'/export?format=csv';
        if ($this->sheet_gid !== '' && $this->sheet_gid !== '0') {
            $url .= '&gid='.$this->sheet_gid;
        }

        return $url;
    }
}
