<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Admin\Services\AdminTeamOverviewService;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PageTitleHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AdminTeamReportController extends Controller
{
    public function __construct(
        private readonly AdminTeamOverviewService $overviewService,
    ) {}

    public function index(Request $request): View
    {
        $period = (string) $request->query('period', 'month');
        if (! in_array($period, ['day', 'week', 'month'], true)) {
            $period = 'month';
        }

        $date = $request->query('date');
        $memberId = $request->filled('user_id') ? (int) $request->query('user_id') : null;

        $summary = $this->overviewService->summary(
            $period,
            is_string($date) && $date !== '' ? $date : null,
            $memberId,
        );

        $allMembers = User::orderByDesc('is_admin')->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.reports.index', [
            'pageTitle' => PageTitleHelper::format('Báo Cáo & Giám Sát Đội Nhóm'),
            'summary' => $summary,
            'allMembers' => $allMembers,
            'selectedMemberId' => $memberId,
            'selectedDate' => is_string($date) ? $date : now()->toDateString(),
        ]);
    }
}
