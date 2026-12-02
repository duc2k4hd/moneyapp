<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Notifications\Services\NotificationOutboxService;
use App\Models\AppNotification;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationOutboxService $outboxService,
    ) {}

    public function index(Request $request): View
    {
        $userId = (int) $request->user()->id;
        $filter = (string) $request->query('filter', 'all');

        $query = AppNotification::where('user_id', $userId)->orderByDesc('created_at')->orderByDesc('id');
        if ($filter === 'unread') {
            $query->whereNull('read_at');
        }

        $notifications = $query->paginate(25)->withQueryString();
        $unreadCount = AppNotification::where('user_id', $userId)->whereNull('read_at')->count();

        return view('notifications.index', [
            'pageTitle' => PageTitleHelper::format('Trung Tâm Thông Báo'),
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'filter' => $filter,
        ]);
    }

    public function markRead(Request $request, AppNotification $notification): RedirectResponse
    {
        abort_if((int) $notification->user_id !== (int) $request->user()->id, 403);

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return back()->with('status', 'Đã đánh dấu thông báo đã đọc.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        AppNotification::where('user_id', (int) $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('status', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }

    public function sendTestEmail(Request $request): RedirectResponse
    {
        $user = $request->user();
        $key = 'test_email:'.$user->id.':'.now()->timestamp;

        $this->outboxService->enqueue(
            userId: (int) $user->id,
            idempotencyKey: $key,
            type: 'system_test',
            payload: [
                'title' => 'Kiểm tra gửi thông báo Money App',
                'in_app_body' => 'Hệ thống thông báo in-app và email Outbox hoạt động bình thường.',
                'private_body' => 'Đây là email kiểm tra cấu hình thông báo từ Money App.',
                'full_body' => 'Đây là email kiểm tra cấu hình thông báo từ Money App.',
                'action_url' => route('notifications.index'),
            ],
            expiresAt: now()->addHour(),
        );

        return back()->with('status', 'Đã xếp hàng gửi email kiểm tra qua Outbox.');
    }
}
