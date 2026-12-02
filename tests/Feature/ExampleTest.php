<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_redirects_guest_to_login_and_user_to_dashboard(): void
    {
        $this->get('/')->assertRedirect('/login');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertRedirect('/dashboard');
    }
}
