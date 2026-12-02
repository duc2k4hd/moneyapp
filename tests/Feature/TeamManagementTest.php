<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Admin\Services\AdminTeamOverviewService;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\FinancialAccountType;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_member_and_non_admin_is_forbidden(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Thành Viên A',
                'email' => 'member-a@moneyapp.id.vn',
                'password' => 'MemberPass2026',
            ])
            ->assertRedirect(route('admin.users.index'));

        $member = User::where('email', 'member-a@moneyapp.id.vn')->firstOrFail();
        $this->assertFalse($member->is_admin);
        $this->assertTrue($member->is_active);
        $this->assertSame($admin->id, $member->managed_by_admin_id);
        $this->assertGreaterThan(0, Category::where('user_id', $member->id)->count());

        // Thành viên thường bị chặn 403 khi vào khu vực quản trị
        $this->actingAs($member)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_locked_member_is_forced_to_logout_immediately(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $member = User::factory()->create(['is_admin' => false, 'is_active' => true]);

        $this->actingAs($admin)
            ->post(route('admin.users.toggle-status', $member))
            ->assertRedirect();

        $this->assertFalse($member->refresh()->is_active);

        $this->actingAs($member)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_impersonate_member_and_return_to_admin(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $member = User::factory()->create(['is_admin' => false, 'is_active' => true, 'name' => 'Nhân Viên B']);

        $this->actingAs($admin)
            ->post(route('admin.users.impersonate', $member))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($member);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Chế độ Giám Sát Admin')
            ->assertSee('Nhân Viên B');

        $this->post(route('admin.leave-impersonation'))
            ->assertRedirect(route('admin.users.index'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_can_view_daily_weekly_monthly_team_reports_and_member_activity(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true, 'name' => 'Sếp Tổng']);
        $member = User::factory()->create(['is_admin' => false, 'is_active' => true, 'name' => 'Nhân Viên C']);

        $wallet = app(CreateFinancialAccountAction::class)->execute($member->id, [
            'name' => 'Ví Nhân Viên C',
            'account_type' => FinancialAccountType::Cash,
            'opening_balance_minor' => 5_000_000,
        ]);

        app(CreateTransactionAction::class)->execute($member->id, [
            'type' => TransactionType::Expense,
            'title' => 'Tiếp khách dự án X',
            'amount_minor' => 1_200_000,
            'source_account_id' => $wallet->id,
            'effective_date' => '2026-12-02',
        ]);

        $service = app(AdminTeamOverviewService::class);

        $day = $service->summary('day', '2026-12-02');
        $this->assertSame(1_200_000, $day['totals']['expense']);
        $this->assertSame(1, $day['totals']['tx_count']);

        $week = $service->summary('week', '2026-12-02');
        $this->assertSame(1_200_000, $week['totals']['expense']);

        $month = $service->summary('month', '2026-12-02');
        $this->assertSame(1_200_000, $month['totals']['expense']);

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['period' => 'day', 'date' => '2026-12-02']))
            ->assertOk()
            ->assertSee('Nhân Viên C')
            ->assertSee('Tiếp khách dự án X');

        // Thành viên thường bị chặn 403
        $this->actingAs($member)
            ->get(route('admin.reports.index'))
            ->assertForbidden();
    }
}
