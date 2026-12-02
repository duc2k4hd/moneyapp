<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Categories\Services\DefaultCategoriesService;
use App\Enums\FinancialAccountStatus;
use App\Http\Controllers\Controller;
use App\Models\FinancialAccount;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

final class AdminUserController extends Controller
{
    public function __construct(
        private readonly DefaultCategoriesService $defaultCategories,
    ) {}

    public function index(Request $request): View
    {
        $users = User::orderByDesc('is_admin')->orderBy('id')->get();

        $accountStats = FinancialAccount::query()
            ->leftJoin('account_balance_projections', 'account_balance_projections.financial_account_id', '=', 'financial_accounts.id')
            ->where('financial_accounts.status', FinancialAccountStatus::Active->value)
            ->groupBy('financial_accounts.user_id')
            ->selectRaw(
                'financial_accounts.user_id,
                 COUNT(financial_accounts.id) as accounts_count,
                 COALESCE(SUM(CASE WHEN financial_accounts.include_in_available_cash = 1 THEN account_balance_projections.posted_balance_minor ELSE 0 END), 0) as available_cash'
            )
            ->get()
            ->keyBy('user_id');

        $txCounts = Transaction::query()
            ->groupBy('user_id')
            ->selectRaw('user_id, COUNT(id) as tx_count')
            ->pluck('tx_count', 'user_id');

        return view('admin.users.index', [
            'pageTitle' => PageTitleHelper::format('Quản Lý Đội Nhóm'),
            'users' => $users,
            'accountStats' => $accountStats,
            'txCounts' => $txCounts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', Password::min(8)->mixedCase()->numbers()],
        ]);

        $admin = $request->user();

        $member = DB::transaction(function () use ($validated, $admin): User {
            $user = User::create([
                'name' => trim((string) $validated['name']),
                'email' => strtolower(trim((string) $validated['email'])),
                'password' => (string) $validated['password'],
                'email_verified_at' => now(),
                'is_admin' => false,
                'is_active' => true,
                'managed_by_admin_id' => $admin->id,
            ]);

            $user->getOrCreateSettings();
            $this->defaultCategories->ensureSeededForUser($user->id);

            AuditLogger::recordForModel($admin->id, $user, 'admin.member_created', null, [
                'member_email' => $user->email,
                'member_name' => $user->name,
            ]);

            return $user;
        });

        return redirect()->route('admin.users.index')
            ->with('status', "Đã tạo thành viên {$member->name} ({$member->email}) thành công.");
    }

    public function toggleStatus(Request $request, User $member): RedirectResponse
    {
        $admin = $request->user();

        if ((int) $member->id === (int) $admin->id) {
            return back()->with('error', 'Không thể tự khóa tài khoản quản trị viên đang đăng nhập.');
        }

        if ($member->is_admin) {
            return back()->with('error', 'Không thể khóa tài khoản quản trị viên toàn quyền.');
        }

        $newStatus = ! $member->is_active;
        $member->update(['is_active' => $newStatus]);

        AuditLogger::recordForModel($admin->id, $member, $newStatus ? 'admin.member_unlocked' : 'admin.member_locked', null, [
            'member_email' => $member->email,
            'is_active' => $newStatus,
        ]);

        return back()->with('status', $newStatus
            ? "Đã mở khóa tài khoản {$member->name}."
            : "Đã tạm khóa tài khoản {$member->name}.");
    }

    public function resetPassword(Request $request, User $member): RedirectResponse
    {
        $admin = $request->user();

        $validated = $request->validate([
            'new_password' => ['required', Password::min(8)->mixedCase()->numbers()],
        ]);

        $member->update(['password' => (string) $validated['new_password']]);

        AuditLogger::recordForModel($admin->id, $member, 'admin.member_password_reset', null, [
            'member_email' => $member->email,
        ]);

        return back()->with('status', "Đã đặt lại mật khẩu cho {$member->name}.");
    }

    public function impersonate(Request $request, User $member): RedirectResponse
    {
        $admin = $request->user();

        if ((int) $member->id === (int) $admin->id) {
            return back()->with('error', 'Bạn đang ở chính tài khoản của mình.');
        }

        AuditLogger::recordForModel($admin->id, $member, 'admin.impersonate_started', null, [
            'member_id' => $member->id,
            'member_email' => $member->email,
        ]);

        $request->session()->put('impersonator_admin_id', $admin->id);
        $request->session()->put('app_pin_unlocked', true);
        Auth::guard('web')->login($member);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('status', "Đang quản lý dữ liệu dưới góc nhìn của {$member->name}.");
    }

    public function leaveImpersonation(Request $request): RedirectResponse
    {
        $adminId = $request->session()->pull('impersonator_admin_id');

        if (! $adminId) {
            return redirect()->route('dashboard');
        }

        $admin = User::where('id', (int) $adminId)->where('is_admin', true)->first();
        if ($admin === null) {
            Auth::guard('web')->logout();

            return redirect()->route('login');
        }

        $currentMember = $request->user();
        if ($currentMember !== null) {
            AuditLogger::recordForModel($admin->id, $currentMember, 'admin.impersonate_ended', null, [
                'member_id' => $currentMember->id,
            ]);
        }

        Auth::guard('web')->login($admin);
        $request->session()->regenerate();

        return redirect()->route('admin.users.index')
            ->with('status', 'Đã quay lại tài khoản Quản trị viên toàn quyền.');
    }
}
