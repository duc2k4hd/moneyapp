<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Notifications\Services\NotificationOutboxService;
use Illuminate\Console\Command;

final class ReconcileNotificationsCommand extends Command
{
    protected $signature = 'moneyapp:reconcile-notifications';

    protected $description = 'Đánh dấu hết hạn các outbox messages quá hạn để tránh gửi email lỗi thời sau downtime.';

    public function handle(NotificationOutboxService $outbox): int
    {
        $expired = $outbox->reconcileExpiredOutbox();
        $this->info("Đã đánh dấu hết hạn {$expired} outbox messages.");

        return self::SUCCESS;
    }
}
