<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Bill;
use App\Models\Debt;
use App\Models\FinancialAccount;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Services\PageTitleHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $userId = (int) $request->user()->id;
        $q = trim((string) $request->query('q', ''));

        $results = [
            'transactions' => collect(),
            'accounts' => collect(),
            'bills' => collect(),
            'debts' => collect(),
            'assets' => collect(),
            'goals' => collect(),
        ];

        if ($q !== '' && mb_strlen($q) >= 2) {
            $like = '%'.$q.'%';

            $results['transactions'] = Transaction::with(['sourceAccount', 'destinationAccount', 'category'])
                ->where('user_id', $userId)
                ->where(function ($query) use ($like): void {
                    $query->where('title', 'like', $like)
                        ->orWhere('note', 'like', $like);
                })
                ->orderByDesc('effective_date')
                ->limit(20)
                ->get();

            $results['accounts'] = FinancialAccount::with('balanceProjection')
                ->where('user_id', $userId)
                ->where('name', 'like', $like)
                ->limit(10)
                ->get();

            $results['bills'] = Bill::where('user_id', $userId)
                ->where('name', 'like', $like)
                ->orderByDesc('due_date')
                ->limit(10)
                ->get();

            $results['debts'] = Debt::where('user_id', $userId)
                ->where(function ($query) use ($like): void {
                    $query->where('name', 'like', $like)
                        ->orWhere('counterparty_name', 'like', $like);
                })
                ->limit(10)
                ->get();

            $results['assets'] = Asset::where('user_id', $userId)
                ->where('name', 'like', $like)
                ->limit(10)
                ->get();

            $results['goals'] = SavingsGoal::where('user_id', $userId)
                ->where('name', 'like', $like)
                ->limit(10)
                ->get();
        }

        return view('search.index', [
            'pageTitle' => PageTitleHelper::format('Tìm Kiếm'),
            'query' => $q,
            'results' => $results,
        ]);
    }
}
