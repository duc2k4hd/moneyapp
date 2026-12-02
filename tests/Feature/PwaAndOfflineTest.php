<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaAndOfflineTest extends TestCase
{
    use RefreshDatabase;

    public function test_pwa_manifest_and_service_worker_files_exist_and_are_safe(): void
    {
        $manifestPath = public_path('manifest.webmanifest');
        $swPath = public_path('sw.js');

        $this->assertFileExists($manifestPath);
        $this->assertFileExists($swPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertSame('/dashboard', $manifest['start_url']);
        $this->assertSame('standalone', $manifest['display']);

        $swContent = (string) file_get_contents($swPath);
        $this->assertStringContainsString("'/assets/build/'", $swContent);
        $this->assertStringContainsString("'/offline'", $swContent);
    }

    public function test_offline_page_is_accessible_with_noindex_header(): void
    {
        $this->get(route('offline'))
            ->assertOk()
            ->assertSee('Không có kết nối mạng')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function test_authenticated_layout_links_pwa_manifest(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('rel="manifest" href="/manifest.webmanifest"', false);
    }
}
