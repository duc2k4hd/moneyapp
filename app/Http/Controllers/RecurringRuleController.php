<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Recurrence\Services\RecurringEngineService;
use App\Enums\FinancialAccountStatus;
use App\Enums\RecurrenceFrequency;
use App\Enums\RecurrenceStatus;
use App\Enums\TransactionType;
use App\Exceptions\FinancialInvariantException;
use App\Models\Category;
use App\Models\FinancialAccount;
use App\Models\RecurringOccurrence;
use App\Models\RecurringRule;
use App\Models\User;
use App\Services\DateBoundaryHelper;
use App\Services\MoneyFormatter;
use App\Services\PageTitleHelper;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RecurringRuleController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $settings = $user->getOrCreateSettings();

        $rules = RecurringRule::query()
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        $pendingOccurrences = RecurringOccurrence::query()
            ->with('rule')
            ->whereHas('rule', fn ($q) => $q->where('user_id', $user->id))
            ->where('status', 'pending')
            ->orderBy('scheduled_date')
            ->get();

        return view('recurring.index', [
            'pageTitle' => PageTitleHelper::format('Giao Dịch Định Kỳ'),
            'rules' => $rules,
            'pendingOccurrences' => $pendingOccurrences,
            'accounts' => FinancialAccount::where('user_id', $user->id)->where('status', FinancialAccountStatus::Active)->orderBy('sort_order')->get(),
            'categories' => Category::where('user_id', $user->id)->where('is_archived', false)->orderBy('name')->get(),
            'frequencies' => RecurrenceFrequency::cases(),
            'defaultDate' => DateBoundaryHelper::todayString(),
            'privacyMode' => (bool) $settings->privacy_mode,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'transaction_type' => ['required', Rule::in([TransactionType::Income->value, TransactionType::Expense->value])],
            'amount_input' => ['required', 'string', 'max:30'],
            'frequency' => ['required', Rule::enum(RecurrenceFrequency::class)],
            'account_id' => ['required', 'integer', 'exists:financial_accounts,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'start_date' => ['required', 'date'],
            'is_end_of_month' => ['boolean'],
        ]);

        try {
            $amountMinor = MoneyFormatter::parseInput((string) $validated['amount_input']);
            if ($amountMinor <= 0) {
                throw new FinancialInvariantException('Số tiền định kỳ phải lớn hơn 0.');
            }
        } catch (FinancialInvariantException $e) {
            return back()->withInput()->withErrors(['amount_input' => $e->getMessage()]);
        }

        $isIncome = $validated['transaction_type'] === TransactionType::Income->value;
        $startCarbon = CarbonImmutable::parse((string) $validated['start_date']);

        RecurringRule::create([
            'user_id' => (int) $request->user()?->id,
            'title' => (string) $validated['title'],
            'transaction_type' => $validated['transaction_type'],
            'amount_minor' => $amountMinor,
            'source_account_id' => $isIncome ? null : (int) $validated['account_id'],
            'destination_account_id' => $isIncome ? (int) $validated['account_id'] : null,
            'category_id' => $validated['category_id'] ?? null,
            'frequency' => $validated['frequency'],
            'interval_value' => 1,
            'day_of_month' => $startCarbon->day,
            'is_end_of_month' => $request->boolean('is_end_of_month'),
            'start_date' => $validated['start_date'],
            'next_run_date' => $validated['start_date'],
            'auto_post' => false,
            'status' => RecurrenceStatus::Active,
        ]);

        return back()->with('status', 'Đã tạo quy tắc giao dịch định kỳ.');
    }

    public function confirmOccurrence(Request $request, RecurringOccurrence $occurrence, RecurringEngineService $engine): RedirectResponse
    {
        try {
            $engine->confirmOccurrence($occurrence, (int) $request->user()?->id);
        } catch (FinancialInvariantException $e) {
            return back()->withErrors(['occurrence' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã xác nhận ghi sổ kỳ định kỳ.');
    }

    public function skipOccurrence(Request $request, RecurringOccurrence $occurrence, RecurringEngineService $engine): RedirectResponse
    {
        try {
            $engine->skipOccurrence($occurrence, (int) $request->user()?->id);
        } catch (FinancialInvariantException $e) {
            return back()->withErrors(['occurrence' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã bỏ qua kỳ định kỳ này.');
    }
}
