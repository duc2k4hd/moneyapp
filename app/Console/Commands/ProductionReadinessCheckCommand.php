<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Ledger\Services\LedgerIntegrityService;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ProductionReadinessCheckCommand extends Command
{
    protected $signature = 'moneyapp:production-check';

    protected $description = 'Kiểm tra danh sách điều kiện sẵn sàng vận hành Production cho Money App.';

    public function handle(LedgerIntegrityService $ledgerIntegrity): int
    {
        $failures = [];

        // 1. APP_KEY
        if (empty(config('app.key'))) {
            $failures[] = 'APP_KEY chưa được thiết lập.';
        }

        // 2. Kết nối Database
        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            $failures[] = 'Không thể kết nối cơ sở dữ liệu: '.$e->getMessage();
        }

        // 3. Vite build & PWA assets
        $requiredFiles = [
            public_path('assets/build/manifest.json') => 'Vite build manifest (chạy npm run build)',
            public_path('manifest.webmanifest') => 'PWA manifest.webmanifest',
            public_path('sw.js') => 'PWA Service Worker sw.js',
        ];

        foreach ($requiredFiles as $path => $label) {
            if (! is_file($path)) {
                $failures[] = "Thiếu tệp bắt buộc: {$label} ({$path}).";
            }
        }

        // 4. Đảm bảo KHÔNG có symlink công khai cho thư mục chứng từ bảo vệ
        $forbiddenPublicProtected = public_path('storage/protected');
        if (file_exists($forbiddenPublicProtected) || is_link($forbiddenPublicProtected)) {
            $failures[] = 'CẢNH BÁO BẢO MẬT: Phát hiện đường dẫn công khai public/storage/protected — phải xóa ngay!';
        }

        // 5. Quyền ghi thư mục storage & cache
        foreach ([storage_path('logs'), storage_path('framework/cache'), base_path('bootstrap/cache')] as $dir) {
            if (! is_dir($dir) || ! is_writable($dir)) {
                $failures[] = "Thư mục không có quyền ghi: {$dir}.";
            }
        }

        // 6. Kiểm tra toàn vẹn Sổ Cái Kép cho tất cả user hiện có
        try {
            foreach (User::all() as $user) {
                $audit = $ledgerIntegrity->verify((int) $user->id);
                if (! $audit['is_balanced'] || $audit['projection_mismatches'] !== []) {
                    $failures[] = "Sổ cái của user #{$user->id} phát hiện mất cân bằng hoặc lệch projection.";
                }
            }
        } catch (Throwable $e) {
            $failures[] = 'Lỗi khi kiểm tra toàn vẹn sổ cái: '.$e->getMessage();
        }

        if ($failures !== []) {
            $this->error('KHÔNG ĐẠT KIỂM TRA PRODUCTION READINESS:');
            foreach ($failures as $item) {
                $this->line(' - '.$item);
            }

            return self::FAILURE;
        }

        $this->info('Tất cả kiểm tra Production Readiness đều ĐẠT 100%.');

        return self::SUCCESS;
    }
}
