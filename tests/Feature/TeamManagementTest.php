<?php

declare(strict_types=1);

namespace Tests\Feature;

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
}
