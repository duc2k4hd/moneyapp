<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Planning\Services\FinancialPlanService;
use App\Enums\PlanItemType;
use App\Enums\PlanPeriodType;
use App\Exceptions\FinancialInvariantException;
use App\Models\FinancialPlan;
use App\Models\FinancialPlanItem;
use App\Models\User;
use App\Services\DateBoundaryHelper;
use App\Services\MoneyFormatter;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinancialPlanController extends Controller
{
    public function index(Request $request, FinancialPlanService $service): View
    {
        /** @var User $user */
        $user = $request->user();
        $settings = $user->getOrCreateSettings();

        $plans = FinancialPlan::query()
            ->with('items')
            ->where('user_id', $user->id)
            ->orderByDesc('start_date')
            ->get();

        $comparisons = [];
        foreach ($plans as $plan) {
            $comparisons[$plan->id] = $service->compareWithActual($plan);
        }

        $now = DateBoundaryHelper::now();
        $defaultRange = DateBoundaryHelper::monthCycleRange($now->year, $now->month, $settings->month_start_day);

        return view('plans.index', [
            'pageTitle' => PageTitleHelper::forKey('plans'),
            'plans' => $plans,
            'comparisons' => $comparisons,
            'defaultStart' => $defaultRange['start'],
            'defaultEnd' => $defaultRange['end'],
            'itemTypes' => PlanItemType::cases(),
            'privacyMode' => (bool) $settings->privacy_mode,
        ]);
    }

    public function store(Request $request, FinancialPlanService $service): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'period_type' => ['required', Rule::enum(PlanPeriodType::class)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $service->createPlan((int) $request->user()?->id, $validated);

        return back()->with('status', 'Đã tạo kế hoạch tài chính.');
    }

    public function storeItem(Request $request, FinancialPlan $plan): RedirectResponse
    {
        abort_if($plan->user_id !== $request->user()?->id, 403);

        $validated = $request->validate([
            'item_type' => ['required', Rule::enum(PlanItemType::class)],
            'title' => ['required', 'string', 'max:150'],
            'amount_input' => ['required', 'string', 'max:30'],
            'planned_date' => ['required', 'date'],
        ]);

        try {
            $amountMinor = MoneyFormatter::parseInput((string) $validated['amount_input']);
        } catch (FinancialInvariantException $e) {
            return back()->withErrors(['amount_input' => $e->getMessage()]);
        }

        FinancialPlanItem::create([
            'financial_plan_id' => $plan->id,
            'item_type' => $validated['item_type'],
            'title' => (string) $validated['title'],
            'planned_amount_minor' => max(0, $amountMinor),
            'planned_date' => $validated['planned_date'],
            'status' => 'planned',
        ]);

        return back()->with('status', 'Đã thêm khoản dự kiến vào kế hoạch.');
    }
}
