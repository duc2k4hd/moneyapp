<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Recurrence\Services\RecurringEngineService;
use App\Services\DateBoundaryHelper;
use Illuminate\Console\Command;

class GenerateRecurringOccurrencesCommand extends Command
{
    protected $signature = 'moneyapp:generate-recurring-occurrences
                            {--date= : Ngày giới hạn sinh kỳ phát sinh (Y-m-d)}
                            {--user= : ID người dùng cụ thể}';

    protected $description = 'Sinh các kỳ giao dịch định kỳ đến hạn (idempotent, an toàn khi downtime)';

    public function handle(RecurringEngineService $engine): int
    {
        $date = (string) ($this->option('date') ?: DateBoundaryHelper::todayString());
        $userId = $this->option('user') ? (int) $this->option('user') : null;

        $count = $engine->generateDueOccurrences($date, $userId);
        $this->info("Đã sinh {$count} kỳ giao dịch định kỳ đến ngày {$date}.");

        return self::SUCCESS;
    }
}
