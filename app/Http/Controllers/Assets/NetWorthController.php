<?php

declare(strict_types=1);

namespace App\Http\Controllers\Assets;

use App\Domain\Assets\Services\AssetAndNetWorthService;
use App\Http\Controllers\Controller;
use App\Models\BalanceSnapshot;
use App\Services\DateBoundaryHelper;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class NetWorthController extends Controller
{
    public function __construct(
        private readonly AssetAndNetWorthService $netWorthService,
    ) {}

    public function index(Request $request): View
    {
        $userId = (int) $request->user()->id;
        $today = DateBoundaryHelper::now()->toDateString();
        $asOfDate = (string) $request->query('as_of', $today);

        $currentSummary = $this->netWorthService->netWorthAt($userId, $asOfDate);

        $snapshots = BalanceSnapshot::where('user_id', $userId)
            ->orderByDesc('snapshot_date')
            ->limit(30)
            ->get();

        return view('net_worth.index', [
            'pageTitle' => PageTitleHelper::format('Tài Sản Ròng'),
            'summary' => $currentSummary,
            'asOfDate' => $asOfDate,
            'today' => $today,
            'snapshots' => $snapshots,
        ]);
    }

    public function captureSnapshot(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'snapshot_date' => ['required', 'date'],
        ]);

        $this->netWorthService->captureSnapshot(
            (int) $request->user()->id,
            (string) $validated['snapshot_date'],
        );

        return redirect()->route('net-worth.index')->with('status', 'Đã chụp snapshot tài sản ròng thành công.');
    }
}
