<?php

declare(strict_types=1);

namespace App\Domain\BankSync\Services;

use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\TransactionType;
use App\Exceptions\FinancialInvariantException;
use App\Models\BankSheetSync;
use App\Models\BankSheetSyncLog;
use App\Services\DateBoundaryHelper;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

final class GoogleSheetBankSyncService
{
    public function __construct(
        private readonly CreateTransactionAction $createTransaction,
    ) {}

    public static function normalizeAccountNumber(string $raw): string
    {
        $clean = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', trim($raw)));
        if ($clean === '') {
            return '';
        }

        if (ctype_digit($clean)) {
            $trimmed = ltrim($clean, '0');

            return $trimmed === '' ? '0' : $trimmed;
        }

        return $clean;
    }

    /**
     * @return array{spreadsheet_id: string, sheet_gid: string}
     */
    public static function parseSpreadsheetUrl(string $urlOrId): array
    {
        $input = trim($urlOrId);
        $gid = '0';

        if (preg_match('/[?&#]gid=(\d+)/', $input, $m)) {
            $gid = $m[1];
        }

        if (preg_match('#/spreadsheets/d/([A-Za-z0-9\-_]+)#', $input, $m)) {
            return ['spreadsheet_id' => $m[1], 'sheet_gid' => $gid];
        }

        if (preg_match('/^[A-Za-z0-9\-_]{20,}$/', $input)) {
            return ['spreadsheet_id' => $input, 'sheet_gid' => $gid];
        }

        throw new FinancialInvariantException('Đường dẫn hoặc ID Google Sheet không hợp lệ.');
    }

    public function shouldRunAutoSync(BankSheetSync $sync, ?CarbonImmutable $now = null): bool
    {
        if (! $sync->is_active) {
            return false;
        }

        $tz = (string) config('moneyapp.timezone', 'Asia/Ho_Chi_Minh');
        $current = ($now ?? DateBoundaryHelper::now())->setTimezone($tz);
        $currentHm = $current->format('H:i');
        $todayStr = $current->toDateString();

        // Riêng ngày cuối tháng: từ 22:00 trở đi tự động đồng bộ định kỳ để chốt sổ không sót giao dịch
        if ($sync->month_end_sync_enabled && $current->isLastOfMonth() && $currentHm >= '22:00') {
            if ($sync->last_synced_at === null) {
                return true;
            }

            return $sync->last_synced_at->diffInMinutes($current) >= 14;
        }

        // Ngày thường: đúng 1 lần/ngày khi tới giờ daily_sync_time cấu hình trong Admin
        if ($sync->last_auto_sync_date?->toDateString() === $todayStr) {
            return false;
        }

        return $currentHm >= $sync->daily_sync_time;
    }

