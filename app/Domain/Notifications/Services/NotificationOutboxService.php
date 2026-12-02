<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Services;

use App\Enums\BillStatus;
use App\Enums\DailyReviewStatus;
use App\Jobs\DispatchOutboxMessageJob;
use App\Mail\MoneyAppNotificationMail;
use App\Models\AppNotification;
use App\Models\Bill;
use App\Models\DailyFinanceReview;
use App\Models\NotificationDelivery;
use App\Models\OutboxMessage;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserSetting;
use App\Services\DateBoundaryHelper;
use App\Services\MoneyFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class NotificationOutboxService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function enqueue(
        int $userId,
        string $idempotencyKey,
        string $type,
        array $payload,
        ?\DateTimeInterface $expiresAt = null,
        bool $dispatchAsync = true
    ): ?OutboxMessage {
        if (OutboxMessage::where('idempotency_key', $idempotencyKey)->exists()) {
            return null;
        }

        $message = DB::transaction(function () use ($userId, $idempotencyKey, $type, $payload, $expiresAt): OutboxMessage {
            return OutboxMessage::create([
                'user_id' => $userId,
                'idempotency_key' => $idempotencyKey,
                'type' => $type,
                'payload' => $payload,
                'status' => 'pending',
                'attempts' => 0,
                'expires_at' => $expiresAt,
            ]);
        });

        if ($dispatchAsync) {
            DispatchOutboxMessageJob::dispatch($message->id);
        }

        return $message;
    }

    public function dispatch(OutboxMessage $message): void
    {
        $locked = DB::transaction(function () use ($message): ?OutboxMessage {
            $row = OutboxMessage::lockForUpdate()->find($message->id);
            if ($row === null || in_array($row->status, ['sent', 'expired'], true)) {
                return null;
            }

            if ($row->expires_at !== null && $row->expires_at->isPast()) {
                $row->update([
                    'status' => 'expired',
                    'processed_at' => now(),
                ]);

                return null;
            }

            $row->update([
                'status' => 'processing',
                'attempts' => $row->attempts + 1,
            ]);

            return $row;
        });

        if ($locked === null) {
            return;
        }

        $user = User::find($locked->user_id);
        if ($user === null) {
            $locked->update(['status' => 'failed', 'last_error' => 'Không tìm thấy người dùng.']);

            return;
        }

        $setting = UserSetting::where('user_id', $user->id)->first();
        $privacyMode = (bool) ($setting?->email_privacy_mode ?? true);

        $payload = $locked->payload;
        $title = (string) ($payload['title'] ?? 'Thông báo từ Money App');
        $inAppBody = (string) ($payload['in_app_body'] ?? $payload['body'] ?? '');
        $emailBody = $privacyMode
            ? (string) ($payload['private_body'] ?? $inAppBody)
            : (string) ($payload['full_body'] ?? $inAppBody);
        $actionUrl = isset($payload['action_url']) ? (string) $payload['action_url'] : route('dashboard');

        // 1. Ghi in-app notification nếu chưa tồn tại delivery in_app
        $hasInApp = NotificationDelivery::where('outbox_message_id', $locked->id)
            ->where('channel', 'in_app')
            ->where('status', 'sent')
            ->exists();

        if (! $hasInApp) {
            AppNotification::create([
                'user_id' => $user->id,
                'type' => $locked->type,
                'title' => $title,
                'body' => $inAppBody,
                'action_url' => $actionUrl,
                'data_json' => $payload,
            ]);

            NotificationDelivery::create([
                'outbox_message_id' => $locked->id,
                'channel' => 'in_app',
                'status' => 'sent',
                'sent_at' => now(),
            ]);
        }

        // 2. Gửi email idempotent nếu chưa sent
        $hasEmail = NotificationDelivery::where('outbox_message_id', $locked->id)
            ->where('channel', 'email')
            ->where('status', 'sent')
            ->exists();

        if (! $hasEmail && $user->email) {
            try {
                Mail::to($user->email)->send(new MoneyAppNotificationMail(
                    subjectText: $title,
                    bodyText: $emailBody,
                    actionUrl: $actionUrl,
                    privacyMode: $privacyMode,
                ));

                NotificationDelivery::create([
                    'outbox_message_id' => $locked->id,
                    'channel' => 'email',
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);
            } catch (Throwable $e) {
                NotificationDelivery::create([
                    'outbox_message_id' => $locked->id,
                    'channel' => 'email',
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);

                $locked->update([
                    'status' => 'failed',
                    'last_error' => $e->getMessage(),
                ]);

                throw $e;
            }
        }

        $locked->update([
            'status' => 'sent',
            'processed_at' => now(),
            'last_error' => null,
        ]);
    }

    public function evaluateDailyExpenseReminder(int $userId, string $date, bool $dispatchAsync = true): ?OutboxMessage
    {
        $setting = UserSetting::where('user_id', $userId)->first();
        if ($setting !== null && ! $setting->daily_reminder_enabled) {
            return null;
        }

        $review = DailyFinanceReview::where('user_id', $userId)
            ->whereDate('review_date', $date)
            ->first();

        if ($review !== null && in_array($review->status, [DailyReviewStatus::Confirmed, DailyReviewStatus::NoActivity], true)) {
            return null;
        }

        $hasTx = Transaction::where('user_id', $userId)
            ->whereDate('effective_date', $date)
            ->exists();

        if ($hasTx && ($review === null || $review->status !== DailyReviewStatus::NeedsReview)) {
            return null;
        }

        $tz = (string) config('moneyapp.timezone', 'Asia/Ho_Chi_Minh');
        $expiresAt = CarbonImmutable::parse($date.' 23:59:59', $tz);
        $formattedDate = CarbonImmutable::parse($date)->format('d/m/Y');

        return $this->enqueue(
            userId: $userId,
            idempotencyKey: "daily_reminder:{$userId}:{$date}",
            type: 'daily_expense_reminder',
            payload: [
                'date' => $date,
                'title' => 'Nhắc ghi chép chi tiêu ngày '.$formattedDate,
                'in_app_body' => 'Bạn chưa xác nhận chi tiêu ngày '.$formattedDate.'. Hãy nhập giao dịch hoặc xác nhận ngày không phát sinh.',
                'private_body' => 'Bạn chưa hoàn tất kiểm tra chi tiêu ngày '.$formattedDate.'. Vui lòng mở ứng dụng để ghi nhận hoặc xác nhận.',
                'full_body' => 'Bạn chưa xác nhận chi tiêu ngày '.$formattedDate.'. Vui lòng mở ứng dụng để nhập giao dịch hoặc đánh dấu ngày không phát sinh.',
                'action_url' => route('daily.show', ['date' => $date]),
            ],
            expiresAt: $expiresAt,
            dispatchAsync: $dispatchAsync,
        );
    }

    public function evaluateBillReminders(int $userId, string $date, bool $dispatchAsync = true): int
    {
        $today = CarbonImmutable::parse($date);
        $bills = Bill::where('user_id', $userId)
            ->whereIn('status', [BillStatus::Unpaid->value, BillStatus::Partial->value])
            ->get();

        $queued = 0;
        foreach ($bills as $bill) {
            $daysLeft = (int) $today->diffInDays($bill->due_date, false);
            if (! in_array($daysLeft, [7, 3, 1, 0], true) && $daysLeft >= 0) {
                continue;
            }

            $remaining = max(0, (int) ($bill->actual_amount_minor ?? $bill->expected_amount_minor) - (int) $bill->paid_amount_minor);
            if ($remaining <= 0) {
                continue;
            }

            $label = $daysLeft < 0
                ? 'quá hạn '.abs($daysLeft).' ngày'
                : ($daysLeft === 0 ? 'đến hạn hôm nay' : "sắp đến hạn trong {$daysLeft} ngày");

            $msg = $this->enqueue(
                userId: $userId,
                idempotencyKey: "bill_due:{$bill->id}:{$date}",
                type: 'bill_due_reminder',
                payload: [
                    'bill_id' => $bill->id,
                    'title' => "Hóa đơn {$bill->name} {$label}",
                    'in_app_body' => "Hóa đơn {$bill->name} còn ".MoneyFormatter::format($remaining)." ({$label}).",
                    'private_body' => "Bạn có một hóa đơn ({$bill->name}) {$label}. Vui lòng mở ứng dụng để kiểm tra.",
                    'full_body' => "Hóa đơn {$bill->name} còn ".MoneyFormatter::format($remaining)." ({$label}).",
                    'action_url' => route('bills.index'),
                ],
                expiresAt: $today->endOfDay(),
                dispatchAsync: $dispatchAsync,
            );

            if ($msg !== null) {
                $queued++;
            }
        }

        return $queued;
    }

    public function reconcileExpiredOutbox(): int
    {
        return OutboxMessage::where('status', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', DateBoundaryHelper::now())
            ->update([
                'status' => 'expired',
                'processed_at' => now(),
            ]);
    }
}
