<?php

declare(strict_types=1);

namespace App\Domain\Attachments\Services;

use App\Exceptions\FinancialInvariantException;
use App\Models\Attachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class AttachmentService
{
    /** @var array<int, string> */
    private const array ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/pdf',
    ];

    private const int MAX_BYTES = 10_485_760; // 10MB

    public function store(
        int $userId,
        UploadedFile $file,
        ?string $attachableType = null,
        ?int $attachableId = null
    ): Attachment {
        $mime = (string) ($file->getMimeType() ?: $file->getClientMimeType());
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new FinancialInvariantException('Định dạng chứng từ không được hỗ trợ (chỉ chấp nhận JPEG, PNG, WEBP, PDF).');
        }

        $size = (int) $file->getSize();
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new FinancialInvariantException('Dung lượng chứng từ phải từ 1 byte đến tối đa 10MB.');
        }

        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            default => 'bin',
        };

        $subDir = 'receipts/'.now()->format('Y/m');
        $filename = Str::uuid()->toString().'.'.$ext;
        $disk = 'protected_media';

        $storedPath = $file->storeAs($subDir, $filename, ['disk' => $disk]);
        if ($storedPath === false) {
            throw new FinancialInvariantException('Không thể lưu tệp chứng từ vào kho bảo vệ.');
        }

        $sha256 = hash_file('sha256', $file->getRealPath() ?: Storage::disk($disk)->path($storedPath)) ?: '';

        return Attachment::create([
            'user_id' => $userId,
            'attachable_type' => $attachableType,
            'attachable_id' => $attachableId,
            'disk' => $disk,
            'storage_path' => $storedPath,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $mime,
            'size_bytes' => $size,
            'sha256' => $sha256,
        ]);
    }
}
