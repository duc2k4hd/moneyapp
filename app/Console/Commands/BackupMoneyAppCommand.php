<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Backup\Services\EncryptedBackupService;
use App\Models\User;
use Illuminate\Console\Command;

final class BackupMoneyAppCommand extends Command
{
    protected $signature = 'moneyapp:backup {--user= : ID người dùng cụ thể} {--disk=local : Storage disk đích}';

    protected $description = 'Tạo bản sao lưu mã hóa toàn bộ dữ liệu tài chính kèm kiểm tra checksum & Ledger.';

    public function handle(EncryptedBackupService $backupService): int
    {
        $disk = (string) $this->option('disk');
        $userOption = $this->option('user');

        $users = $userOption !== null
            ? User::whereKey((int) $userOption)->get()
            : User::all();

        foreach ($users as $user) {
            $record = $backupService->createEncryptedBackup((int) $user->id, $disk);
            $verify = $backupService->verifyBackup($record);

            if (! $verify['ok']) {
                $this->error("Sao lưu cho user #{$user->id} lỗi xác minh: ".($verify['reason'] ?? 'unknown'));

                return self::FAILURE;
            }

            $this->info("Đã sao lưu & xác minh thành công: {$record->storage_path} (SHA-256: {$record->sha256})");
        }

        return self::SUCCESS;
    }
}
