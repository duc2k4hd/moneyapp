<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MoneyFormatter;
use App\Services\PageTitleHelper;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request, string $section = 'account'): View
    {
        $allowedSections = ['account', 'financial', 'notifications', 'appearance', 'data'];
        if (! in_array($section, $allowedSections, true)) {
            $section = 'account';
        }

        /** @var User $user */
        $user = $request->user();
        $settings = $user->getOrCreateSettings();

        $sessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'ip_address' => $s->ip_address,
                'user_agent' => $s->user_agent,
                'is_current' => $s->id === $request->session()->getId(),
                'last_active' => date('d/m/Y H:i', (int) $s->last_activity),
            ]);

        $pendingSecret = $request->session()->get('2fa_pending_secret');
        $otpAuthUri = $pendingSecret ? TotpService::getOtpAuthUri($user->email, (string) $pendingSecret) : null;

        return view('settings.index', [
            'pageTitle' => PageTitleHelper::forKey('settings'),
            'section' => $section,
            'user' => $user,
            'settings' => $settings,
            'sessions' => $sessions,
            'pendingSecret' => $pendingSecret,
            'otpAuthUri' => $otpAuthUri,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email,'.$user->id],
        ]);

        $old = ['name' => $user->name, 'email' => $user->email];
        $user->update($validated);

        AuditLogger::recordForModel($user->id, $user, 'settings.profile_updated', $old, $validated);

        return back()->with('status', 'Đã cập nhật thông tin tài khoản.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
        ]);

        $user->update(['password' => $validated['password']]);
        AuditLogger::recordForModel($user->id, $user, 'settings.password_changed');

        return back()->with('status', 'Đã đổi mật khẩu thành công.');
    }

    public function updatePin(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($request->boolean('disable_pin')) {
            $request->validate(['current_password' => ['required', 'current_password']]);
            $user->forceFill(['pin_hash' => null, 'pin_failed_attempts' => 0, 'pin_locked_until' => null])->save();
            AuditLogger::recordForModel($user->id, $user, 'settings.pin_disabled');

            return back()->with('status', 'Đã tắt khóa App PIN.');
        }

        $validated = $request->validate([
            'pin' => ['required', 'digits:6', 'confirmed'],
        ]);

        $user->forceFill([
            'pin_hash' => Hash::make((string) $validated['pin']),
            'pin_failed_attempts' => 0,
            'pin_locked_until' => null,
        ])->save();

        AuditLogger::recordForModel($user->id, $user, 'settings.pin_enabled');

        return back()->with('status', 'Đã cập nhật mã App PIN 6 chữ số.');
    }

    public function startTwoFactor(Request $request): RedirectResponse
    {
        $secret = TotpService::generateSecret();
        $request->session()->put('2fa_pending_secret', $secret);

        return redirect()->route('settings.index', ['section' => 'account'])
            ->with('status', 'Quét/nhập khóa bí mật vào ứng dụng Authenticator và nhập mã 6 số để kích hoạt 2FA.');
    }

    public function confirmTwoFactor(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $secret = (string) $request->session()->get('2fa_pending_secret', '');

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        if ($secret === '' || ! TotpService::verifyCode($secret, (string) $validated['code'])) {
            return back()->withErrors(['code' => 'Mã xác thực 2FA không chính xác.']);
        }

        $recoveryCodes = TotpService::generateRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $recoveryCodes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('2fa_pending_secret');
        AuditLogger::recordForModel($user->id, $user, 'settings.2fa_enabled');

        return redirect()->route('settings.index', ['section' => 'account'])
            ->with('status', 'Đã bật xác thực hai lớp (2FA) thành công.')
            ->with('recovery_codes', $recoveryCodes);
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);

        /** @var User $user */
        $user = $request->user();
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditLogger::recordForModel($user->id, $user, 'settings.2fa_disabled');

        return back()->with('status', 'Đã tắt xác thực hai lớp (2FA).');
    }

    public function revokeOtherSessions(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);

        Auth::logoutOtherDevices((string) $request->input('current_password'));

        DB::table('sessions')
            ->where('user_id', $request->user()?->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        AuditLogger::record($request->user()?->id, User::class, $request->user()?->id, 'auth.sessions_revoked_others');

        return back()->with('status', 'Đã đăng xuất tất cả các thiết bị khác.');
    }

    public function updateFinancial(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'month_start_day' => ['required', 'integer', 'min:1', 'max:28'],
            'allow_negative_balance' => ['boolean'],
            'low_balance_threshold_input' => ['required', 'string', 'max:30'],
        ]);

        $thresholdMinor = MoneyFormatter::parseInput((string) $validated['low_balance_threshold_input']);

        /** @var User $user */
        $user = $request->user();
        $settings = $user->getOrCreateSettings();
        $old = $settings->only(['month_start_day', 'allow_negative_balance', 'low_balance_threshold_minor']);

        $settings->update([
            'month_start_day' => (int) $validated['month_start_day'],
            'allow_negative_balance' => $request->boolean('allow_negative_balance'),
            'low_balance_threshold_minor' => max(0, $thresholdMinor),
        ]);

        AuditLogger::recordForModel($user->id, $settings, 'settings.financial_updated', $old, $settings->only(['month_start_day', 'allow_negative_balance', 'low_balance_threshold_minor']));

        return back()->with('status', 'Đã lưu cài đặt tài chính.');
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'daily_reminder_enabled' => ['boolean'],
            'daily_reminder_time' => ['required', 'date_format:H:i'],
            'email_privacy_mode' => ['boolean'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $settings = $user->getOrCreateSettings();

        $settings->update([
            'daily_reminder_enabled' => $request->boolean('daily_reminder_enabled'),
            'daily_reminder_time' => $validated['daily_reminder_time'],
            'email_privacy_mode' => $request->boolean('email_privacy_mode'),
        ]);

        return back()->with('status', 'Đã lưu cài đặt thông báo.');
    }

    public function updateAppearance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ui_density' => ['required', 'in:comfortable,compact'],
            'default_landing_page' => ['required', 'in:dashboard,daily,transactions'],
            'privacy_mode' => ['boolean'],
            'sidebar_collapsed' => ['boolean'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $settings = $user->getOrCreateSettings();

        $settings->update([
            'ui_density' => $validated['ui_density'],
            'default_landing_page' => $validated['default_landing_page'],
            'privacy_mode' => $request->boolean('privacy_mode'),
            'sidebar_collapsed' => $request->boolean('sidebar_collapsed'),
        ]);

        return back()->with('status', 'Đã lưu cài đặt giao diện.');
    }
}
