<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\Notifications\Services\NotificationOutboxService;
use App\Models\OutboxMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class DispatchOutboxMessageJob implements ShouldQueue
{
    use Queueable;

    /** @var array<int, int> */
    public array $backoff = [60, 300, 900];

    public int $tries = 3;

    public function __construct(
        public readonly int $outboxMessageId,
    ) {}

    public function handle(NotificationOutboxService $outboxService): void
    {
        $message = OutboxMessage::find($this->outboxMessageId);
        if ($message === null) {
            return;
        }

        $outboxService->dispatch($message);
    }
}
