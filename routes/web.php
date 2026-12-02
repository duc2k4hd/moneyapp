<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AdminBankSyncController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminTeamReportController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Assets\AssetController;
use App\Http\Controllers\Assets\NetWorthController;
use App\Http\Controllers\Attachments\AttachmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AppPinLockController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CreditCardController;
use App\Http\Controllers\DailyFinanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataTransfer\DataTransferController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\FinancialAccountController;
use App\Http\Controllers\FinancialPlanController;
use App\Http\Controllers\InstallmentController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Reconciliation\ReconciliationController;
use App\Http\Controllers\RecurringRuleController;
use App\Http\Controllers\Reports\CashFlowController;
use App\Http\Controllers\Reports\ForecastController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\Savings\SavingController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/offline', function () {
    return view('offline');
})->middleware('noindex')->name('offline');

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware(['guest', 'noindex'])->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');

    Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.login');
    Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store']);
});

Route::middleware(['auth', 'noindex'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
    Route::post('/confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::get('/lock-screen', [AppPinLockController::class, 'show'])->name('app.lock');
    Route::post('/lock-screen', [AppPinLockController::class, 'lock'])->name('app.lock.trigger');
    Route::post('/unlock-screen', [AppPinLockController::class, 'unlock'])->name('app.unlock');
    Route::post('/admin/leave-impersonation', [AdminUserController::class, 'leaveImpersonation'])->name('admin.leave-impersonation');
});

Route::middleware(['auth', 'active.user', 'pin.unlocked', 'noindex'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/privacy-toggle', [DashboardController::class, 'togglePrivacy'])->name('dashboard.privacy-toggle');
    Route::get('/search', [SearchController::class, 'index'])->name('search.index');

    Route::get('/daily/{date?}', [DailyFinanceController::class, 'show'])->name('daily.show');
    Route::post('/daily/{date}/confirm', [DailyFinanceController::class, 'confirm'])->name('daily.confirm');
    Route::post('/daily/{date}/reopen', [DailyFinanceController::class, 'reopen'])->name('daily.reopen');

    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');

    Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::post('/budgets', [BudgetController::class, 'store'])->name('budgets.store');

    Route::get('/plans', [FinancialPlanController::class, 'index'])->name('plans.index');
    Route::post('/plans', [FinancialPlanController::class, 'store'])->name('plans.store');
    Route::post('/plans/{plan}/items', [FinancialPlanController::class, 'storeItem'])->name('plans.items.store');

    Route::get('/bills', [BillController::class, 'index'])->name('bills.index');
    Route::post('/bills', [BillController::class, 'store'])->name('bills.store');
    Route::post('/bills/{bill}/pay', [BillController::class, 'pay'])->name('bills.pay');

    Route::get('/recurring', [RecurringRuleController::class, 'index'])->name('recurring.index');
    Route::post('/recurring', [RecurringRuleController::class, 'store'])->name('recurring.store');
    Route::post('/recurring/occurrences/{occurrence}/confirm', [RecurringRuleController::class, 'confirmOccurrence'])->name('recurring.occurrences.confirm');
    Route::post('/recurring/occurrences/{occurrence}/skip', [RecurringRuleController::class, 'skipOccurrence'])->name('recurring.occurrences.skip');

    Route::get('/debts', [DebtController::class, 'index'])->name('debts.index');
    Route::post('/debts', [DebtController::class, 'store'])->name('debts.store');
    Route::post('/debts/{debt}/payments', [DebtController::class, 'recordPayment'])->name('debts.payments.store');

    Route::get('/credit-cards', [CreditCardController::class, 'index'])->name('credit-cards.index');
    Route::post('/credit-cards', [CreditCardController::class, 'store'])->name('credit-cards.store');
    Route::post('/credit-cards/{card}/pay', [CreditCardController::class, 'pay'])->name('credit-cards.pay');

    Route::get('/installments', [InstallmentController::class, 'index'])->name('installments.index');
    Route::post('/installments', [InstallmentController::class, 'store'])->name('installments.store');

    Route::get('/savings', [SavingController::class, 'index'])->name('savings.index');
    Route::post('/savings', [SavingController::class, 'store'])->name('savings.store');
    Route::post('/savings/{goal}/deposit', [SavingController::class, 'deposit'])->name('savings.deposit');
    Route::post('/savings/{goal}/interest', [SavingController::class, 'recordInterest'])->name('savings.interest');
    Route::post('/savings/{goal}/allocate', [SavingController::class, 'allocateVirtual'])->name('savings.allocate');
    Route::post('/savings/{goal}/release', [SavingController::class, 'releaseVirtual'])->name('savings.release');

    Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
    Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
    Route::post('/assets/{asset}/valuations', [AssetController::class, 'recordValuation'])->name('assets.valuations.store');
    Route::post('/investments/buy', [AssetController::class, 'buyInvestment'])->name('investments.buy');
    Route::post('/investments/{holding}/sell', [AssetController::class, 'sellInvestment'])->name('investments.sell');

    Route::get('/net-worth', [NetWorthController::class, 'index'])->name('net-worth.index');
    Route::post('/net-worth/snapshots', [NetWorthController::class, 'captureSnapshot'])->name('net-worth.snapshots.store');

    Route::get('/cash-flow', [CashFlowController::class, 'index'])->name('cash-flow.index');
    Route::get('/forecast', [ForecastController::class, 'index'])->name('forecast.index');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.mark-read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
    Route::post('/settings/notifications/test-email', [NotificationController::class, 'sendTestEmail'])->name('settings.notifications.test-email');

    Route::get('/data-transfer', [DataTransferController::class, 'index'])->name('data-transfer.index');
    Route::post('/data-transfer/import/preview', [DataTransferController::class, 'previewImport'])->name('data-transfer.import.preview');
    Route::post('/data-transfer/import/{batch}/commit', [DataTransferController::class, 'commitImport'])->name('data-transfer.import.commit');
    Route::get('/data-transfer/export/csv', [DataTransferController::class, 'exportCsv'])->name('data-transfer.export.csv');

    Route::get('/reconciliations', [ReconciliationController::class, 'index'])->name('reconciliations.index');
    Route::post('/reconciliations', [ReconciliationController::class, 'store'])->name('reconciliations.store');

    Route::get('/attachments', [AttachmentController::class, 'index'])->name('attachments.index');
    Route::post('/attachments', [AttachmentController::class, 'store'])->name('attachments.store');
    Route::get('/attachments/{attachment}/file', [AttachmentController::class, 'show'])->name('attachments.show');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    Route::middleware(['admin'])->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/reports', [AdminTeamReportController::class, 'index'])->name('reports.index');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::post('/users/{member}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::post('/users/{member}/reset-password', [AdminUserController::class, 'resetPassword'])->name('users.reset-password');
        Route::post('/users/{member}/impersonate', [AdminUserController::class, 'impersonate'])->name('users.impersonate');

        Route::get('/bank-sync', [AdminBankSyncController::class, 'index'])->name('bank-sync.index');
        Route::post('/bank-sync', [AdminBankSyncController::class, 'store'])->name('bank-sync.store');
        Route::post('/bank-sync/{sync}/schedule', [AdminBankSyncController::class, 'updateSchedule'])->name('bank-sync.update-schedule');
        Route::post('/bank-sync/{sync}/sync-now', [AdminBankSyncController::class, 'syncNow'])->name('bank-sync.sync-now');

        Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
    });

    Route::resource('accounts', FinancialAccountController::class)->except(['destroy']);
    Route::post('/accounts/{account}/archive', [FinancialAccountController::class, 'archive'])->name('accounts.archive');
    Route::post('/accounts/{account}/restore', [FinancialAccountController::class, 'restore'])->name('accounts.restore');

    Route::get('/ledger', [LedgerController::class, 'index'])->name('ledger.index');
    Route::post('/ledger/rebuild-projections', [LedgerController::class, 'rebuildProjections'])->name('ledger.rebuild');

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::patch('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::post('/categories/{category}/merge', [CategoryController::class, 'merge'])->name('categories.merge');

    Route::get('/transactions/quick-add', [TransactionController::class, 'quickAdd'])->name('transactions.quick-add');
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::patch('/transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::post('/transactions/{transaction}/void', [TransactionController::class, 'void'])->name('transactions.void');
    Route::post('/transactions/{transaction}/refund', [TransactionController::class, 'refund'])->name('transactions.refund');

    Route::get('/settings/{section?}', [SettingsController::class, 'index'])->name('settings.index');
    Route::patch('/settings/account/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile.update');
    Route::patch('/settings/account/password', [SettingsController::class, 'updatePassword'])->name('settings.password.update');
    Route::patch('/settings/account/pin', [SettingsController::class, 'updatePin'])->name('settings.pin.update');
    Route::post('/settings/account/2fa/start', [SettingsController::class, 'startTwoFactor'])->name('settings.2fa.start');
    Route::post('/settings/account/2fa/confirm', [SettingsController::class, 'confirmTwoFactor'])->name('settings.2fa.confirm');
    Route::delete('/settings/account/2fa', [SettingsController::class, 'disableTwoFactor'])->middleware('password.confirm')->name('settings.2fa.disable');
    Route::delete('/settings/account/sessions', [SettingsController::class, 'revokeOtherSessions'])->middleware('password.confirm')->name('settings.sessions.revoke');
    Route::patch('/settings/financial', [SettingsController::class, 'updateFinancial'])->name('settings.financial.update');
    Route::patch('/settings/notifications', [SettingsController::class, 'updateNotifications'])->name('settings.notifications.update');
    Route::patch('/settings/appearance', [SettingsController::class, 'updateAppearance'])->name('settings.appearance.update');
});
