<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class SystemSettingsService
{
    private const string CACHE_KEY = 'moneyapp.system_settings.v1';

    private static ?array $memoized = null;

    /**
     * @return array{
     *     brand_name: string,
     *     tagline: string,
     *     favicon_path: string,
     *     favicon_version: int,
     *     logo_path: string|null,
     *     primary_color: string,
     *     system_notice: string|null,
     *     members_can_edit_transactions: bool,
     *     members_can_export_csv: bool
     * }
     */
    public function all(): array
    {
        if (self::$memoized !== null && ! app()->runningUnitTests()) {
            return self::$memoized;
        }

        $defaults = [
            'brand_name' => (string) config('moneyapp.brand_name', 'Money App'),
            'tagline' => 'Quản Lý Chi Tiêu & Dòng Tiền Cá Nhân',
            'favicon_path' => is_file(public_path('assets/branding/favicon.png'))
                ? '/assets/branding/favicon.png'
                : '/assets/icons/moneyapp-icon.svg',
            'favicon_version' => 1,
            'logo_path' => is_file(public_path('assets/branding/favicon.png'))
                ? '/assets/branding/favicon.png'
                : null,
            'primary_color' => '#2563EB',
            'system_notice' => null,
            'members_can_edit_transactions' => true,
            'members_can_export_csv' => true,
        ];

        $load = function () use ($defaults): array {
            $path = $this->storageFilePath();
            if (! is_file($path)) {
                return $defaults;
            }

            $raw = file_get_contents($path);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (! is_array($decoded)) {
                return $defaults;
            }

            return array_merge($defaults, $decoded);
        };

        $resolved = app()->runningUnitTests()
            ? $load()
            : Cache::rememberForever(self::CACHE_KEY, $load);

        self::$memoized = $resolved;

        return $resolved;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(array $attributes): array
    {
        $current = $this->all();

        $next = [
            'brand_name' => trim((string) ($attributes['brand_name'] ?? $current['brand_name'])) ?: 'Money App',
            'tagline' => trim((string) ($attributes['tagline'] ?? $current['tagline'])) ?: 'Quản Lý Chi Tiêu & Dòng Tiền Cá Nhân',
            'favicon_path' => (string) ($attributes['favicon_path'] ?? $current['favicon_path']),
            'favicon_version' => (int) ($attributes['favicon_version'] ?? $current['favicon_version']),
            'logo_path' => array_key_exists('logo_path', $attributes) ? $attributes['logo_path'] : $current['logo_path'],
            'primary_color' => $this->sanitizeHexColor((string) ($attributes['primary_color'] ?? $current['primary_color'])),
            'system_notice' => isset($attributes['system_notice']) && trim((string) $attributes['system_notice']) !== ''
                ? trim((string) $attributes['system_notice'])
                : null,
            'members_can_edit_transactions' => (bool) ($attributes['members_can_edit_transactions'] ?? $current['members_can_edit_transactions']),
            'members_can_export_csv' => (bool) ($attributes['members_can_export_csv'] ?? $current['members_can_export_csv']),
        ];

        $path = $this->storageFilePath();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($path, json_encode($next, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->syncManifest($next);

        self::$memoized = $next;
        Cache::forget(self::CACHE_KEY);

        return $next;
    }

    public function storeBrandingFile(UploadedFile $file, string $prefix = 'favicon'): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: match ($file->getMimeType()) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
            'image/x-icon', 'image/vnd.microsoft.icon' => 'ico',
            default => 'png',
        });

        if (! in_array($ext, ['png', 'ico', 'webp', 'svg', 'jpg', 'jpeg'], true)) {
            $ext = 'png';
        }

        $dir = public_path('assets/branding');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = $prefix.'-'.Str::random(8).'.'.$ext;
        $file->move($dir, $filename);

        return '/assets/branding/'.$filename;
    }

    public static function flushMemory(): void
    {
        self::$memoized = null;
        Cache::forget(self::CACHE_KEY);
    }

    private function storageFilePath(): string
    {
        return app()->runningUnitTests()
            ? storage_path('framework/testing/system_settings_test.json')
            : storage_path('app/system_settings.json');
    }

    private function sanitizeHexColor(string $hex): string
    {
        return preg_match('/^#[0-9A-Fa-f]{6}$/', $hex) ? strtoupper($hex) : '#2563EB';
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function syncManifest(array $settings): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $manifestPath = public_path('manifest.webmanifest');
        $iconSrc = (string) ($settings['favicon_path'] ?? '/assets/icons/moneyapp-icon.svg');
        $iconType = str_ends_with(strtolower($iconSrc), '.svg') ? 'image/svg+xml' : 'image/png';

        $manifest = [
            'name' => $settings['brand_name'].' — Quản Lý Chi Tiêu & Dòng Tiền',
            'short_name' => $settings['brand_name'],
            'description' => $settings['tagline'],
            'lang' => 'vi',
            'start_url' => '/dashboard',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'background_color' => '#FFFFFF',
            'theme_color' => $settings['primary_color'],
            'icons' => [
                [
                    'src' => $iconSrc,
                    'sizes' => $iconType === 'image/svg+xml' ? 'any' : '512x512',
                    'type' => $iconType,
                    'purpose' => 'any maskable',
                ],
            ],
        ];

        file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
