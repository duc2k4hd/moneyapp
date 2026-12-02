<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\PageTitleHelper;
use App\Services\SystemSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AdminSettingsController extends Controller
{
    public function __construct(
        private readonly SystemSettingsService $systemSettings,
    ) {}

    public function index(): View
    {
        return view('admin.settings.index', [
            'pageTitle' => PageTitleHelper::format('Cài Đặt Hệ Thống'),
            'sys' => $this->systemSettings->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'brand_name' => ['required', 'string', 'max:60'],
            'tagline' => ['required', 'string', 'max:150'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'system_notice' => ['nullable', 'string', 'max:500'],
            'favicon_file' => ['nullable', 'file', 'mimes:png,ico,webp,svg,jpg,jpeg', 'max:2048'],
            'logo_file' => ['nullable', 'file', 'mimes:png,webp,svg,jpg,jpeg', 'max:4096'],
            'members_can_edit_transactions' => ['nullable', 'boolean'],
            'members_can_export_csv' => ['nullable', 'boolean'],
        ]);

        $current = $this->systemSettings->all();
        $payload = [
            'brand_name' => $validated['brand_name'],
            'tagline' => $validated['tagline'],
            'primary_color' => $validated['primary_color'],
            'system_notice' => $validated['system_notice'] ?? null,
            'members_can_edit_transactions' => $request->boolean('members_can_edit_transactions', false),
            'members_can_export_csv' => $request->boolean('members_can_export_csv', false),
        ];

        if ($request->hasFile('favicon_file')) {
            $payload['favicon_path'] = $this->systemSettings->storeBrandingFile($request->file('favicon_file'), 'favicon');
            $payload['favicon_version'] = ((int) $current['favicon_version']) + 1;
        }

        if ($request->hasFile('logo_file')) {
            $payload['logo_path'] = $this->systemSettings->storeBrandingFile($request->file('logo_file'), 'logo');
        }

        $updated = $this->systemSettings->update($payload);

        AuditLogger::record(
            (int) $request->user()->id,
            'SystemSettings',
            1,
            'admin.system_settings_updated',
            null,
            [
                'brand_name' => $updated['brand_name'],
                'primary_color' => $updated['primary_color'],
                'members_can_edit_transactions' => $updated['members_can_edit_transactions'],
                'members_can_export_csv' => $updated['members_can_export_csv'],
            ],
        );

        return redirect()->route('admin.settings.index')
            ->with('status', 'Đã lưu cài đặt hệ thống và áp dụng toàn trang.');
    }
}
