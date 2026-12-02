<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Attachments\Services\AttachmentService;
use App\Domain\DataTransfer\Services\CsvImportExportService;
use App\Domain\Ledger\Services\LedgerIntegrityService;
use App\Domain\Reconciliation\Services\ReconciliationService;
use App\Enums\FinancialAccountType;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DataTransferReconciliationAndAttachmentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_import_detects_duplicates_and_export_prevents_csv_injection(): void
    {
        $user = User::factory()->create();
        $bank = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Vietcombank',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 10_000_000,
        ]);

        $csv = "date,type,amount,title\n"
            ."2026-12-01,expense,250000,Cà phê sáng\n"
            ."2026-12-01,expense,250000,Cà phê sáng\n"
            ."2026-12-02,income,5000000,=SUM(A1:A2)\n";

        $service = app(CsvImportExportService::class);
        $batch = $service->parseCsvPreview($user->id, $bank->id, 'sao-ke.csv', $csv);

        $this->assertSame(3, $batch->total_rows);
        $this->assertSame(1, $batch->duplicate_rows);

        $committed = $service->commitBatch($user->id, $batch);
        $this->assertSame('imported', $committed->status);
        $this->assertSame(2, $committed->imported_rows);

        $this->assertSame(2, Transaction::where('user_id', $user->id)->count());

        $exported = $service->exportTransactionsCsv($user->id);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $exported);
        $this->assertStringContainsString("'=SUM(A1:A2)", $exported);

        $audit = app(LedgerIntegrityService::class)->verify($user->id);
        $this->assertTrue($audit['is_balanced']);
        $this->assertEmpty($audit['projection_mismatches']);
    }

    public function test_reconciliation_detects_mismatch_and_creates_balanced_adjustment(): void
    {
        $user = User::factory()->create();
        $cash = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Tiền mặt',
            'account_type' => FinancialAccountType::Cash,
            'opening_balance_minor' => 5_000_000,
        ]);

        $service = app(ReconciliationService::class);

        // Thực tế còn 4.700.000đ -> thiếu 300.000đ, tự động tạo bút toán điều chỉnh
        $rec = $service->reconcile($user->id, $cash->id, '2026-12-02', 4_700_000, true, 'Hao hụt tiền lẻ');

        $this->assertSame('adjusted', $rec->status);
        $this->assertSame(-300_000, $rec->difference_minor);
        $this->assertNotNull($rec->adjustment_transaction_id);

        // Đối soát lại lần 2 -> khớp hoàn toàn
        $rec2 = $service->reconcile($user->id, $cash->id, '2026-12-02', 4_700_000, false);
        $this->assertSame('matched', $rec2->status);
        $this->assertSame(0, $rec2->difference_minor);

        $audit = app(LedgerIntegrityService::class)->verify($user->id);
        $this->assertTrue($audit['is_balanced']);
        $this->assertEmpty($audit['projection_mismatches']);
    }

    public function test_protected_attachment_requires_owner_authentication(): void
    {
        Storage::fake('protected_media');

        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $file = UploadedFile::fake()->create('hoa-don.pdf', 120, 'application/pdf');
        $attachment = app(AttachmentService::class)->store($owner->id, $file);

        Storage::disk('protected_media')->assertExists($attachment->storage_path);

        // Khách chưa đăng nhập bị chuyển về login
        $this->get(route('attachments.show', $attachment))
            ->assertRedirect(route('login'));

        // Người dùng khác bị chặn 403
        $this->actingAs($otherUser)
            ->get(route('attachments.show', $attachment))
            ->assertForbidden();

        // Chủ sở hữu xem được tệp với header bảo mật
        $this->actingAs($owner)
            ->get(route('attachments.show', $attachment))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_phase_11_pages_render_successfully(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('data-transfer.index'))->assertOk()->assertSee('Nhập & Xuất Dữ Liệu');
        $this->actingAs($user)->get(route('reconciliations.index'))->assertOk()->assertSee('Đối Soát Số Dư');
        $this->actingAs($user)->get(route('attachments.index'))->assertOk()->assertSee('Kho Chứng Từ');
    }
}
