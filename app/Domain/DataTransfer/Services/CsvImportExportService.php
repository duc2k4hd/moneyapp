<?php

declare(strict_types=1);

namespace App\Domain\DataTransfer\Services;

use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\TransactionType;
use App\Exceptions\FinancialInvariantException;
use App\Models\FinancialAccount;
use App\Models\ImportBatch;
use App\Models\ImportRow;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Throwable;

final class CsvImportExportService
{
    public function __construct(
        private readonly CreateTransactionAction $createTransaction,
    ) {}

    public function parseCsvPreview(int $userId, int $financialAccountId, string $filename, string $csvContent): ImportBatch
    {
        FinancialAccount::where('user_id', $userId)->findOrFail($financialAccountId);

        // Loại bỏ UTF-8 BOM nếu có
        $cleanContent = preg_replace('/^\xEF\xBB\xBF/', '', $csvContent) ?? $csvContent;
        $lines = preg_split('/\r\n|\r|\n/', trim($cleanContent)) ?: [];

        if (count($lines) < 2) {
            throw new FinancialInvariantException('File CSV phải có dòng tiêu đề và ít nhất 1 dòng dữ liệu.');
        }

        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv($lines[0]));

        return DB::transaction(function () use ($userId, $financialAccountId, $filename, $lines, $headers): ImportBatch {
            $batch = ImportBatch::create([
                'user_id' => $userId,
                'financial_account_id' => $financialAccountId,
                'filename' => $filename,
                'status' => 'preview',
                'total_rows' => 0,
                'imported_rows' => 0,
                'duplicate_rows' => 0,
            ]);

            $total = 0;
            $duplicates = 0;
            $seenFingerprints = [];

            for ($i = 1; $i < count($lines); $i++) {
                $rawLine = trim($lines[$i]);
                if ($rawLine === '') {
                    continue;
                }

                $cols = str_getcsv($rawLine);
                $rowMap = [];
                foreach ($headers as $idx => $key) {
                    $rowMap[$key] = trim((string) ($cols[$idx] ?? ''));
                }

                $date = $rowMap['date'] ?? $rowMap['occurred_date'] ?? $rowMap['effective_date'] ?? '';
                $typeRaw = strtolower($rowMap['type'] ?? 'expense');
                $amountRaw = preg_replace('/[^\d]/', '', (string) ($rowMap['amount'] ?? $rowMap['amount_minor'] ?? '0'));
                $amount = (int) $amountRaw;
                $title = $rowMap['title'] ?? $rowMap['description'] ?? 'Giao dịch nhập từ CSV';

                $total++;
                $type = in_array($typeRaw, ['income', 'expense'], true) ? $typeRaw : 'expense';

                $fingerprint = hash('sha256', implode('|', [
                    $userId,
                    $financialAccountId,
                    $date,
                    $type,
                    $amount,
                    mb_strtolower(trim($title)),
                ]));

                $status = 'ready';
                $error = null;

                if ($date === '' || $amount <= 0) {
                    $status = 'error';
                    $error = 'Thiếu ngày hợp lệ hoặc số tiền <= 0.';
                } else {
                    $alreadyImported = isset($seenFingerprints[$fingerprint])
                        || ImportRow::where('fingerprint', $fingerprint)->where('status', 'imported')->exists()
                        || Transaction::where('user_id', $userId)
                            ->whereDate('effective_date', $date)
                            ->where('type', $type)
                            ->where('amount_minor', $amount)
                            ->where('title', $title)
                            ->where(function ($q) use ($financialAccountId): void {
                                $q->where('source_account_id', $financialAccountId)
                                    ->orWhere('destination_account_id', $financialAccountId);
                            })
                            ->exists();

                    if ($alreadyImported) {
                        $status = 'duplicate';
                        $duplicates++;
                    }
                }

                $seenFingerprints[$fingerprint] = true;

                ImportRow::create([
                    'import_batch_id' => $batch->id,
                    'row_number' => $i,
                    'raw_payload' => $rowMap,
                    'fingerprint' => $fingerprint,
                    'occurred_date' => $date !== '' ? $date : now()->toDateString(),
                    'type' => $type,
                    'amount_minor' => max(0, $amount),
                    'title' => mb_substr($title, 0, 255),
                    'status' => $status,
                    'error_message' => $error,
                ]);
            }

            $batch->update([
                'total_rows' => $total,
                'duplicate_rows' => $duplicates,
            ]);

            return $batch->refresh();
        });
    }

    public function commitBatch(int $userId, ImportBatch $batch): ImportBatch
    {
        if ((int) $batch->user_id !== $userId) {
            throw new FinancialInvariantException('Không có quyền xác nhận lô import này.');
        }

        if ($batch->status === 'imported') {
            return $batch;
        }

        $importedCount = 0;
        $rows = $batch->rows()->where('status', 'ready')->get();

        foreach ($rows as $row) {
            try {
                $txType = $row->type === 'income' ? TransactionType::Income : TransactionType::Expense;
                $payload = [
                    'type' => $txType,
                    'title' => $row->title,
                    'amount_minor' => (int) $row->amount_minor,
                    'effective_date' => $row->occurred_date->toDateString(),
                ];

                if ($txType === TransactionType::Income) {
                    $payload['destination_account_id'] = (int) $batch->financial_account_id;
                } else {
                    $payload['source_account_id'] = (int) $batch->financial_account_id;
                }

                $tx = $this->createTransaction->execute(
                    $userId,
                    $payload,
                    "import_batch:{$batch->id}:row:{$row->row_number}"
                );

                $row->update([
                    'status' => 'imported',
                    'transaction_id' => $tx->id,
                ]);
                $importedCount++;
            } catch (Throwable $e) {
                $row->update([
                    'status' => 'error',
                    'error_message' => mb_substr($e->getMessage(), 0, 255),
                ]);
            }
        }

        $batch->update([
            'status' => 'imported',
            'imported_rows' => (int) $batch->imported_rows + $importedCount,
        ]);

        return $batch->refresh();
    }

    public function exportTransactionsCsv(int $userId, ?string $startDate = null, ?string $endDate = null): string
    {
        $query = Transaction::with(['sourceAccount', 'destinationAccount', 'category'])
            ->where('user_id', $userId)
            ->orderByDesc('effective_date')
            ->orderByDesc('id');

        if ($startDate !== null && $startDate !== '') {
            $query->whereDate('effective_date', '>=', $startDate);
        }
        if ($endDate !== null && $endDate !== '') {
            $query->whereDate('effective_date', '<=', $endDate);
        }

        $fh = fopen('php://temp', 'r+');
        if ($fh === false) {
            return '';
        }

        // UTF-8 BOM cho Excel tiếng Việt
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['date', 'type', 'title', 'amount_minor', 'source_account', 'destination_account', 'category', 'status']);

        foreach ($query->cursor() as $tx) {
            fputcsv($fh, [
                $tx->effective_date->toDateString(),
                $tx->type->value,
                $this->sanitizeCsvCell($tx->title),
                (string) $tx->amount_minor,
                $this->sanitizeCsvCell((string) ($tx->sourceAccount?->name ?? '')),
                $this->sanitizeCsvCell((string) ($tx->destinationAccount?->name ?? '')),
                $this->sanitizeCsvCell((string) ($tx->category?->name ?? '')),
                $tx->status->value,
            ]);
        }

        rewind($fh);
        $csv = stream_get_contents($fh) ?: '';
        fclose($fh);

        return $csv;
    }

    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        return $value;
    }
}
