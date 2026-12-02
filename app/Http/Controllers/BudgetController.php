<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Categories\Services\DefaultCategoriesService;
use App\Domain\Planning\Services\BudgetEvaluationService;
use App\Enums\BudgetRolloverMode;
use App\Enums\CategoryType;
use App\Enums\PlanPeriodType;
use App\Exceptions\FinancialInvariantException;
use App\Models\Budget;
use App\Models\BudgetRule;
use App\Models\Category;
use App\Models\User;
use App\Services\DateBoundaryHelper;
use App\Services\MoneyFormatter;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function index(Request $request, BudgetEvaluationService $evaluator, DefaultCategoriesService $seeder): View
    {
        /** @var User $user */
        $user = $request->user();
        $seeder->ensureSeededForUser($user->id);
        $settings = $user->getOrCreateSettings();

        $budgets = Budget::query()
            ->with(['rules', 'parent'])
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $evaluated = $budgets->map(function (Budget $b) use ($evaluator, $settings): array {
            $period = $evaluator->getOrCreateCurrentPeriod($b, $settings->month_start_day);

            return [
                'budget' => $b,
                'period' => $period,
                'eval' => $evaluator->evaluatePeriod($b, $period),
            ];
        });

        return view('budgets.index', [
            'pageTitle' => PageTitleHelper::forKey('budgets'),
            'items' => $evaluated,
            'categories' => Category::where('user_id', $user->id)->where('type', CategoryType::Expense)->where('is_archived', false)->orderBy('name')->get(),
            'periodTypes' => PlanPeriodType::cases(),
            'rolloverModes' => BudgetRolloverMode::cases(),
            'privacyMode' => (bool) $settings->privacy_mode,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'period_type' => ['required', Rule::enum(PlanPeriodType::class)],
            'limit_input' => ['required', 'string', 'max:30'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'rollover_mode' => ['required', Rule::enum(BudgetRolloverMode::class)],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ]);

        try {
            $limitMinor = MoneyFormatter::parseInput((string) $validated['limit_input']);
            if ($limitMinor < 0) {
                throw new FinancialInvariantException('Hạn mức ngân sách không được âm.');
            }
        } catch (FinancialInvariantException $e) {
            return back()->withInput()->withErrors(['limit_input' => $e->getMessage()]);
        }

        DB::transaction(function () use ($request, $validated, $limitMinor): void {
            $budget = Budget::create([
                'user_id' => (int) $request->user()?->id,
                'name' => (string) $validated['name'],
                'period_type' => $validated['period_type'],
                'limit_amount_minor' => $limitMinor,
                'rollover_mode' => $validated['rollover_mode'],
                'alert_thresholds' => config('moneyapp.defaults.budget_alert_thresholds', [50, 80, 100]),
                'is_active' => true,
                'start_date' => $validated['start_date'] ?? DateBoundaryHelper::todayString(),
                'end_date' => $validated['end_date'] ?? null,
            ]);

            if (! empty($validated['category_id'])) {
                BudgetRule::create([
                    'budget_id' => $budget->id,
                    'rule_type' => 'category',
                    'target_id' => (int) $validated['category_id'],
                ]);
            }
        });

        return back()->with('status', 'Đã tạo ngân sách mới.');
    }
}
