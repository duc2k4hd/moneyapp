<?php

declare(strict_types=1);

namespace App\Http\Controllers;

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

        return view('dashboard.index', [
            'pageTitle' => PageTitleHelper::forKey('dashboard'),
            'todayFormatted' => DateBoundaryHelper::formatDate(DateBoundaryHelper::now()),
            'settings' => $settings,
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
