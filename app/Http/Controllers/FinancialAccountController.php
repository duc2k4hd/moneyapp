<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Accounts\Actions\ArchiveFinancialAccountAction;
use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Accounts\Actions\RestoreFinancialAccountAction;
use App\Domain\Accounts\Actions\UpdateFinancialAccountAction;
use App\Enums\FinancialAccountStatus;
use App\Enums\FinancialAccountType;
use App\Exceptions\FinancialInvariantException;
use App\Exceptions\StaleObjectException;
use App\Http\Requests\StoreFinancialAccountRequest;
use App\Http\Requests\UpdateFinancialAccountRequest;
use App\Models\FinancialAccount;
use App\Models\User;
use App\Services\DateBoundaryHelper;
use App\Services\MoneyFormatter;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FinancialAccountController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $settings = $user->getOrCreateSettings();

        $showArchived = $request->boolean('archived');

        $accounts = FinancialAccount::query()
            ->with('balanceProjection')
            ->where('user_id', $user->id)
            ->when(! $showArchived, fn ($q) => $q->where('status', FinancialAccountStatus::Active))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $totalAvailableCash = $accounts
            ->where('status', FinancialAccountStatus::Active)
            ->where('include_in_available_cash', true)
            ->sum(fn (FinancialAccount $a): int => $a->currentBalanceMinor());

        return view('accounts.index', [
            'pageTitle' => PageTitleHelper::forKey('accounts'),
            'accounts' => $accounts,
            'totalAvailableCash' => (int) $totalAvailableCash,
            'showArchived' => $showArchived,
            'privacyMode' => (bool) $settings->privacy_mode,
        ]);
    }

    public function create(): View
    {
        return view('accounts.create', [
            'pageTitle' => PageTitleHelper::format('Thêm Ví Tiền'),
            'accountTypes' => FinancialAccountType::cases(),
            'defaultDate' => DateBoundaryHelper::todayString(),
        ]);
    }

    public function store(StoreFinancialAccountRequest $request, CreateFinancialAccountAction $action): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $openingMinor = ! empty($validated['opening_balance_input'])
                ? MoneyFormatter::parseInput((string) $validated['opening_balance_input'])
                : 0;
            $thresholdMinor = ! empty($validated['low_balance_threshold_input'])
                ? MoneyFormatter::parseInput((string) $validated['low_balance_threshold_input'])
                : null;
        } catch (FinancialInvariantException $e) {
            return back()->withInput()->withErrors(['opening_balance_input' => $e->getMessage()]);
        }

        $account = $action->execute((int) $request->user()?->id, [
            ...$validated,
            'opening_balance_minor' => $openingMinor,
            'low_balance_threshold_minor' => $thresholdMinor,
            'allow_negative' => $request->boolean('allow_negative'),
            'include_in_net_worth' => $request->boolean('include_in_net_worth', true),
            'include_in_available_cash' => $request->boolean('include_in_available_cash'),
        ]);

        return redirect()->route('accounts.show', $account)
            ->with('status', "Đã tạo tài khoản {$account->name} và ghi nhận Sổ cái thành công.");
    }

    public function show(Request $request, FinancialAccount $account): View
    {
        Gate::authorize('view', $account);

        $account->load(['ledgerAccount', 'balanceProjection']);
        $settings = $request->user()?->getOrCreateSettings();

        $recentLines = $account->journalLines()
            ->with('journalEntry')
            ->latest('id')
            ->paginate(20);

        return view('accounts.show', [
            'pageTitle' => PageTitleHelper::format($account->name),
            'account' => $account,
            'recentLines' => $recentLines,
            'privacyMode' => (bool) ($settings?->privacy_mode ?? false),
        ]);
    }

    public function edit(FinancialAccount $account): View
    {
        Gate::authorize('update', $account);

        return view('accounts.edit', [
            'pageTitle' => PageTitleHelper::format("Chỉnh Sửa {$account->name}"),
            'account' => $account,
        ]);
    }

    public function update(
        UpdateFinancialAccountRequest $request,
        FinancialAccount $account,
        UpdateFinancialAccountAction $action,
    ): RedirectResponse {
        Gate::authorize('update', $account);

        $validated = $request->validated();

        try {
            $thresholdMinor = ! empty($validated['low_balance_threshold_input'])
                ? MoneyFormatter::parseInput((string) $validated['low_balance_threshold_input'])
                : null;

            $action->execute($account, [
                ...$validated,
                'low_balance_threshold_minor' => $thresholdMinor,
                'allow_negative' => $request->boolean('allow_negative'),
                'include_in_net_worth' => $request->boolean('include_in_net_worth'),
                'include_in_available_cash' => $request->boolean('include_in_available_cash'),
            ], (int) $validated['version']);
        } catch (FinancialInvariantException|StaleObjectException $e) {
            return back()->withInput()->withErrors(['name' => $e->getMessage()]);
        }

        return redirect()->route('accounts.show', $account)
            ->with('status', 'Đã cập nhật thông tin tài khoản.');
    }

    public function archive(
        Request $request,
        FinancialAccount $account,
        ArchiveFinancialAccountAction $action,
    ): RedirectResponse {
        Gate::authorize('update', $account);

        try {
            $action->execute(
                $account,
                closePermanently: $request->boolean('close_permanently'),
                confirmNonZero: $request->boolean('confirm_non_zero'),
            );
        } catch (FinancialInvariantException $e) {
            return back()->withErrors(['archive' => $e->getMessage()]);
        }

        return redirect()->route('accounts.index')
            ->with('status', "Đã lưu trữ/đóng tài khoản {$account->name}.");
    }

    public function restore(FinancialAccount $account, RestoreFinancialAccountAction $action): RedirectResponse
    {
        Gate::authorize('update', $account);

        $action->execute($account);

        return redirect()->route('accounts.show', $account)
            ->with('status', "Đã khôi phục tài khoản {$account->name}.");
    }
}
