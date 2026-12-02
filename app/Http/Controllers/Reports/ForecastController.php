<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reports;

use App\Domain\Reports\Services\ForecastService;
use App\Http\Controllers\Controller;
use App\Services\PageTitleHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ForecastController extends Controller
{
    public function __construct(
        private readonly ForecastService $forecastService,
    ) {}

    public function index(Request $request): View
    {
        $userId = (int) $request->user()->id;
        $days = (int) $request->query('days', 30);
        $scenario = (string) $request->query('scenario', 'baseline');
        if (! in_array($scenario, ['baseline', 'conservative', 'stress'], true)) {
            $scenario = 'baseline';
        }

        $forecast = $this->forecastService->forecast($userId, $days, $scenario);

        return view('forecast.index', [
            'pageTitle' => PageTitleHelper::format('Dự Báo Dòng Tiền'),
            'forecast' => $forecast,
        ]);
    }
}
