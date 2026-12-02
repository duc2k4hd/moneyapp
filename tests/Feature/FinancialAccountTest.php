<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Accounts\Actions\UpdateFinancialAccountAction;
use App\Enums\FinancialAccountStatus;
use App\Enums\FinancialAccountType;
use App\Exceptions\StaleObjectException;
use App\Models\FinancialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_view_update_archive_and_restore_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/accounts', [
            'name' => 'Vietcombank Chính',
            'account_type' => FinancialAccountType::Bank->value,
            'institution_name' => 'Vietcombank',
            'last_four' => '6789',
            'opening_balance_input' => '20.000.000',
            'opening_date' => '2026-12-01',
            'include_in_available_cash' => '1',
            'include_in_net_worth' => '1',
        ])->assertRedirect();

        $account = $user->fresh()->hasMany(FinancialAccount::class)->firstOrFail();
        $this->assertSame(20_000_000, $account->currentBalanceMinor());

        // Cố tình lưu trữ khi còn tiền mà không xác nhận -> báo lỗi
        $this->actingAs($user)->post("/accounts/{$account->id}/archive", [
            'confirm_non_zero' => '0',
        ])->assertSessionHasErrors('archive');

        // Lưu trữ có xác nhận -> thành công và khôi phục lại được
        $this->actingAs($user)->post("/accounts/{$account->id}/archive", [
            'confirm_non_zero' => '1',
        ])->assertRedirect('/accounts');

        $this->assertSame(FinancialAccountStatus::Archived, $account->fresh()->status);

        $this->actingAs($user)->post("/accounts/{$account->id}/restore")
            ->assertRedirect("/accounts/{$account->id}");

        $this->assertSame(FinancialAccountStatus::Active, $account->fresh()->status);
    }

    public function test_optimistic_locking_rejects_stale_version_update(): void
    {
        $user = User::factory()->create();
        $creator = app(CreateFinancialAccountAction::class);
        $updater = app(UpdateFinancialAccountAction::class);

        $account = $creator->execute($user->id, [
            'name' => 'Ví MoMo',
            'account_type' => FinancialAccountType::Ewallet,
            'opening_balance_minor' => 500_000,
            'opening_date' => '2026-12-01',
        ]);

        // Tab 1 cập nhật thành công (version 1 -> 2)
        $updater->execute($account, ['name' => 'Ví MoMo Mới'], 1);

        // Tab 2 gửi version cũ (= 1) phải bị từ chối
        $this->expectException(StaleObjectException::class);
        $updater->execute($account, ['name' => 'Ví MoMo Tab 2'], 1);
    }

    public function test_user_cannot_access_other_users_account(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $creator = app(CreateFinancialAccountAction::class);

        $account = $creator->execute($owner->id, [
            'name' => 'Tài khoản riêng',
            'account_type' => FinancialAccountType::Cash,
            'opening_balance_minor' => 100_000,
            'opening_date' => '2026-12-01',
        ]);

        $this->actingAs($other)->get("/accounts/{$account->id}")->assertForbidden();
    }
}