    /**
     * Đồng bộ an toàn theo nguyên tắc Append-Only:
     * - Chỉ thêm mới, tuyệt đối không xóa/sửa giao dịch cũ nếu người dùng xóa bớt dòng trên Sheet.
     * - Bắt trùng tuyệt đối theo Mã tham chiếu (reference_code) + fingerprint SHA-256.
     * - Khớp chính xác số tài khoản đã gắn cho ví.
     * - Lọc theo mốc thời gian mới nhất (kèm cửa sổ đệm 24h để không sót giao dịch sát nửa đêm).
     *
     * @return array{imported: int, skipped_duplicate: int, skipped_other_account: int, skipped_older: int, total_rows: int}
     */
    public function sync(BankSheetSync $sync, bool $isAutoCron = false): array
    {
        $tz = (string) config('moneyapp.timezone', 'Asia/Ho_Chi_Minh');
        $now = DateBoundaryHelper::now()->setTimezone($tz);

        try {
            $response = Http::timeout(25)->get($sync->csvExportUrl());
            if (! $response->successful()) {
                throw new FinancialInvariantException("Không thể tải Google Sheet (HTTP {$response->status()}). Kiểm tra quyền xem liên kết của bảng tính.");
            }

            $csvBody = $response->body();
            if (str_contains(strtolower(substr($csvBody, 0, 200)), '<html')) {
                throw new FinancialInvariantException('Google Sheet đang yêu cầu đăng nhập (trả về trang HTML). Hãy bật quyền "Bất kỳ ai có liên kết đều có thể xem".');
            }

            $parsedRows = $this->parseSePayCsv($csvBody, $tz);
        } catch (Throwable $e) {
            $sync->update([
                'last_synced_at' => now(),
                'last_sync_status' => 'error',
                'last_sync_message' => mb_substr($e->getMessage(), 0, 500),
            ]);

            throw $e;
        }

        // Sắp xếp tăng dần theo thời gian giao dịch để ghi sổ theo đúng thứ tự
        usort($parsedRows, fn (array $a, array $b) => $a['transaction_at'] <=> $b['transaction_at']);

        // Mốc thời gian đệm an toàn: lùi 24h từ giao dịch mới nhất đã đồng bộ
        $cutoffAt = $sync->last_synced_tx_at !== null
            ? CarbonImmutable::instance($sync->last_synced_tx_at)->setTimezone($tz)->subDay()
            : null;

        $imported = 0;
        $skippedDuplicate = 0;
        $skippedOtherAccount = 0;
        $skippedOlder = 0;
        $maxTxAt = $sync->last_synced_tx_at !== null
            ? CarbonImmutable::instance($sync->last_synced_tx_at)->setTimezone($tz)
            : null;

        // Tải sẵn toàn bộ reference_code & fingerprint đã đồng bộ của cấu hình này (tránh query lặp từng dòng)
        $existingRefs = BankSheetSyncLog::where('bank_sheet_sync_id', $sync->id)
            ->whereNotNull('reference_code')
            ->pluck('reference_code')
            ->flip()
            ->all();

        $existingFingerprints = BankSheetSyncLog::where('bank_sheet_sync_id', $sync->id)
            ->pluck('fingerprint')
            ->flip()
            ->all();

        foreach ($parsedRows as $row) {
            if ($row['normalized_account'] !== $sync->normalized_account_number) {
                $skippedOtherAccount++;

                continue;
            }

            /** @var CarbonImmutable $txAt */
            $txAt = $row['transaction_at'];

            if ($cutoffAt !== null && $txAt->lessThan($cutoffAt)) {
                $skippedOlder++;

                continue;
            }

            $ref = $row['reference_code'];
            $fingerprint = $row['fingerprint'];

            if (($ref !== null && isset($existingRefs[$ref])) || isset($existingFingerprints[$fingerprint])) {
                $skippedDuplicate++;

                continue;
            }

            try {
                DB::transaction(function () use ($sync, $row, $txAt, $ref, $fingerprint): void {
                    $isIncome = $row['direction'] === 'in';
                    $txType = $isIncome ? TransactionType::Income : TransactionType::Expense;

                    $cleanContent = trim($row['content']);
                    $titlePrefix = $isIncome ? 'Thu '.$sync->bank_name : 'Chi '.$sync->bank_name;
                    $title = $cleanContent !== ''
                        ? mb_substr($titlePrefix.': '.$cleanContent, 0, 180)
                        : $titlePrefix.($ref ? ' #'.$ref : '');

                    $payload = [
                        'type' => $txType,
                        'title' => $title,
                        'amount_minor' => $row['amount_minor'],
                        'effective_date' => $txAt->toDateString(),
                        'occurred_at' => $txAt->format('Y-m-d H:i:s'),
                        'note' => trim('Đồng bộ SePay Sheet'.($ref ? " | Mã tham chiếu: {$ref}" : '').($cleanContent !== '' ? " | {$cleanContent}" : '')),
                    ];

                    if ($isIncome) {
                        $payload['destination_account_id'] = (int) $sync->financial_account_id;
                    } else {
                        $payload['source_account_id'] = (int) $sync->financial_account_id;
                    }

                    $idempotencyKey = 'sheet_sync:'.$sync->id.':'.($ref ?? $fingerprint);
                    $tx = $this->createTransaction->execute((int) $sync->user_id, $payload, $idempotencyKey);

                    BankSheetSyncLog::create([
                        'bank_sheet_sync_id' => $sync->id,
                        'transaction_id' => $tx->id,
                        'reference_code' => $ref,
                        'fingerprint' => $fingerprint,
                        'transaction_at' => $txAt,
                        'direction' => $row['direction'],
                        'amount_minor' => $row['amount_minor'],
                        'accumulated_minor' => $row['accumulated_minor'],
                        'content' => mb_substr($cleanContent, 0, 255),
                    ]);
                });
            } catch (Throwable $e) {
                $msg = $e->getMessage();
                if (str_contains($msg, 'không đủ')) {
                    $msg .= ' Hãy vào mục Ví Tiền → Sửa ví này và tích "Cho phép số dư âm" (hoặc cập nhật số dư ban đầu) rồi bấm Đồng bộ ngay lại.';
                }

                $sync->update([
                    'last_synced_at' => now(),
                    'last_sync_status' => 'error',
                    'last_sync_message' => mb_substr($msg, 0, 500),
                ]);

                throw new FinancialInvariantException($msg, previous: $e);
            }

            if ($ref !== null) {
                $existingRefs[$ref] = true;
            }
            $existingFingerprints[$fingerprint] = true;
            $imported++;

            if ($maxTxAt === null || $txAt->greaterThan($maxTxAt)) {
                $maxTxAt = $txAt;
            }
        }

        $updateData = [
            'last_synced_at' => now(),
            'last_synced_tx_at' => $maxTxAt,
            'last_sync_status' => 'ok',
            'last_sync_message' => "Thêm mới {$imported} GD, bỏ qua {$skippedDuplicate} trùng lặp, {$skippedOtherAccount} khác STK.",
        ];

        if ($isAutoCron) {
            $updateData['last_auto_sync_date'] = $now->toDateString();
        }

        $sync->update($updateData);

        return [
            'imported' => $imported,
            'skipped_duplicate' => $skippedDuplicate,
            'skipped_other_account' => $skippedOtherAccount,
            'skipped_older' => $skippedOlder,
            'total_rows' => count($parsedRows),
        ];
    }

