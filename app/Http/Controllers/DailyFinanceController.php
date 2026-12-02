<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\DailyFinance\Services\DailyFinanceService;
use App\Enums\DailyReviewStatus;
use App\Exceptions\FinancialInvariantException;
use App\Models\User;
use App\Services\DateBoundaryHelper;
use App\Services\PageTitleHelper;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DailyFinanceController extends Controller
{
    public function show(Request $request, DailyFinanceService $service, ?string $date = null): View
    {
        $tz = DateBoundaryHelper::businessTimezone();
        $targetDate = $date !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            ? CarbonImmutable::createFromFormat('Y-m-d', $date, $tz)
            : DateBoundaryHelper::now();

        /** @var User $user */
        $user = $request->user();
        $settings = $user->getOrCreateSettings();

        $summary = $service->getSummaryForDate($user->id, $targetDate->toDateString());

        return view('daily.show', [
            'pageTitle' => PageTitleHelper::forKey('daily'),
            'summary' => $summary,
            'currentDate' => $targetDate,
            'prevDate' => $targetDate->subDay()->toDateString(),
            'nextDate' => $targetDate->addDay()->toDateString(),
            'privacyMode' => (bool) $settings->privacy_mode,
        ]);
    }

    public function confirm(Request $request, DailyFinanceService $service, string $date): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([DailyReviewStatus::Confirmed->value, DailyReviewStatus::NoActivity->value])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $service->confirmDay(
                userId: (int) $request->user()?->id,
                date: $date,
                targetStatus: DailyReviewStatus::from((string) $validated['status']),
                notes: $validated['notes'] ?? null,
            );
        } catch (FinancialInvariantException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã lưu xác nhận tài chính cho ngày '.DateBoundaryHelper::formatDate($date).'.');
    }

    public function reopen(Request $request, DailyFinanceService $service, string $date): RedirectResponse
    {
        $service->reopenDay((int) $request->user()?->id, $date);

        return back()->with('status', 'Đã mở lại ngày để tiếp tục bổ sung dữ liệu.');
    }
}
