<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\FinancialAccountType;
use App\Enums\TransactionType;
use App\Models\User;
use App\Services\SystemSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminSystemSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        $testFile = storage_path('framework/testing/system_settings_test.json');
        if (is_file($testFile)) {
            @unlink($testFile);
        }
        SystemSettingsService::flushMemory();
        parent::tearDown();
    }

    public function test_installed_favicon_exists_and_renders_in_layouts(): void
    {
        $this->assertFileExists(public_path('assets/branding/favicon.png'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('/assets/branding/favicon.png');

        $user = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('/assets/branding/favicon.png');
    }

    public function test_only_admin_can_update_system_settings_and_enforce_member_policies(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $member = User::factory()->create(['is_admin' => false, 'is_active' => true]);

        $this->actingAs($member)->get(route('admin.settings.index'))->assertForbidden();

        $uploadedFavicon = UploadedFile::fake()->image('new-fav.png', 64, 64);

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'brand_name' => 'Nobi Team Money',
                'tagline' => 'Quản lý tài chính nội bộ',
                'primary_color' => '#1D4ED8',
                'system_notice' => 'Chốt sổ cuối tháng trước 22h!',
                'favicon_file' => $uploadedFavicon,
                'members_can_edit_transactions' => '0',
                'members_can_export_csv' => '0',
            ])
            ->assertRedirect(route('admin.settings.index'));

        $sys = app(SystemSettingsService::class)->all();
        $createdPath = public_path(ltrim($sys['favicon_path'], '/'));
        $this->assertFileExists($createdPath);

        try {
            // Giao diện hiển thị tên thương hiệu mới & banner thông báo toàn hệ thống
            $this->actingAs($member)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Nobi Team Money')
                ->assertSee('Chốt sổ cuối tháng trước 22h!');

            // Khi Admin tắt quyền xuất CSV -> thành viên bị 403
            $this->actingAs($member)->get(route('data-transfer.export.csv'))->assertForbidden();
            $this->actingAs($admin)->get(route('data-transfer.export.csv'))->assertOk();

            // Khi Admin tắt quyền sửa giao dịch -> thành viên bị chặn sửa giao dịch của mình
            $wallet = app(CreateFinancialAccountAction::class)->execute($member->id, [
                'name' => 'Ví Thành Viên',
                'account_type' => FinancialAccountType::Cash,
                'opening_balance_minor' => 1_000_000,
            ]);
            $tx = app(CreateTransactionAction::class)->execute($member->id, [
                'type' => TransactionType::Expense,
                'title' => 'Chi phí mẫu',
                'amount_minor' => 50_000,
                'source_account_id' => $wallet->id,
                'effective_date' => '2026-12-02',
            ]);

            $this->actingAs($member)
                ->patch(route('transactions.update', $tx), ['title' => 'Đổi tên'])
                ->assertSessionHas('error');
        } finally {
            if (is_file($createdPath) && basename($createdPath) !== 'favicon.png') {
                @unlink($createdPath);
            }
        }
    }
}
