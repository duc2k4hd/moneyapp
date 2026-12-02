<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Debts\Services\DebtService;
use App\Enums\DebtDirection;
use App\Enums\FinancialAccountStatus;
use App\Exceptions\FinancialInvariantException;
use App\Models\Debt;
use App\Models\FinancialAccount;
use App\Models\User;
use App\Services\DateBoundaryHelper;
use App\Services\MoneyFormatter;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DebtController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $settings = $user->getOrCreateSettings();

        $debts = Debt::query()
            ->with(['financialAccount.balanceProjection', 'payments'])
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        $accounts = FinancialAccount::where('user_id', $user->id)
            ->where('status', FinancialAccountStatus::Active)
            ->whereIn('account_type', ['cash', 'bank', 'ewallet'])
            ->orderBy('sort_order')
            ->get();

        return view('debts.index', [
            'pageTitle' => PageTitleHelper::forKey('debts'),
            'debts' => $debts,
            'accounts' => $accounts,
            'defaultDate' => DateBoundaryHelper::todayString(),
            'privacyMode' => (bool) $settings->privacy_mode,
        ]);
    }

    public function store(Request $request, DebtService $debtService): RedirectResponse
    {
        $validated = $request->validate([
            'direction' => ['required', Rule::enum(DebtDirection::class)],
            'name' => ['required', 'string', 'max:150'],
            'counterparty_name' => ['required', 'string', 'max:120'],
            'principal_input' => ['required', 'string', 'max:30'],
            'settlement_account_id' => ['nullable', 'integer', 'exists:financial_accounts,id'],
            'origin_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
        ]);

        try {
            $principalMinor = MoneyFormatter::parseInput((string) $validated['principal_input']);
            $debtService->createDebt((int) $request->user()?->id, [
                ...$validated,
                'principal_minor' => $principalMinor,
            ]);
        } catch (FinancialInvariantException $e) {
            return back()->withInput()->withErrors(['principal_input' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã ghi nhận khoản công nợ mới.');
    }

    public function recordPayment(Request $request, Debt $debt, DebtService $debtService): RedirectResponse
    {
        $validated = $request->validate([
            'settlement_account_id' => ['required', 'integer', 'exists:financial_accounts,id'],
            'principal_input' => ['nullable', 'string', 'max:30'],
            'interest_input' => ['nullable', 'string', 'max:30'],
            'fee_input' => ['nullable', 'string', 'max:30'],
            'paid_date' => ['nullable', 'date'],
        ]);

        try {
            $principal = ! empty($validated['principal_input']) ? MoneyFormatter::parseInput((string) $validated['principal_input']) : 0;
            $interest = ! empty($validated['interest_input']) ? MoneyFormatter::parseInput((string) $validated['interest_input']) : 0;
            $fee = ! empty($validated['fee_input']) ? MoneyFormatter::parseInput((string) $validated['fee_input']) : 0;

            $debtService->recordPayment(
                debt: $debt,
                userId: (int) $request->user()?->id,
                settlementAccountId: (int) $validated['settlement_account_id'],
                principalMinor: $principal,
                interestMinor: $interest,
                feeMinor: $fee,
                paidDate: $validated['paid_date'] ?? null,
            );
        } catch (FinancialInvariantException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('status', "Đã ghi nhận thanh toán công nợ {$debt->name}.");
    }
}
