<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\DailyFinance\Services\DailyFinanceService;
use App\Domain\Notifications\Services\NotificationOutboxService;
use App\Enums\DailyReviewStatus;
use App\Mail\MoneyAppNotificationMail;
use App\Models\AppNotification;
use App\Models\OutboxMessage;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationsAndOutboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_reminder_skips_when_day_is_already_confirmed_or_no_activity(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        UserSetting::create([
            'user_id' => $user->id,
            'daily_reminder_enabled' => true,
            'email_privacy_mode' => true,
        ]);

        app(DailyFinanceService::class)->confirmDay($user->id, '2026-12-02', DailyReviewStatus::NoActivity);

        $outbox = app(NotificationOutboxService::class);
        $msg = $outbox->evaluateDailyExpenseReminder($user->id, '2026-12-02', dispatchAsync: false);

        $this->assertNull($msg);
        $this->assertSame(0, OutboxMessage::where('user_id', $user->id)->count());
    }

    public function test_email_privacy_mode_hides_amounts_in_sent_email(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        UserSetting::create([
            'user_id' => $user->id,
            'daily_reminder_enabled' => true,
            'email_privacy_mode' => true,
        ]);

        $outbox = app(NotificationOutboxService::class);
        $msg = $outbox->enqueue(
            userId: $user->id,
            idempotencyKey: 'bill_due:test:1',
            type: 'bill_due_reminder',
            payload: [
                'title' => 'Nhắc hóa đơn tiền điện',
                'in_app_body' => 'Hóa đơn tiền điện còn 5.000.000 ₫.',
                'private_body' => 'Bạn có một hóa đơn sắp đến hạn. Vui lòng mở ứng dụng.',
                'full_body' => 'Hóa đơn tiền điện còn 5.000.000 ₫.',
            ],
            expiresAt: now()->addHour(),
            dispatchAsync: false,
        );

        $this->assertNotNull($msg);
        $outbox->dispatch($msg);

        Mail::assertSent(MoneyAppNotificationMail::class, function (MoneyAppNotificationMail $mail): bool {
            return $mail->privacyMode === true
                && ! str_contains($mail->bodyText, '5.000.000');
        });
    }

    public function test_outbox_idempotency_prevents_duplicate_emails(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $outbox = app(NotificationOutboxService::class);

        $first = $outbox->evaluateDailyExpenseReminder($user->id, '2026-12-02', dispatchAsync: false);
        $second = $outbox->evaluateDailyExpenseReminder($user->id, '2026-12-02', dispatchAsync: false);

        $this->assertNotNull($first);
        $this->assertNull($second);

        $outbox->dispatch($first);
        $outbox->dispatch($first->refresh());

        Mail::assertSentCount(1);
        $this->assertSame(1, AppNotification::where('user_id', $user->id)->count());
    }

    public function test_expired_outbox_message_is_marked_expired_without_sending_mail(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $outbox = app(NotificationOutboxService::class);

        $msg = $outbox->enqueue(
            userId: $user->id,
            idempotencyKey: 'daily_reminder:old:2026-11-29',
            type: 'daily_expense_reminder',
            payload: [
                'title' => 'Nhắc ngày cũ',
                'in_app_body' => 'Nội dung cũ',
            ],
            expiresAt: now()->subDay(),
            dispatchAsync: false,
        );

        $this->assertNotNull($msg);
        $outbox->dispatch($msg);

        $msg->refresh();
        $this->assertSame('expired', $msg->status);
        Mail::assertNothingSent();
    }

    public function test_notification_center_routes_work(): void
    {
        $user = User::factory()->create();
        $n1 = AppNotification::create([
            'user_id' => $user->id,
            'type' => 'system',
            'title' => 'Thông báo 1',
            'body' => 'Chi tiết 1',
        ]);
        AppNotification::create([
            'user_id' => $user->id,
            'type' => 'system',
            'title' => 'Thông báo 2',
            'body' => 'Chi tiết 2',
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Trung Tâm Thông Báo')
            ->assertSee('Thông báo 1');

        $this->actingAs($user)
            ->post(route('notifications.mark-read', $n1))
            ->assertRedirect();

        $this->assertNotNull($n1->refresh()->read_at);

        $this->actingAs($user)
            ->post(route('notifications.mark-all-read'))
            ->assertRedirect();

        $this->assertSame(0, AppNotification::where('user_id', $user->id)->whereNull('read_at')->count());
    }
}
