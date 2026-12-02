<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_financial_notification_and_appearance_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/settings/financial', [
            'month_start_day' => 5,
            'allow_negative_balance' => '1',
            'low_balance_threshold_input' => '1.500.000 ₫',
        ])->assertSessionHasNoErrors();

        $this->actingAs($user)->patch('/settings/notifications', [
            'daily_reminder_enabled' => '1',
            'daily_reminder_time' => '21:30',
            'email_privacy_mode' => '1',
        ])->assertSessionHasNoErrors();

        $this->actingAs($user)->patch('/settings/appearance', [
            'ui_density' => 'compact',
            'default_landing_page' => 'daily',
            'privacy_mode' => '1',
            'sidebar_collapsed' => '1',
        ])->assertSessionHasNoErrors();

        $settings = $user->fresh()->settings;
        $this->assertSame(5, $settings->month_start_day);
        $this->assertTrue($settings->allow_negative_balance);
        $this->assertSame(1_500_000, $settings->low_balance_threshold_minor);
        $this->assertSame('21:30', $settings->daily_reminder_time);
        $this->assertSame('compact', $settings->ui_density);
        $this->assertTrue($settings->privacy_mode);
    }

    public function test_privacy_toggle_endpoint_flips_setting(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/dashboard/privacy-toggle')
            ->assertOk()
            ->assertJson(['privacy_mode' => true]);

        $this->assertTrue($user->fresh()->settings->privacy_mode);
    }

    public function test_disabling_two_factor_requires_password_confirmation(): void
    {
        $user = User::factory()->create([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingAs($user)
            ->delete('/settings/account/2fa')
            ->assertRedirect('/confirm-password');
    }
}
