<?php

declare(strict_types=1);

namespace App\Http\Controllers\DataTransfer;

use App\Domain\DataTransfer\Services\CsvImportExportService;
use App\Enums\FinancialAccountStatus;
use App\Exceptions\FinancialInvariantException;
use App\Http\Controllers\Controller;
use App\Models\FinancialAccount;
use App\Models\ImportBatch;
use App\Services\PageTitleHelper;
use App\Services\SystemSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

final class DataTransferController extends Controller
{
    public function __construct(
        private readonly CsvImportExportService $csvService,
    ) {}

    public function index(Request $request): View
    {
        $userId = (int) $request->user()->id;

        $batches = ImportBatch::with(['financialAccount', 'rows'])
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $accounts = FinancialAccount::where('user_id', $userId)
            ->where('status', FinancialAccountStatus::Active)
            ->orderBy('sort_order')
            ->get();

        return view('data_transfer.index', [
            'pageTitle' => PageTitleHelper::format('Nhập & Xuất Dữ Liệu'),
            'batches' => $batches,
            'accounts' => $accounts,
        ]);
    }

    public function previewImport(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'financial_account_id' => ['required', 'integer'],
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $file = $request->file('csv_file');
        $content = $file ? (string) $file->get() : '';

        try {
            $batch = $this->csvService->parseCsvPreview(
                (int) $request->user()->id,
                (int) $validated['financial_account_id'],
                $file?->getClientOriginalName() ?? 'import.csv',
                $content,
            );
        } catch (FinancialInvariantException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('data-transfer.index')
            ->with('status', "Đã phân tích lô #{$batch->id}: {$batch->total_rows} dòng ({$batch->duplicate_rows} dòng trùng).");
    }

    public function commitImport(Request $request, ImportBatch $batch): RedirectResponse
    {
        abort_if((int) $batch->user_id !== (int) $request->user()->id, 403);

        try {
            $result = $this->csvService->commitBatch((int) $request->user()->id, $batch);
        } catch (FinancialInvariantException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('data-transfer.index')
            ->with('status', "Đã ghi sổ thành công {$result->imported_rows} giao dịch từ lô #{$result->id}.");
    }

    public function exportCsv(Request $request): Response
    {
        $user = $request->user();
        $sys = app(SystemSettingsService::class)->all();
        abort_if(! $user->is_admin && ! $sys['members_can_export_csv'], 403, 'Quản trị viên đã tắt quyền xuất CSV đối với thành viên.');

        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $csv = $this->csvService->exportTransactionsCsv(
            (int) $request->user()->id,
            is_string($startDate) ? $startDate : null,
            is_string($endDate) ? $endDate : null,
        );

        $filename = 'moneyapp-transactions-'.now()->format('Ymd-His').'.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
