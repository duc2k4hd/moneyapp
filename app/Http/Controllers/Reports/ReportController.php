<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reports;

use App\Domain\Reports\Services\ReportService;
use App\Http\Controllers\Controller;
use App\Services\DateBoundaryHelper;
use App\Services\PageTitleHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        $userId = (int) $request->user()->id;
        $now = DateBoundaryHelper::now();
        $startDate = (string) $request->query('start_date', $now->startOfMonth()->toDateString());
        $endDate = (string) $request->query('end_date', $now->endOfMonth()->toDateString());

        $report = $this->reportService->incomeExpenseReport($userId, $startDate, $endDate);

        return view('reports.index', [
            'pageTitle' => PageTitleHelper::format('Báo Cáo Tài Chính'),
            'report' => $report,
        ]);
    }
}
