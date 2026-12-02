<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Notifications\Services\NotificationOutboxService;
use App\Models\SchedulerRun;
use App\Models\User;
use App\Services\DateBoundaryHelper;
use Illuminate\Console\Command;

final class SendDailyExpenseRemindersCommand extends Command
{
    protected $signature = 'moneyapp:send-daily-expense-reminders {--date= : Ngày nghiệp vụ YYYY-MM-DD}';

    protected $description = 'Đánh giá và đưa vào hàng đợi thông báo nhắc ghi chép chi tiêu cuối ngày (22:00).';

    public function handle(NotificationOutboxService $outbox): int
    {
        $date = (string) ($this->option('date') ?: DateBoundaryHelper::now()->toDateString());

        $run = SchedulerRun::firstOrCreate(
            ['command_name' => $this->getName(), 'run_date' => $date],
            ['status' => 'started', 'started_at' => now()]
        );

        $queued = 0;
        User::chunkById(50, function ($users) use ($outbox, $date, &$queued): void {
            foreach ($users as $user) {
                if ($outbox->evaluateDailyExpenseReminder((int) $user->id, $date) !== null) {
                    $queued++;
                }
                $queued += $outbox->evaluateBillReminders((int) $user->id, $date);
            }
        });

        $run->update([
            'status' => 'completed',
            'summary' => "Đã xếp hàng {$queued} thông báo cho ngày {$date}.",
            'finished_at' => now(),
        ]);

        $this->info("Hoàn tất: đã xếp hàng {$queued} thông báo cho ngày {$date}.");

        return self::SUCCESS;
    }
}
