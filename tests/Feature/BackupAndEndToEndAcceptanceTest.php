<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Assets\Services\AssetAndNetWorthService;
use App\Domain\Backup\Services\EncryptedBackupService;
use App\Domain\Ledger\Services\LedgerIntegrityService;
use App\Domain\Reports\Services\CashFlowService;
use App\Domain\Savings\Services\SavingsService;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\AssetType;
use App\Enums\FinancialAccountType;
use App\Enums\SavingFundType;
use App\Enums\TransactionType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupAndEndToEndAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_encrypted_backup_verifies_checksum_and_detects_tampering(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Ví chính',
            'account_type' => FinancialAccountType::Cash,
            'opening_balance_minor' => 5_000_000,
        ]);

        $backupService = app(EncryptedBackupService::class);
        $record = $backupService->createEncryptedBackup($user->id, 'local');

        $this->assertTrue($record->ledger_balanced);
        Storage::disk('local')->assertExists($record->storage_path);

        // Ciphertext không lộ plain text tên ví
        $raw = (string) Storage::disk('local')->get($record->storage_path);
        $this->assertStringNotContainsString('Ví chính', $raw);

        $verify = $backupService->verifyBackup($record);
        $this->assertTrue($verify['ok']);
        $this->assertTrue($verify['checksum_valid']);
        $this->assertSame('verified', $record->refresh()->status);

        // Giả mạo 1 byte trong file backup -> phát hiện ngay
        Storage::disk('local')->put($record->storage_path, $raw.'X');
        $tampered = $backupService->verifyBackup($record);
        $this->assertFalse($tampered['ok']);
        $this->assertFalse($tampered['checksum_valid']);
    }

    public function test_end_to_end_financial_lifecycle_preserves_all_invariants(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $accountAction = app(CreateFinancialAccountAction::class);
        $txAction = app(CreateTransactionAction::class);

        $bank = $accountAction->execute($user->id, [
            'name' => 'Vietcombank',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 0,
        ]);

        $saving = $accountAction->execute($user->id, [
            'name' => 'Tiết kiệm',
            'account_type' => FinancialAccountType::Saving,
            'opening_balance_minor' => 0,
        ]);

        // 1. Nhận lương 30tr
        $txAction->execute($user->id, [
            'type' => TransactionType::Income,
            'title' => 'Lương tháng 12',
            'amount_minor' => 30_000_000,
            'destination_account_id' => $bank->id,
            'effective_date' => '2026-12-01',
        ]);

        // 2. Chi tiêu 8tr
        $txAction->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Sinh hoạt phí',
            'amount_minor' => 8_000_000,
            'source_account_id' => $bank->id,
            'effective_date' => '2026-12-02',
        ]);

        // 3. Nạp tiết kiệm 10tr (chuyển nội bộ, không phải chi phí)
        $goal = app(SavingsService::class)->createGoal($user->id, [
            'name' => 'Quỹ dự phòng',
            'fund_type' => SavingFundType::LinkedAccount,
            'financial_account_id' => $saving->id,
            'target_amount' => 50_000_000,
        ]);
        app(SavingsService::class)->depositLinked($user->id, $goal, $bank->id, 10_000_000, '2026-12-02');

        // 4. Ghi nhận tài sản vàng 50tr
        app(AssetAndNetWorthService::class)->createAsset($user->id, [
            'name' => 'Vàng SJC',
            'asset_type' => AssetType::Gold,
            'purchase_date' => '2026-12-02',
            'purchase_price' => 50_000_000,
            'current_valuation' => 50_000_000,
        ]);

        // Kiểm chứng Cash Flow (Bank + Saving): Inflow = 30tr, Outflow = 8tr, Closing = 22tr
        $cf = app(CashFlowService::class)->analyze($user->id, '2026-12-01', '2026-12-31');
        $this->assertSame(30_000_000, $cf['total_inflow']);
        $this->assertSame(8_000_000, $cf['total_outflow']);
        $this->assertSame(22_000_000, $cf['closing_balance']);

        // Kiểm chứng Net Worth = 22tr (tiền) + 50tr (vàng) = 72tr
        $nw = app(AssetAndNetWorthService::class)->netWorthAt($user->id, '2026-12-02');
        $this->assertSame(72_000_000, $nw['net_worth']);

        // Kiểm chứng toàn vẹn Ledger 100%
        $audit = app(LedgerIntegrityService::class)->verify($user->id);
        $this->assertTrue($audit['is_balanced']);
        $this->assertEmpty($audit['projection_mismatches']);

        // Kiểm chứng lệnh backup tự động
        $this->artisan('moneyapp:backup', ['--user' => $user->id, '--disk' => 'local'])
            ->assertSuccessful();
    }

    public function test_health_endpoint_and_security_headers_work(): void
    {
        $this->get('/up')->assertOk();

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $this->artisan('moneyapp:production-check')->assertSuccessful();
    }
}
