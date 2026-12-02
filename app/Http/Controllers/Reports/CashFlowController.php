<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reports;

use App\Domain\Reports\Services\CashFlowService;
use App\Http\Controllers\Controller;
use App\Models\FinancialAccount;
use App\Services\DateBoundaryHelper;
use App\Services\PageTitleHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class CashFlowController extends Controller
{
    public function __construct(
        private readonly CashFlowService $cashFlowService,
    ) {}

    public function index(Request $request): View
    {
        $userId = (int) $request->user()->id;
        $now = DateBoundaryHelper::now();
        $startDate = (string) $request->query('start_date', $now->startOfMonth()->toDateString());
        $endDate = (string) $request->query('end_date', $now->endOfMonth()->toDateString());

        $selectedIds = $request->query('accounts');
        $accountIds = is_array($selectedIds) ? array_values(array_filter(array_map('intval', $selectedIds))) : null;

        $analysis = $this->cashFlowService->analyze($userId, $startDate, $endDate, $accountIds);
        $accounts = FinancialAccount::where('user_id', $userId)->orderBy('sort_order')->get();

        return view('cash_flow.index', [
            'pageTitle' => PageTitleHelper::format('Dòng Tiền'),
            'analysis' => $analysis,
            'accounts' => $accounts,
            'selectedAccountIds' => $analysis['account_ids'],
        ]);
    }
}
