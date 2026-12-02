<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reconciliation;

use App\Domain\Reconciliation\Services\ReconciliationService;
use App\Enums\FinancialAccountStatus;
use App\Exceptions\FinancialInvariantException;
use App\Http\Controllers\Controller;
use App\Models\FinancialAccount;
use App\Models\Reconciliation;
use App\Services\DateBoundaryHelper;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ReconciliationController extends Controller
{
    public function __construct(
        private readonly ReconciliationService $reconciliationService,
    ) {}

    public function index(Request $request): View
    {
        $userId = (int) $request->user()->id;

        $reconciliations = Reconciliation::with(['financialAccount', 'adjustmentTransaction'])
            ->where('user_id', $userId)
            ->orderByDesc('reconciled_date')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $accounts = FinancialAccount::with('balanceProjection')
            ->where('user_id', $userId)
            ->where('status', FinancialAccountStatus::Active)
            ->orderBy('sort_order')
            ->get();

        return view('reconciliations.index', [
            'pageTitle' => PageTitleHelper::format('Đối Soát Số Dư'),
            'reconciliations' => $reconciliations,
            'accounts' => $accounts,
            'today' => DateBoundaryHelper::now()->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'financial_account_id' => ['required', 'integer'],
            'reconciled_date' => ['required', 'date'],
            'statement_balance_minor' => ['required', 'integer'],
            'create_adjustment' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $rec = $this->reconciliationService->reconcile(
                (int) $request->user()->id,
                (int) $validated['financial_account_id'],
                (string) $validated['reconciled_date'],
                (int) $validated['statement_balance_minor'],
                $request->boolean('create_adjustment', false),
                $validated['notes'] ?? null,
            );
        } catch (FinancialInvariantException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $msg = match ($rec->status) {
            'matched' => 'Số dư sao kê khớp hoàn toàn với sổ cái.',
            'adjusted' => 'Đã đối soát và tự động tạo bút toán điều chỉnh chênh lệch.',
            default => 'Đã ghi nhận chênh lệch đối soát (chưa tạo bút toán điều chỉnh).',
        };

        return redirect()->route('reconciliations.index')->with('status', $msg);
    }
}
