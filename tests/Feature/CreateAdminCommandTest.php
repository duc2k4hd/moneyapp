<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_single_admin_user_and_prevents_second_admin(): void
    {
        $this->artisan('moneyapp:create-admin', [
            '--name' => 'Admin Money App',
            '--email' => 'admin@moneyapp.id.vn',
            '--password' => 'SuperSecurePass123',
        ])->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@moneyapp.id.vn',
            'is_admin' => true,
        ]);

        $this->assertDatabaseCount('user_settings', 1);

        // Chặn tạo admin thứ hai
        $this->artisan('moneyapp:create-admin', [
            '--name' => 'Second Admin',
            '--email' => 'second@moneyapp.id.vn',
            '--password' => 'SuperSecurePass123',
        ])->assertExitCode(1);

        $this->assertSame(1, User::count());
    }
}
