<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_guest_is_redirected_from_dashboard_and_security_headers_are_present(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_authenticated_pages_include_noindex_and_no_cache_headers(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_login_rate_limiting_blocks_after_five_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@moneyapp.id.vn',
            'password' => 'StrongPassword123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'WrongPassword123',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'StrongPassword123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_two_factor_challenge_and_one_time_recovery_code(): void
    {
        $secret = TotpService::generateSecret();
        $user = User::factory()->create([
            'email' => 'admin@moneyapp.id.vn',
            'password' => 'StrongPassword123',
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => ['AAAAA-BBBBB', 'CCCCC-DDDDD'],
            'two_factor_confirmed_at' => now(),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'StrongPassword123',
        ])->assertRedirect('/two-factor-challenge');

        $this->assertGuest();

        // Dùng recovery code lần 1 thành công và bị tiêu hủy
        $this->post('/two-factor-challenge', [
            'recovery_code' => 'AAAAA-BBBBB',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertSame(['CCCCC-DDDDD'], $user->fresh()->two_factor_recovery_codes);
    }

    public function test_app_pin_lock_and_unlock_flow(): void
    {
        $user = User::factory()->create([
            'pin_hash' => Hash::make('123456'),
        ]);

        $this->actingAs($user)->post('/lock-screen')->assertRedirect('/lock-screen');
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/lock-screen');

        $this->actingAs($user)->post('/unlock-screen', ['pin' => '999999'])
            ->assertSessionHasErrors('pin');

        $this->actingAs($user)->post('/unlock-screen', ['pin' => '123456'])
            ->assertRedirect('/dashboard');

        $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    public function test_protected_storage_has_no_public_symlink(): void
    {
        $this->assertDirectoryDoesNotExist(public_path('storage/protected'));
        $this->assertFileExists(storage_path('app/public/protected/.htaccess'));
    }
}
