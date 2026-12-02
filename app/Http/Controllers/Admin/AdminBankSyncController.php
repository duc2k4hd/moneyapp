<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\BankSync\Services\GoogleSheetBankSyncService;
use App\Enums\FinancialAccountStatus;
use App\Exceptions\FinancialInvariantException;
use App\Http\Controllers\Controller;
use App\Models\BankSheetSync;
use App\Models\FinancialAccount;
use App\Services\AuditLogger;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

final class AdminBankSyncController extends Controller
{
    public function __construct(
        private readonly GoogleSheetBankSyncService $syncService,
    ) {}

    public function index(): View
    {
        $syncs = BankSheetSync::with(['user:id,name,email', 'financialAccount:id,name,account_type'])
            ->withCount('logs')
            ->orderByDesc('id')
            ->get();

        $accounts = FinancialAccount::with('user:id,name,email')
            ->where('status', FinancialAccountStatus::Active)
            ->orderBy('user_id')
            ->orderBy('name')
            ->get();

        return view('admin.bank_sync.index', [
            'pageTitle' => PageTitleHelper::format('Đồng Bộ Ngân Hàng (Google Sheet)'),
            'syncs' => $syncs,
            'accounts' => $accounts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'financial_account_id' => ['required', 'integer', 'exists:financial_accounts,id'],
            'bank_name' => ['required', 'string', 'max:80'],
            'bank_account_number' => ['required', 'string', 'max:60'],
            'spreadsheet_url' => ['required', 'string', 'max:500'],
            'daily_sync_time' => ['required', 'date_format:H:i'],
            'month_end_sync_enabled' => ['nullable', 'boolean'],
        ]);

        $account = FinancialAccount::findOrFail((int) $validated['financial_account_id']);
        $normalizedAcc = GoogleSheetBankSyncService::normalizeAccountNumber((string) $validated['bank_account_number']);

        if ($normalizedAcc === '') {
            return back()->withInput()->with('error', 'Số tài khoản ngân hàng không hợp lệ.');
        }

        // Chống chiếm đoạt số tài khoản: mỗi STK đã chuẩn hóa chỉ thuộc duy nhất 1 ví trên toàn hệ thống
        if (BankSheetSync::where('normalized_account_number', $normalizedAcc)->exists()) {
            return back()->withInput()->with('error', 'Số tài khoản ngân hàng này đã được gắn cho một ví khác trong hệ thống.');
        }

        try {
            $parsedSheet = GoogleSheetBankSyncService::parseSpreadsheetUrl((string) $validated['spreadsheet_url']);
        } catch (FinancialInvariantException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $admin = $request->user();
        $sync = BankSheetSync::create([
            'user_id' => $account->user_id,
            'financial_account_id' => $account->id,
            'created_by_admin_id' => $admin->id,
            'bank_name' => trim((string) $validated['bank_name']),
            'bank_account_number' => trim((string) $validated['bank_account_number']),
            'normalized_account_number' => $normalizedAcc,
            'spreadsheet_id' => $parsedSheet['spreadsheet_id'],
            'sheet_gid' => $parsedSheet['sheet_gid'],
            'daily_sync_time' => (string) $validated['daily_sync_time'],
            'month_end_sync_enabled' => $request->boolean('month_end_sync_enabled', true),
            'is_active' => true,
        ]);

        AuditLogger::recordForModel($admin->id, $sync, 'admin.bank_sync_created', null, [
            'user_id' => $account->user_id,
            'financial_account_id' => $account->id,
            'bank_account_number' => $sync->bank_account_number,
        ]);

        return redirect()->route('admin.bank-sync.index')
            ->with('status', "Đã gắn cấu hình đồng bộ {$sync->bank_name} ({$sync->bank_account_number}) thành công.");
    }

    public function updateSchedule(Request $request, BankSheetSync $sync): RedirectResponse
    {
        $validated = $request->validate([
            'daily_sync_time' => ['required', 'date_format:H:i'],
            'month_end_sync_enabled' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $sync->update([
            'daily_sync_time' => (string) $validated['daily_sync_time'],
            'month_end_sync_enabled' => $request->boolean('month_end_sync_enabled', false),
            'is_active' => $request->boolean('is_active', false),
        ]);

        return redirect()->route('admin.bank-sync.index')
            ->with('status', "Đã cập nhật lịch đồng bộ cho {$sync->bank_name} ({$sync->bank_account_number}).");
    }

    public function syncNow(Request $request, BankSheetSync $sync): RedirectResponse
    {
        try {
            $result = $this->syncService->sync($sync, isAutoCron: false);
        } catch (Throwable $e) {
            return redirect()->route('admin.bank-sync.index')
                ->with('error', 'Đồng bộ thất bại: '.$e->getMessage());
        }

        AuditLogger::recordForModel((int) $request->user()->id, $sync, 'admin.bank_sync_manual_run', null, $result);

        return redirect()->route('admin.bank-sync.index')
            ->with('status', "Đồng bộ xong {$sync->bank_name}: +{$result['imported']} giao dịch mới (bỏ qua {$result['skipped_duplicate']} trùng lặp, {$result['skipped_other_account']} khác STK).");
    }
}
