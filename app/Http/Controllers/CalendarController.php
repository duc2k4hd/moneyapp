<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\DailyFinanceReview;
use App\Models\Transaction;
use App\Models\User;
use App\Services\DateBoundaryHelper;
use App\Services\PageTitleHelper;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $tz = DateBoundaryHelper::businessTimezone();
        $now = DateBoundaryHelper::now();

        $year = max(2000, min(2100, $request->integer('year', $now->year)));
        $month = max(1, min(12, $request->integer('month', $now->month)));

        $startOfMonth = CarbonImmutable::create($year, $month, 1, 0, 0, 0, $tz);
        $endOfMonth = $startOfMonth->endOfMonth();

        /** @var User $user */
        $user = $request->user();
        $settings = $user->getOrCreateSettings();

        $transactions = Transaction::query()
            ->where('user_id', $user->id)
            ->whereBetween('effective_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->whereIn('status', [TransactionStatus::Posted->value, TransactionStatus::Pending->value])
            ->orderBy('effective_date')
            ->get()
            ->groupBy(fn (Transaction $t): string => $t->effective_date->toDateString());

        $reviews = DailyFinanceReview::query()
            ->where('user_id', $user->id)
            ->whereBetween('review_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->get()
            ->keyBy(fn (DailyFinanceReview $r): string => $r->review_date->toDateString());

        $days = [];
        $cursor = $startOfMonth;
        while ($cursor->lte($endOfMonth)) {
            $dateStr = $cursor->toDateString();
            $dayTxs = $transactions->get($dateStr, collect());
            $income = (int) $dayTxs->where('status', TransactionStatus::Posted)->where('type', TransactionType::Income)->sum('amount_minor');
            $expense = (int) $dayTxs->where('status', TransactionStatus::Posted)->whereIn('type', [TransactionType::Expense, TransactionType::CreditPurchase])->sum('amount_minor');

            $days[] = [
                'date' => $cursor,
                'date_str' => $dateStr,
                'income_minor' => $income,
                'expense_minor' => $expense,
                'tx_count' => $dayTxs->count(),
                'review' => $reviews->get($dateStr),
            ];
            $cursor = $cursor->addDay();
        }

        $prevMonth = $startOfMonth->subMonth();
        $nextMonth = $startOfMonth->addMonth();

        return view('calendar.index', [
            'pageTitle' => PageTitleHelper::forKey('calendar'),
            'startOfMonth' => $startOfMonth,
            'days' => $days,
            'prevYear' => $prevMonth->year,
            'prevMonth' => $prevMonth->month,
            'nextYear' => $nextMonth->year,
            'nextMonth' => $nextMonth->month,
            'privacyMode' => (bool) $settings->privacy_mode,
        ]);
    }
}
