<?php

declare(strict_types=1);

namespace App\Http\Controllers\Attachments;

use App\Domain\Attachments\Services\AttachmentService;
use App\Exceptions\FinancialInvariantException;
use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AttachmentController extends Controller
{
    public function __construct(
        private readonly AttachmentService $attachmentService,
    ) {}

    public function index(Request $request): View
    {
        $attachments = Attachment::where('user_id', (int) $request->user()->id)
            ->orderByDesc('id')
            ->paginate(24);

        return view('attachments.index', [
            'pageTitle' => PageTitleHelper::format('Chứng Từ & Hóa Đơn'),
            'attachments' => $attachments,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'attachable_type' => ['nullable', 'string', 'max:100'],
            'attachable_id' => ['nullable', 'integer'],
        ]);

        try {
            $this->attachmentService->store(
                (int) $request->user()->id,
                $request->file('file'),
                $request->input('attachable_type'),
                $request->filled('attachable_id') ? (int) $request->input('attachable_id') : null,
            );
        } catch (FinancialInvariantException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('attachments.index')->with('status', 'Đã tải lên chứng từ vào vùng lưu trữ bảo vệ.');
    }

    public function show(Request $request, Attachment $attachment): StreamedResponse
    {
        abort_if((int) $attachment->user_id !== (int) $request->user()->id, 403);

        abort_unless(Storage::disk($attachment->disk)->exists($attachment->storage_path), 404);

        return Storage::disk($attachment->disk)->response(
            $attachment->storage_path,
            $attachment->original_name,
            [
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
