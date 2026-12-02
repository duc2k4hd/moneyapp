<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Categories\Services\DefaultCategoriesService;
use App\Domain\Transactions\Actions\CreateRefundAction;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Domain\Transactions\Actions\UpdateTransactionAction;
use App\Domain\Transactions\Actions\VoidTransactionAction;
use App\Enums\FinancialAccountStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Exceptions\DuplicateIdempotencyException;
use App\Exceptions\FinancialInvariantException;
use App\Exceptions\InvalidMathExpressionException;
use App\Models\Category;
use App\Models\FinancialAccount;
use App\Models\Transaction;
use App\Models\User;
use App\Services\MoneyFormatter;
use App\Services\PageTitleHelper;
use App\Services\SafeMathParser;
use App\Services\SystemSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request, DefaultCategoriesService $seeder): View
    {
        /** @var User $user */
        $user = $request->user();
        $seeder->ensureSeededForUser($user->id);
        $settings = $user->getOrCreateSettings();

        $query = Transaction::query()
            ->with(['sourceAccount', 'destinationAccount', 'category', 'splits.category', 'tags'])
            ->where('user_id', $user->id);

        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }
        if ($request->filled('account_id')) {
            $accountId = $request->integer('account_id');
            $query->where(fn ($q) => $q->where('source_account_id', $accountId)->orWhere('destination_account_id', $accountId));
        }
        if ($request->filled('category_id')) {
            $catId = $request->integer('category_id');
            $query->where(fn ($q) => $q->where('category_id', $catId)->orWhereHas('splits', fn ($sq) => $sq->where('category_id', $catId)));
        }
        if ($request->filled('from_date')) {
            $query->whereDate('effective_date', '>=', $request->string('from_date')->toString());
        }
        if ($request->filled('to_date')) {
            $query->whereDate('effective_date', '<=', $request->string('to_date')->toString());
        }
        if ($request->filled('q')) {
            $search = str_replace(['%', '_'], ['\%', '\_'], $request->string('q')->toString());
            $query->where('title', 'like', "%{$search}%");
        }

        $transactions = $query->orderByDesc('effective_date')->orderByDesc('id')->paginate(30)->withQueryString();

        return view('transactions.index', [
            'pageTitle' => PageTitleHelper::forKey('transactions'),
            'transactions' => $transactions,
            'accounts' => FinancialAccount::where('user_id', $user->id)->where('status', FinancialAccountStatus::Active)->orderBy('sort_order')->get(),
            'categories' => Category::where('user_id', $user->id)->where('is_archived', false)->orderBy('name')->get(),
            'types' => TransactionType::cases(),
            'privacyMode' => (bool) $settings->privacy_mode,
        ]);
    }

    public function quickAdd(Request $request, DefaultCategoriesService $seeder): View
    {
        /** @var User $user */
        $user = $request->user();
        $seeder->ensureSeededForUser($user->id);

        return view('transactions.quick-add', [
            'pageTitle' => PageTitleHelper::format('Nhập Giao Dịch Nhanh'),
        ]);
    }

    public function store(Request $request, CreateTransactionAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::enum(TransactionType::class)],
            'title' => ['nullable', 'string', 'max:200'],
            'amount_input' => ['required', 'string', 'max:120'],
            'fee_input' => ['nullable', 'string', 'max:30'],
            'source_account_id' => ['nullable', 'integer', 'exists:financial_accounts,id'],
            'destination_account_id' => ['nullable', 'integer', 'exists:financial_accounts,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'occurred_at' => ['nullable', 'date'],
            'effective_date' => ['nullable', 'date'],
            'status' => ['nullable', Rule::enum(TransactionStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'splits' => ['nullable', 'array'],
            'splits.*.category_id' => ['required_with:splits', 'integer', 'exists:categories,id'],
            'splits.*.amount_minor' => ['required_with:splits', 'integer', 'min:1'],
        ]);

        try {
            $rawAmount = (string) $validated['amount_input'];
            $amountMinor = preg_match('/[+\-*\/×÷−]/', $rawAmount)
                ? SafeMathParser::evaluateToMinor($rawAmount)
                : MoneyFormatter::parseInput($rawAmount);

            $feeMinor = ! empty($validated['fee_input'])
                ? MoneyFormatter::parseInput((string) $validated['fee_input'])
                : 0;

            $action->execute((int) $request->user()?->id, [
                ...$validated,
                'amount_minor' => $amountMinor,
                'fee_amount_minor' => $feeMinor,
            ], $validated['idempotency_key'] ?? null);
        } catch (FinancialInvariantException|InvalidMathExpressionException|DuplicateIdempotencyException $e) {
            return back()->withInput()->withErrors(['amount_input' => $e->getMessage()]);
        }

        return redirect()->route('transactions.index')->with('status', 'Đã ghi nhận giao dịch thành công.');
    }

    public function update(Request $request, Transaction $transaction, UpdateTransactionAction $action): RedirectResponse
    {
        Gate::authorize('update', $transaction);

        $user = $request->user();
        $sys = app(SystemSettingsService::class)->all();
        if (! $user->is_admin && ! $sys['members_can_edit_transactions']) {
            return back()->with('error', 'Quản trị viên đã tắt quyền tự chỉnh sửa giao dịch đối với thành viên.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $action->execute($transaction, [
                'title' => trim((string) $validated['title']),
                'category_id' => $validated['category_id'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ], (int) $transaction->version);
        } catch (FinancialInvariantException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Đã cập nhật giao dịch {$transaction->code} (Ledger đã tự động hạch toán điều chỉnh).");
    }

    public function void(Request $request, Transaction $transaction, VoidTransactionAction $action): RedirectResponse
    {
        Gate::authorize('update', $transaction);

        try {
            $action->execute($transaction, (int) $request->user()?->id, (string) $request->input('reason', 'Người dùng hủy giao dịch'));
        } catch (FinancialInvariantException $e) {
            return back()->withErrors(['void' => $e->getMessage()]);
        }

        return back()->with('status', "Đã hủy giao dịch {$transaction->code} và tạo bút toán đảo.");
    }

    public function refund(Request $request, Transaction $transaction, CreateRefundAction $action): RedirectResponse
    {
        Gate::authorize('update', $transaction);

        $validated = $request->validate([
            'amount_input' => ['required', 'string', 'max:30'],
            'destination_account_id' => ['nullable', 'integer', 'exists:financial_accounts,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $amountMinor = MoneyFormatter::parseInput((string) $validated['amount_input']);
            $action->execute($transaction, (int) $request->user()?->id, [
                'amount_minor' => $amountMinor,
                'destination_account_id' => $validated['destination_account_id'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);
        } catch (FinancialInvariantException $e) {
            return back()->withErrors(['refund' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã ghi nhận khoản hoàn tiền.');
    }
}
