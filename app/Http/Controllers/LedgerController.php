<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Ledger\Services\LedgerIntegrityService;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LedgerController extends Controller
{
    public function index(Request $request, LedgerIntegrityService $integrity): View
    {
        /** @var User $user */
        $user = $request->user();
        $settings = $user->getOrCreateSettings();

        $entries = JournalEntry::query()
            ->with(['lines.ledgerAccount', 'reversalRecord'])
            ->where('user_id', $user->id)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->paginate(25);

        $integrityReport = $integrity->verify($user->id);

        return view('ledger.index', [
            'pageTitle' => PageTitleHelper::format('Sổ Cái Kép'),
            'entries' => $entries,
            'integrityReport' => $integrityReport,
            'privacyMode' => (bool) $settings->privacy_mode,
        ]);
    }

    public function rebuildProjections(Request $request, LedgerIntegrityService $integrity): RedirectResponse
    {
        $count = $integrity->rebuildProjections((int) $request->user()?->id);

        return back()->with('status', "Đã dựng lại bảng chiếu số dư cho {$count} tài khoản từ Sổ cái kép.");
    }
}