    /**
     * @return array<int, array{
     *     normalized_account: string,
     *     transaction_at: CarbonImmutable,
     *     direction: string,
     *     amount_minor: int,
     *     accumulated_minor: int|null,
     *     reference_code: string|null,
     *     content: string,
     *     fingerprint: string
     * }>
     */
    private function parseSePayCsv(string $csvContent, string $tz): array
    {
        $clean = preg_replace('/^\xEF\xBB\xBF/', '', $csvContent) ?? $csvContent;
        $fh = fopen('php://temp', 'r+');
        if ($fh === false) {
            return [];
        }

        fwrite($fh, $clean);
        rewind($fh);

        $header = fgetcsv($fh);
        if (! is_array($header) || $header === []) {
            fclose($fh);

            return [];
        }

        $colIndex = [];
        foreach ($header as $idx => $name) {
            $key = mb_strtolower(trim((string) $name));
            $colIndex[$key] = $idx;
        }

        $idxDate = $this->findColumn($colIndex, ['ngày giao dịch', 'ngay giao dich', 'transaction_date', 'date']);
        $idxAcc = $this->findColumn($colIndex, ['số tài khoản', 'so tai khoan', 'account_number']);
        $idxContent = $this->findColumn($colIndex, ['nội dung thanh toán', 'noi dung thanh toan', 'nội dung', 'content']);
        $idxType = $this->findColumn($colIndex, ['loại', 'loai', 'type', 'transfer_type']);
        $idxAmount = $this->findColumn($colIndex, ['số tiền', 'so tien', 'amount', 'transfer_amount']);
        $idxRef = $this->findColumn($colIndex, ['mã tham chiếu', 'ma tham chieu', 'reference_code', 'reference']);
        $idxAccu = $this->findColumn($colIndex, ['lũy kế', 'luy ke', 'accumulated']);

        if ($idxDate === null || $idxAcc === null || $idxType === null || $idxAmount === null) {
            fclose($fh);
            throw new FinancialInvariantException('Cấu trúc cột Google Sheet không khớp định dạng SePay (thiếu Ngày giao dịch / Số tài khoản / Loại / Số tiền).');
        }

        $rows = [];
        while (($cols = fgetcsv($fh)) !== false) {
            if (count($cols) < 4) {
                continue;
            }

            $rawDate = trim((string) ($cols[$idxDate] ?? ''));
            $rawAcc = trim((string) ($cols[$idxAcc] ?? ''));
            $rawType = mb_strtolower(trim((string) ($cols[$idxType] ?? '')));
            $rawAmount = (string) ($cols[$idxAmount] ?? '0');
            $rawRef = $idxRef !== null ? trim((string) ($cols[$idxRef] ?? '')) : '';
            $rawContent = $idxContent !== null ? trim((string) ($cols[$idxContent] ?? '')) : '';
            $rawAccu = $idxAccu !== null ? trim((string) ($cols[$idxAccu] ?? '')) : '';

            $amountMinor = (int) preg_replace('/[^\d]/', '', $rawAmount);
            $normAcc = self::normalizeAccountNumber($rawAcc);

            if ($rawDate === '' || $normAcc === '' || $amountMinor <= 0) {
                continue;
            }

            if (str_contains($rawType, 'vào') || str_contains($rawType, 'vao') || $rawType === 'in') {
                $direction = 'in';
            } elseif (str_contains($rawType, 'ra') || $rawType === 'out') {
                $direction = 'out';
            } else {
                continue;
            }

            try {
                $txAt = CarbonImmutable::parse($rawDate, $tz);
            } catch (Throwable) {
                continue;
            }

            $refCode = $rawRef !== '' ? mb_substr($rawRef, 0, 120) : null;
            $accumulated = $rawAccu !== '' ? (int) preg_replace('/[^\d\-]/', '', $rawAccu) : null;

            $fingerprint = hash('sha256', implode('|', [
                $normAcc,
                $txAt->format('Y-m-d H:i:s'),
                $direction,
                $amountMinor,
                $refCode ?? '',
                mb_strtolower($rawContent),
                $accumulated ?? '',
            ]));

            $rows[] = [
                'normalized_account' => $normAcc,
                'transaction_at' => $txAt,
                'direction' => $direction,
                'amount_minor' => $amountMinor,
                'accumulated_minor' => $accumulated,
                'reference_code' => $refCode,
                'content' => $rawContent,
                'fingerprint' => $fingerprint,
            ];
        }

        fclose($fh);

        return $rows;
    }

    /**
     * @param  array<string, int>  $colIndex
     * @param  array<int, string>  $candidates
     */
    private function findColumn(array $colIndex, array $candidates): ?int
    {
        foreach ($candidates as $name) {
            if (isset($colIndex[$name])) {
                return $colIndex[$name];
            }
        }

        return null;
    }
}
