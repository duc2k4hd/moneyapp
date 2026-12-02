<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\BankSync\Services\GoogleSheetBankSyncService;
use App\Domain\Categories\Services\DefaultCategoriesService;
use App\Domain\Ledger\Services\LedgerIntegrityService;
use App\Enums\CategoryType;
use App\Enums\FinancialAccountType;
use App\Enums\TransactionType;
use App\Models\BankSheetSync;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleSheetBankSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_syncs_sepay_sheet_append_only_deduplicates_by_ref_and_filters_by_account(): void
    {
        $user = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        app(DefaultCategoriesService::class)->ensureSeededForUser($user->id);

        $mbBank = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'MBBank Đức',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 1_000_000,
        ]);

        $sync = BankSheetSync::create([
            'user_id' => $user->id,
            'financial_account_id' => $mbBank->id,
            'created_by_admin_id' => $user->id,
            'bank_name' => 'MBBank',
            'bank_account_number' => '0000000552004',
            'normalized_account_number' => GoogleSheetBankSyncService::normalizeAccountNumber('0000000552004'),
            'spreadsheet_id' => '1o2BsZUNIfQOIwpOjZYzo6UToMwKYIwFqHsAnGs1urGU',
            'sheet_gid' => '0',
            'daily_sync_time' => '23:00',
            'month_end_sync_enabled' => true,
            'is_active' => true,
        ]);

        $csvFirst = "Ngân hàng,Ngày giao dịch,Số tài khoản,Tài khoản phụ,Code TT,Nội dung thanh toán,Loại,Số tiền,Mã tham chiếu,Lũy kế\n"
            ."MBBank,2026-12-01 09:27:00,0000000552004,,,Mua cà phê sáng,Tiền ra,40000,FT25186904244959,960000\n"
            ."MBBank,2026-12-01 12:00:00,552004,,,Khách chuyển khoản,Tiền vào,500000,FT25186904244960,1460000\n"
            ."MBBank,2026-12-01 13:00:00,999999999999,,,Tài khoản người khác,Tiền ra,999000,FT999999999,0\n";

        $csvSecond = "Ngân hàng,Ngày giao dịch,Số tài khoản,Tài khoản phụ,Code TT,Nội dung thanh toán,Loại,Số tiền,Mã tham chiếu,Lũy kế\n"
            ."MBBank,2026-12-01 12:00:00,552004,,,Khách chuyển khoản,Tiền vào,500000,FT25186904244960,1460000\n"
            ."MBBank,2026-12-02 08:15:00,0000000552004,,,Ăn sáng phở,Tiền ra,60000,FT25186904244961,1400000\n";

        Http::fake([
            'docs.google.com/*' => Http::sequence()
                ->push($csvFirst, 200)
                ->push($csvSecond, 200),
        ]);

        $service = app(GoogleSheetBankSyncService::class);
        $res1 = $service->sync($sync);

        $this->assertSame(2, $res1['imported']);
        $this->assertSame(1, $res1['skipped_other_account']);
        $this->assertSame(0, $res1['skipped_duplicate']);

        // Kiểm tra phân loại Thu / Chi & cân bằng sổ cái
        $expense = Transaction::where('user_id', $user->id)->where('type', TransactionType::Expense)->firstOrFail();
        $income = Transaction::where('user_id', $user->id)->where('type', TransactionType::Income)->firstOrFail();
        $this->assertSame(40_000, $expense->amount_minor);
        $this->assertSame(500_000, $income->amount_minor);

        // Người dùng xóa 1 dòng cũ trên Sheet cho nhẹ và thêm 1 dòng mới -> DB KHÔNG xóa dòng cũ, KHÔNG ghi đúp dòng cũ
        $res2 = $service->sync($sync->refresh());
        $this->assertSame(1, $res2['imported']);
        $this->assertSame(1, $res2['skipped_duplicate']);
        $this->assertSame(3, Transaction::where('user_id', $user->id)->count());

        // Chủ tài khoản chỉnh sửa giao dịch đã đồng bộ -> Ledger vẫn cân bằng & không tạo lại bản sao khi sync tiếp
        $foodCat = Category::where('user_id', $user->id)->where('type', CategoryType::Expense)->firstOrFail();
        $this->actingAs($user)
            ->patch(route('transactions.update', $expense), [
                'title' => 'Cà phê Highlands',
                'category_id' => $foodCat->id,
                'notes' => 'Đã phân loại xong',
            ])
            ->assertRedirect();

        $this->assertSame('Cà phê Highlands', $expense->refresh()->title);

        $audit = app(LedgerIntegrityService::class)->verify($user->id);
        $this->assertTrue($audit['is_balanced']);
        $this->assertEmpty($audit['projection_mismatches']);
    }

    public function test_prevents_non_admin_access_and_blocks_duplicate_bank_account_ownership(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $memberA = User::factory()->create(['is_admin' => false, 'is_active' => true]);
        $memberB = User::factory()->create(['is_admin' => false, 'is_active' => true]);

        $accA = app(CreateFinancialAccountAction::class)->execute($memberA->id, [
            'name' => 'MB A',
            'account_type' => FinancialAccountType::Bank,
        ]);
        $accB = app(CreateFinancialAccountAction::class)->execute($memberB->id, [
            'name' => 'MB B',
            'account_type' => FinancialAccountType::Bank,
        ]);

        // Thành viên thường tuyệt đối không vào được khu vực gắn STK/Sheet
        $this->actingAs($memberB)->get(route('admin.bank-sync.index'))->assertForbidden();

        // Admin gắn STK 0000000552004 cho memberA thành công
        $this->actingAs($admin)
            ->post(route('admin.bank-sync.store'), [
                'financial_account_id' => $accA->id,
                'bank_name' => 'MBBank',
                'bank_account_number' => '0000000552004',
                'spreadsheet_url' => 'https://docs.google.com/spreadsheets/d/1o2BsZUNIfQOIwpOjZYzo6UToMwKYIwFqHsAnGs1urGU/edit?usp=sharing',
                'daily_sync_time' => '23:00',
            ])
            ->assertRedirect(route('admin.bank-sync.index'));

        // Cố gắn lại cùng STK (kể cả bỏ số 0 đầu: 552004) cho memberB -> BỊ CHẶN!
        $this->actingAs($admin)
            ->post(route('admin.bank-sync.store'), [
                'financial_account_id' => $accB->id,
                'bank_name' => 'MBBank',
                'bank_account_number' => '552004',
                'spreadsheet_url' => 'https://docs.google.com/spreadsheets/d/1o2BsZUNIfQOIwpOjZYzo6UToMwKYIwFqHsAnGs1urGU/edit?usp=sharing',
                'daily_sync_time' => '23:00',
            ])
            ->assertSessionHas('error');

        $this->assertSame(1, BankSheetSync::count());
    }

    public function test_auto_sync_schedule_runs_once_daily_and_from_22h_on_month_end(): void
    {
        $user = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $acc = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'MB',
            'account_type' => FinancialAccountType::Bank,
        ]);

        $sync = BankSheetSync::create([
            'user_id' => $user->id,
            'financial_account_id' => $acc->id,
            'bank_name' => 'MBBank',
            'bank_account_number' => '552004',
            'normalized_account_number' => '552004',
            'spreadsheet_id' => '1o2BsZUNIfQOIwpOjZYzo6UToMwKYIwFqHsAnGs1urGU',
            'daily_sync_time' => '23:00',
            'month_end_sync_enabled' => true,
            'is_active' => true,
        ]);

        $service = app(GoogleSheetBankSyncService::class);

        // Ngày thường 15/12 lúc 21:00 -> chưa tới 23:00 => false
        $this->assertFalse($service->shouldRunAutoSync($sync, CarbonImmutable::parse('2026-12-15 21:00:00', 'Asia/Ho_Chi_Minh')));

        // Ngày thường 15/12 lúc 23:05 -> chạy 1 lần => true
        $this->assertTrue($service->shouldRunAutoSync($sync, CarbonImmutable::parse('2026-12-15 23:05:00', 'Asia/Ho_Chi_Minh')));

        // Đánh dấu đã chạy hôm 15/12 -> 23:30 cùng ngày => false
        $sync->update(['last_auto_sync_date' => '2026-12-15']);
        $this->assertFalse($service->shouldRunAutoSync($sync->refresh(), CarbonImmutable::parse('2026-12-15 23:30:00', 'Asia/Ho_Chi_Minh')));

        // Ngày cuối tháng 31/12 lúc 22:00 -> tự động chạy chốt sổ => true
        $this->assertTrue($service->shouldRunAutoSync($sync->refresh(), CarbonImmutable::parse('2026-12-31 22:00:00', 'Asia/Ho_Chi_Minh')));
    }
}
