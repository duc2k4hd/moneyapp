<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Bills\Services\BillService;
use App\Enums\BillStatus;
use App\Enums\FinancialAccountStatus;
use App\Exceptions\FinancialInvariantException;
use App\Models\Bill;
use App\Models\Category;
use App\Models\FinancialAccount;
use App\Models\User;
use App\Services\DateBoundaryHelper;
use App\Services\MoneyFormatter;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $settings = $user->getOrCreateSettings();

        $bills = Bill::query()
            ->with(['category', 'expectedAccount', 'payments'])
            ->where('user_id', $user->id)
            ->orderByRaw("CASE WHEN status IN ('unpaid','partial') THEN 0 ELSE 1 END")
            ->orderBy('due_date')
            ->get();

        return view('bills.index', [
            'pageTitle' => PageTitleHelper::format('Quản Lý Hóa Đơn'),
            'bills' => $bills,
            'accounts' => FinancialAccount::where('user_id', $user->id)->where('status', FinancialAccountStatus::Active)->orderBy('sort_order')->get(),
            'categories' => Category::where('user_id', $user->id)->where('is_archived', false)->orderBy('name')->get(),
            'today' => DateBoundaryHelper::todayString(),
            'privacyMode' => (bool) $settings->privacy_mode,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'expected_amount_input' => ['required', 'string', 'max:30'],
            'due_date' => ['required', 'date'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'expected_account_id' => ['nullable', 'integer', 'exists:financial_accounts,id'],
        ]);

        try {
            $amountMinor = MoneyFormatter::parseInput((string) $validated['expected_amount_input']);
            if ($amountMinor <= 0) {
                throw new FinancialInvariantException('Số tiền hóa đơn phải lớn hơn 0.');
            }
        } catch (FinancialInvariantException $e) {
            return back()->withInput()->withErrors(['expected_amount_input' => $e->getMessage()]);
        }

        Bill::create([
            'user_id' => (int) $request->user()?->id,
            'name' => (string) $validated['name'],
            'expected_amount_minor' => $amountMinor,
            'due_date' => $validated['due_date'],
            'category_id' => $validated['category_id'] ?? null,
            'expected_account_id' => $validated['expected_account_id'] ?? null,
            'status' => BillStatus::Unpaid,
            'reminder_days' => config('moneyapp.defaults.bill_reminder_days', [7, 3, 1, 0]),
        ]);

        return back()->with('status', 'Đã thêm hóa đơn mới.');
    }

    public function pay(Request $request, Bill $bill, BillService $billService): RedirectResponse
    {
        $validated = $request->validate([
            'amount_input' => ['required', 'string', 'max:30'],
            'source_account_id' => ['required', 'integer', 'exists:financial_accounts,id'],
            'paid_date' => ['nullable', 'date'],
        ]);

        try {
            $amountMinor = MoneyFormatter::parseInput((string) $validated['amount_input']);
            $billService->payBill(
                bill: $bill,
                userId: (int) $request->user()?->id,
                amountMinor: $amountMinor,
                sourceAccountId: (int) $validated['source_account_id'],
                paidDate: $validated['paid_date'] ?? null,
            );
        } catch (FinancialInvariantException $e) {
            return back()->withErrors(['pay' => $e->getMessage()]);
        }

        return back()->with('status', "Đã thanh toán hóa đơn {$bill->name}.");
    }
}
