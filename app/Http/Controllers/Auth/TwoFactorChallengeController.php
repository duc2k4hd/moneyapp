<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PageTitleHelper;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('login.id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge', [
            'pageTitle' => PageTitleHelper::format('Xác Thực Hai Lớp'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('login.id');
        if ($userId === null) {
            return redirect()->route('login');
        }

        $throttleKey = '2fa|'.$userId.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'code' => "Quá nhiều lần thử mã 2FA. Vui lòng thử lại sau {$seconds} giây.",
            ]);
        }

        /** @var User|null $user */
        $user = User::find($userId);
        if ($user === null || ! $user->hasTwoFactorEnabled()) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:32'],
        ]);

        $authenticated = false;

        if (! empty($validated['code'])) {
            $authenticated = TotpService::verifyCode((string) $user->two_factor_secret, (string) $validated['code']);
        } elseif (! empty($validated['recovery_code'])) {
            $recoveryCodes = $user->two_factor_recovery_codes ?? [];
            $inputCode = strtoupper(trim((string) $validated['recovery_code']));
            $index = array_search($inputCode, $recoveryCodes, true);

            if ($index !== false) {
                unset($recoveryCodes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($recoveryCodes)])->save();
                $authenticated = true;
            }
        }

        if (! $authenticated) {
            RateLimiter::hit($throttleKey, 60);
            AuditLogger::record($user->id, User::class, $user->id, 'auth.2fa_failed');

            throw ValidationException::withMessages([
                'code' => 'Mã xác thực 2FA hoặc mã khôi phục không hợp lệ.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $remember = (bool) $request->session()->pull('login.remember', false);
        $request->session()->forget('login.id');

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        AuditLogger::recordForModel($user->id, $user, 'auth.2fa_success');

        return redirect()->intended(route('dashboard'));
    }
}
