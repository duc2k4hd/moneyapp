<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\BankSync\Services\GoogleSheetBankSyncService;
use App\Models\BankSheetSync;
use App\Services\DateBoundaryHelper;
use Illuminate\Console\Command;
use Throwable;

final class SyncBankSheetsCommand extends Command
{
    protected $signature = 'moneyapp:sync-bank-sheets {--force : Bỏ qua điều kiện giờ hẹn và đồng bộ ngay tất cả cấu hình đang bật}';

    protected $description = 'Đồng bộ giao dịch ngân hàng từ Google Sheet (SePay): 1 lần/ngày theo giờ Admin cài đặt, cuối tháng tự động từ 22:00.';

    public function handle(GoogleSheetBankSyncService $syncService): int
    {
        $force = (bool) $this->option('force');
        $now = DateBoundaryHelper::now();

        $syncs = BankSheetSync::where('is_active', true)->get();
        $processed = 0;

        foreach ($syncs as $sync) {
            if (! $force && ! $syncService->shouldRunAutoSync($sync, $now)) {
                continue;
            }

            try {
                $result = $syncService->sync($sync, isAutoCron: ! $force);
                $this->info("[#{$sync->id} {$sync->bank_name} {$sync->bank_account_number}] +{$result['imported']} giao dịch mới (trùng: {$result['skipped_duplicate']}).");
                $processed++;
            } catch (Throwable $e) {
                $this->error("[#{$sync->id} {$sync->bank_name}] Lỗi đồng bộ: {$e->getMessage()}");
            }
        }

        $this->info("Hoàn tất quét đồng bộ Google Sheet ({$processed} cấu hình đã chạy).");

        return self::SUCCESS;
    }
}
