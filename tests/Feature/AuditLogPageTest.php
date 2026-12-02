<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_page_displays_user_logs_and_supports_filtering(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        AuditLog::create([
            'user_id' => $owner->id,
            'action' => 'auth.login_success',
            'auditable_type' => User::class,
            'auditable_id' => $owner->id,
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => $other->id,
            'action' => 'other.secret_action',
            'auditable_type' => User::class,
            'auditable_id' => $other->id,
            'ip_address' => '10.0.0.1',
            'created_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('audit-logs.index', ['action' => 'auth.login']))
            ->assertOk()
            ->assertSee('auth.login_success')
            ->assertDontSee('other.secret_action');
    }
}
