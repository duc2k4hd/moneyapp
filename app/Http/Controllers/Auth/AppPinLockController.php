<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AppPinLockController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user === null || ! $user->hasPinEnabled()) {
            return redirect()->route('dashboard');
        }

        return view('auth.lock-screen', [
            'pageTitle' => PageTitleHelper::format('Mở Khóa Ứng Dụng'),
        ]);
    }

    public function lock(Request $request): RedirectResponse
    {
        if ($request->user()?->hasPinEnabled()) {
            $request->session()->put('app_pin_locked', true);

            return redirect()->route('app.lock');
        }

        return back()->with('status', 'Vui lòng thiết lập mã PIN trong Cài đặt trước khi khóa nhanh.');
    }

    public function unlock(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user === null || ! $user->hasPinEnabled()) {
            return redirect()->route('dashboard');
        }

        if ($user->pin_locked_until !== null && $user->pin_locked_until->isFuture()) {
            $seconds = now()->diffInSeconds($user->pin_locked_until);
            throw ValidationException::withMessages([
                'pin' => "Đã nhập sai PIN quá nhiều lần. Vui lòng thử lại sau {$seconds} giây.",
            ]);
        }

        $validated = $request->validate([
            'pin' => ['required', 'digits:6'],
        ]);

        if (! Hash::check((string) $validated['pin'], (string) $user->pin_hash)) {
            $attempts = $user->pin_failed_attempts + 1;
            $lockedUntil = $attempts >= 5 ? now()->addMinutes(5) : null;

            $user->forceFill([
                'pin_failed_attempts' => $attempts >= 5 ? 0 : $attempts,
                'pin_locked_until' => $lockedUntil,
            ])->saveQuietly();

            AuditLogger::recordForModel($user->id, $user, 'auth.pin_failed');

            throw ValidationException::withMessages([
                'pin' => $lockedUntil !== null
                    ? 'Nhập sai PIN 5 lần. Đã tạm khóa 5 phút.'
                    : 'Mã PIN không chính xác.',
            ]);
        }

        $user->forceFill([
            'pin_failed_attempts' => 0,
            'pin_locked_until' => null,
        ])->saveQuietly();

        $request->session()->forget('app_pin_locked');

        return redirect()->intended(route('dashboard'));
    }
}
