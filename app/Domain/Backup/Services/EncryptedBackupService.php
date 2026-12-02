<?php

declare(strict_types=1);

namespace App\Domain\Backup\Services;

use App\Domain\Ledger\Services\LedgerIntegrityService;
use App\Models\BackupRecord;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class EncryptedBackupService
{
    /** @var array<int, string> */
    private const array USER_SCOPED_TABLES = [
        'financial_accounts',
        'ledger_accounts',
        'categories',
        'transactions',
        'journal_entries',
        'budgets',
        'bills',
        'recurring_rules',
        'debts',
        'credit_cards',
        'installments',
        'savings_goals',
        'assets',
        'investment_holdings',
        'balance_snapshots',
    ];

    public function __construct(
        private readonly LedgerIntegrityService $ledgerIntegrity,
    ) {}

    public function createEncryptedBackup(int $userId, string $disk = 'local'): BackupRecord
    {
        $integrity = $this->ledgerIntegrity->verify($userId);
        $isBalanced = $integrity['is_balanced'] && $integrity['projection_mismatches'] === [];

        $data = [];
        foreach (self::USER_SCOPED_TABLES as $table) {
            $data[$table] = DB::table($table)->where('user_id', $userId)->get()->all();
        }

        $entryIds = DB::table('journal_entries')->where('user_id', $userId)->pluck('id')->all();
        $data['journal_lines'] = $entryIds === []
            ? []
            : DB::table('journal_lines')->whereIn('journal_entry_id', $entryIds)->get()->all();

        $envelope = [
            'schema_version' => 1,
            'app' => config('moneyapp.brand_name', 'Money App'),
            'user_id' => $userId,
            'created_at' => now()->toIso8601String(),
            'ledger_balanced' => $isBalanced,
            'counts' => array_map('count', $data),
            'data' => $data,
        ];

        $json = json_encode($envelope, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $ciphertext = Crypt::encryptString($json);
        $sha256 = hash('sha256', $ciphertext);

        $filename = 'moneyapp-backup-u'.$userId.'-'.now()->format('Ymd-His').'.enc';
        $path = 'backups/'.now()->format('Y/m').'/'.$filename;

        Storage::disk($disk)->put($path, $ciphertext);

        return BackupRecord::create([
            'user_id' => $userId,
            'filename' => $filename,
            'disk' => $disk,
            'storage_path' => $path,
            'size_bytes' => strlen($ciphertext),
            'sha256' => $sha256,
            'status' => 'completed',
            'ledger_balanced' => $isBalanced,
            'notes' => $isBalanced ? 'Sổ cái cân bằng 100%.' : 'Cảnh báo: phát hiện sai lệch sổ cái tại thời điểm sao lưu.',
        ]);
    }

    /**
     * @return array{ok: bool, checksum_valid: bool, reason?: string, counts?: array<string, int>}
     */
    public function verifyBackup(BackupRecord $record): array
    {
        if (! Storage::disk($record->disk)->exists($record->storage_path)) {
            return ['ok' => false, 'checksum_valid' => false, 'reason' => 'Không tìm thấy tệp sao lưu.'];
        }

        $ciphertext = (string) Storage::disk($record->disk)->get($record->storage_path);
        $actualHash = hash('sha256', $ciphertext);

        if (! hash_equals($record->sha256, $actualHash)) {
            return ['ok' => false, 'checksum_valid' => false, 'reason' => 'Checksum SHA-256 không khớp (tệp có thể đã bị hỏng hoặc chỉnh sửa).'];
        }

        try {
            $json = Crypt::decryptString($ciphertext);
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            return ['ok' => false, 'checksum_valid' => true, 'reason' => 'Không thể giải mã bản sao lưu: '.$e->getMessage()];
        }

        if (! is_array($decoded) || ($decoded['schema_version'] ?? null) !== 1) {
            return ['ok' => false, 'checksum_valid' => true, 'reason' => 'Cấu trúc bản sao lưu không hợp lệ.'];
        }

        $record->update([
            'status' => 'verified',
            'verified_at' => now(),
        ]);

        return [
            'ok' => true,
            'checksum_valid' => true,
            'counts' => is_array($decoded['counts'] ?? null) ? $decoded['counts'] : [],
        ];
    }
}
