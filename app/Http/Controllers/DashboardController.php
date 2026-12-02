<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\FinancialAccountStatus;
use App\Enums\JournalDirection;
use App\Enums\LedgerAccountType;
use App\Models\FinancialAccount;
use App\Models\JournalLine;
use App\Models\Transaction;
use App\Models\User;
use App\Services\DateBoundaryHelper;
use App\Services\PageTitleHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $settings = $user->getOrCreateSettings();

        $nowVn = DateBoundaryHelper::now();
        $monthRange = DateBoundaryHelper::monthCycleRange($nowVn->year, $nowVn->month, $settings->month_start_day);

        $accounts = FinancialAccount::query()
            ->with(['balanceProjection', 'ledgerAccount'])
            ->where('user_id', $user->id)
            ->where('status', FinancialAccountStatus::Active)
            ->orderBy('sort_order')
            ->get();

        $availableCash = $accounts->where('include_in_available_cash', true)
            ->sum(fn (FinancialAccount $a): int => $a->currentBalanceMinor());

        $totalAssets = $accounts->where('include_in_net_worth', true)
            ->filter(fn (FinancialAccount $a): bool => $a->ledgerAccount->type === LedgerAccountType::Asset)
            ->sum(fn (FinancialAccount $a): int => $a->currentBalanceMinor());

        $totalLiabilities = $accounts->where('include_in_net_worth', true)
            ->filter(fn (FinancialAccount $a): bool => $a->ledgerAccount->type === LedgerAccountType::Liability)
            ->sum(fn (FinancialAccount $a): int => $a->currentBalanceMinor());

        // Thu nhập & Chi phí ròng tháng này trực tiếp từ Sổ cái kép (loại trừ bút toán đã đảo)
        $ledgerSums = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->leftJoin('transaction_reversals', 'transaction_reversals.original_entry_id', '=', 'journal_entries.id')
            ->where('journal_entries.user_id', $user->id)
            ->whereNull('transaction_reversals.id')
            ->where('journal_entries.entry_type', '!=', 'reversal')
            ->whereBetween('journal_entries.effective_date', [$monthRange['start'], $monthRange['end']])
            ->whereIn('ledger_accounts.type', [LedgerAccountType::Income->value, LedgerAccountType::Expense->value])
            ->groupBy('ledger_accounts.type', 'journal_lines.direction')
            ->selectRaw('ledger_accounts.type as acct_type, journal_lines.direction, SUM(journal_lines.base_amount_minor) as total')
            ->get();

        $monthIncome = 0;
        $monthExpense = 0;
        foreach ($ledgerSums as $row) {
            $dir = $row->direction instanceof JournalDirection ? $row->direction : JournalDirection::from((string) $row->direction);
            $amt = (int) $row->total;
            if ((string) $row->acct_type === LedgerAccountType::Income->value) {
                $monthIncome += $dir === JournalDirection::Credit ? $amt : -$amt;
            } else {
                $monthExpense += $dir === JournalDirection::Debit ? $amt : -$amt;
            }
        }

        $recentTransactions = Transaction::query()
            ->with(['sourceAccount', 'destinationAccount', 'category'])
            ->where('user_id', $user->id)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('dashboard.index', [
            'pageTitle' => PageTitleHelper::forKey('dashboard'),
            'todayFormatted' => DateBoundaryHelper::formatDate($nowVn),
            'settings' => $settings,
            'availableCash' => (int) $availableCash,
            'monthIncome' => $monthIncome,
            'monthExpense' => $monthExpense,
            'netWorth' => (int) ($totalAssets - $totalLiabilities),
            'accounts' => $accounts,
            'recentTransactions' => $recentTransactions,
        ]);
    }

    public function togglePrivacy(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $settings = $user->getOrCreateSettings();

        $newValue = ! $settings->privacy_mode;
        $settings->update(['privacy_mode' => $newValue]);

        if ($request->expectsJson()) {
            return response()->json(['privacy_mode' => $newValue]);
        }

        return back();
    }
}
