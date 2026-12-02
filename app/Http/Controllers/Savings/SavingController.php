<?php

declare(strict_types=1);

namespace App\Http\Controllers\Savings;

use App\Domain\Savings\Services\SavingsService;
use App\Enums\FinancialAccountStatus;
use App\Enums\SavingFundType;
use App\Exceptions\FinancialInvariantException;
use App\Http\Controllers\Controller;
use App\Models\FinancialAccount;
use App\Models\SavingsGoal;
use App\Services\DateBoundaryHelper;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;

final class SavingController extends Controller
{
    public function __construct(
        private readonly SavingsService $savingsService,
    ) {}

    public function index(Request $request): View
    {
        $userId = (int) $request->user()->id;

        $goals = SavingsGoal::with(['financialAccount.balanceProjection'])
            ->where('user_id', $userId)
            ->orderBy('status')
            ->orderByDesc('id')
            ->get();

        $accounts = FinancialAccount::with('balanceProjection')
            ->where('user_id', $userId)
            ->where('status', FinancialAccountStatus::Active)
            ->orderBy('sort_order')
            ->get();

        $virtualAllocationTotals = [];
        foreach ($accounts as $account) {
            $virtualAllocationTotals[$account->id] = $this->savingsService->availableUnallocatedBalance($userId, $account->id);
        }

        return view('savings.index', [
            'pageTitle' => PageTitleHelper::format('Tiết Kiệm & Mục Tiêu'),
            'goals' => $goals,
            'accounts' => $accounts,
            'availableUnallocated' => $virtualAllocationTotals,
            'today' => DateBoundaryHelper::now()->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'fund_type' => ['required', new Enum(SavingFundType::class)],
            'financial_account_id' => ['required', 'integer'],
            'target_amount' => ['required', 'integer', 'min:1'],
            'planned_monthly_amount' => ['nullable', 'integer', 'min:0'],
            'interest_rate_bps' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'target_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->savingsService->createGoal((int) $request->user()->id, $validated);
        } catch (FinancialInvariantException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('savings.index')->with('status', 'Đã tạo mục tiêu tiết kiệm thành công.');
    }

    public function deposit(Request $request, SavingsGoal $goal): RedirectResponse
    {
        abort_if((int) $goal->user_id !== (int) $request->user()->id, 403);

        $validated = $request->validate([
            'source_account_id' => ['required', 'integer'],
            'amount' => ['required', 'integer', 'min:1'],
            'occurred_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->savingsService->depositLinked(
                (int) $request->user()->id,
                $goal,
                (int) $validated['source_account_id'],
                (int) $validated['amount'],
                (string) $validated['occurred_date'],
                $validated['note'] ?? null,
            );
        } catch (FinancialInvariantException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('savings.index')->with('status', 'Đã nạp tiền vào quỹ tiết kiệm.');
    }

    public function recordInterest(Request $request, SavingsGoal $goal): RedirectResponse
    {
        abort_if((int) $goal->user_id !== (int) $request->user()->id, 403);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'occurred_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->savingsService->recordInterest(
                (int) $request->user()->id,
                $goal,
                (int) $validated['amount'],
                (string) $validated['occurred_date'],
                $validated['note'] ?? null,
            );
        } catch (FinancialInvariantException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('savings.index')->with('status', 'Đã ghi nhận tiền lãi tiết kiệm.');
    }

    public function allocateVirtual(Request $request, SavingsGoal $goal): RedirectResponse
    {
        abort_if((int) $goal->user_id !== (int) $request->user()->id, 403);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'occurred_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->savingsService->allocateVirtual(
                (int) $request->user()->id,
                $goal,
                (int) $validated['amount'],
                (string) $validated['occurred_date'],
                $validated['note'] ?? null,
            );
        } catch (FinancialInvariantException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('savings.index')->with('status', 'Đã trích phân bổ vào quỹ ảo.');
    }

    public function releaseVirtual(Request $request, SavingsGoal $goal): RedirectResponse
    {
        abort_if((int) $goal->user_id !== (int) $request->user()->id, 403);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'occurred_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->savingsService->releaseVirtual(
                (int) $request->user()->id,
                $goal,
                (int) $validated['amount'],
                (string) $validated['occurred_date'],
                $validated['note'] ?? null,
            );
        } catch (FinancialInvariantException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('savings.index')->with('status', 'Đã giải phóng tiền từ quỹ ảo về ví nguồn.');
    }
}
