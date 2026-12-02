@props([
    'pageTitle' => null,
    'heading' => '',
])
@php
    $user = auth()->user();
    $settings = $user?->getOrCreateSettings();
    $privacyMode = (bool) ($settings?->privacy_mode ?? false);
    $isCompact = ($settings?->ui_density ?? 'comfortable') === 'compact';
    $sidebarCollapsed = (bool) ($settings?->sidebar_collapsed ?? false);
    $sysBranding = app(\App\Services\SystemSettingsService::class)->all();
    $faviconUrl = $sysBranding['favicon_path'] . '?v=' . $sysBranding['favicon_version'];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $sysBranding['primary_color'] }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
    <title>{{ $pageTitle ?? \App\Services\PageTitleHelper::forKey('dashboard') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'], 'assets/build')
    @livewireStyles
</head>
<body
    x-data="{
        sidebarOpen: {{ $sidebarCollapsed ? 'false' : 'true' }},
        mobileMoreOpen: false,
    }"
    class="min-h-screen bg-[#FFFFFF] text-[#0F172A] {{ $isCompact ? 'text-[13px]' : 'text-[14px]' }}"
>
    <div class="flex min-h-screen lg:h-screen lg:overflow-hidden">
        {{-- Desktop Sidebar --}}
        <aside
            :class="sidebarOpen ? 'w-[224px]' : 'w-[64px]'"
            class="hidden lg:flex flex-col shrink-0 lg:h-screen lg:overflow-hidden bg-[#F8FAFC] border-r border-[#E2E8F0] transition-[width] duration-150 select-none"
        >
            <div
                :class="sidebarOpen ? 'justify-between px-3' : 'justify-center px-0'"
                class="h-[52px] shrink-0 flex items-center border-b border-[#E2E8F0]"
            >
                <a x-show="sidebarOpen" href="{{ route('dashboard') }}" class="flex items-center gap-2 min-w-0">
                    @if ($sysBranding['logo_path'])
                        <img src="{{ $sysBranding['logo_path'] }}?v={{ $sysBranding['favicon_version'] }}" alt="{{ $sysBranding['brand_name'] }}" class="w-7 h-7 rounded-[6px] object-contain shrink-0">
                    @else
                        <span class="w-7 h-7 rounded-[6px] bg-[#2563EB] text-white font-bold text-[14px] flex items-center justify-center shrink-0">M</span>
                    @endif
                    <span class="font-semibold text-[14px] text-[#0F172A] truncate">{{ $sysBranding['brand_name'] }}</span>
                </a>
                <button
                    type="button"
                    x-on:click="sidebarOpen = !sidebarOpen"
                    class="w-8 h-8 shrink-0 flex items-center justify-center rounded-[6px] text-[#64748B] hover:bg-[#E2E8F0]/60 hover:text-[#0F172A] cursor-pointer"
                    :aria-label="sidebarOpen ? 'Thu gọn thanh bên' : 'Mở rộng thanh bên'"
                    :title="sidebarOpen ? 'Thu gọn menu' : 'Mở rộng menu'"
                >
                    <i data-lucide="panel-left" class="w-4 h-4"></i>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto no-scrollbar p-2 space-y-4">
                <div>
                    <p x-show="sidebarOpen" class="px-2 mb-1 text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">Tổng Quan</p>
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('dashboard') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Tổng Quan</span>
                    </a>
                    <a href="{{ route('search.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('search.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="search" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Tìm Kiếm</span>
                    </a>
                    <a href="{{ route('daily.show') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('daily.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="calendar-check" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Hôm Nay</span>
                    </a>
                    <a href="{{ route('calendar.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('calendar.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="calendar-days" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Lịch Tài Chính</span>
                    </a>
                    <a href="{{ route('transactions.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('transactions.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="arrow-left-right" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Giao Dịch</span>
                    </a>
                    <a href="{{ route('accounts.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('accounts.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="wallet" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Ví Tiền</span>
                    </a>
                    <a href="{{ route('categories.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('categories.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="tags" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Danh Mục</span>
                    </a>
                </div>

                <div>
                    <p x-show="sidebarOpen" class="px-2 mb-1 text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">Kế Hoạch</p>
                    <a href="{{ route('budgets.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('budgets.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="target" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Ngân Sách</span>
                    </a>
                    <a href="{{ route('plans.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('plans.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="clipboard-list" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Kế Hoạch Tài Chính</span>
                    </a>
                    <a href="{{ route('cash-flow.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('cash-flow.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="arrow-left-right" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Dòng Tiền</span>
                    </a>
                    <a href="{{ route('forecast.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('forecast.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="line-chart" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Dự Báo Dòng Tiền</span>
                    </a>
                    <a href="{{ route('reports.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('reports.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="pie-chart" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Báo Cáo Thu Chi</span>
                    </a>
                    <a href="{{ route('bills.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('bills.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="receipt" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Hóa Đơn</span>
                    </a>
                    <a href="{{ route('recurring.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('recurring.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="repeat" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Giao Dịch Định Kỳ</span>
                    </a>
                </div>

                <div>
                    <p x-show="sidebarOpen" class="px-2 mb-1 text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">Tài Sản &amp; Công Nợ</p>
                    <a href="{{ route('debts.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('debts.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="hand-coins" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Công Nợ</span>
                    </a>
                    <a href="{{ route('credit-cards.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('credit-cards.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="credit-card" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Thẻ Tín Dụng</span>
                    </a>
                    <a href="{{ route('installments.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('installments.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="calendar-clock" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Trả Góp</span>
                    </a>
                    <a href="{{ route('savings.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('savings.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="piggy-bank" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Tiết Kiệm &amp; Mục Tiêu</span>
                    </a>
                    <a href="{{ route('assets.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('assets.*') || request()->routeIs('investments.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="gem" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Tài Sản &amp; Đầu Tư</span>
                    </a>
                    <a href="{{ route('net-worth.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('net-worth.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="trending-up" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Tài Sản Ròng</span>
                    </a>
                </div>

                <div>
                    <p x-show="sidebarOpen" class="px-2 mb-1 text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">Hệ Thống</p>
                    <a href="{{ route('ledger.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('ledger.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="book-open-check" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Sổ Cái Kép</span>
                    </a>
                    <a href="{{ route('notifications.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('notifications.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="bell" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Thông Báo</span>
                    </a>
                    <a href="{{ route('reconciliations.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('reconciliations.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="scale" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Đối Soát Số Dư</span>
                    </a>
                    <a href="{{ route('data-transfer.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('data-transfer.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="file-spreadsheet" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Nhập / Xuất CSV</span>
                    </a>
                    <a href="{{ route('attachments.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('attachments.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="paperclip" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Chứng Từ</span>
                    </a>
                    <a href="{{ route('audit-logs.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('audit-logs.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="shield-check" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Nhật Ký Hệ Thống</span>
                    </a>
                    @if ($user?->is_admin)
                        <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('admin.reports.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                            <i data-lucide="activity" class="w-4 h-4 shrink-0"></i>
                            <span x-show="sidebarOpen" class="truncate">Báo Cáo Đội Nhóm</span>
                        </a>
                        <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('admin.users.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                            <i data-lucide="users" class="w-4 h-4 shrink-0"></i>
                            <span x-show="sidebarOpen" class="truncate">Quản Lý Đội Nhóm</span>
                        </a>
                        <a href="{{ route('admin.bank-sync.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('admin.bank-sync.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                            <i data-lucide="refresh-cw" class="w-4 h-4 shrink-0"></i>
                            <span x-show="sidebarOpen" class="truncate">Đồng Bộ Ngân Hàng</span>
                        </a>
                        <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('admin.settings.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                            <i data-lucide="sliders-horizontal" class="w-4 h-4 shrink-0"></i>
                            <span x-show="sidebarOpen" class="truncate">Cài Đặt Hệ Thống</span>
                        </a>
                    @endif
                    <a href="{{ route('settings.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium {{ request()->routeIs('settings.*') ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#E2E8F0]/50' }}">
                        <i data-lucide="settings" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Cài Đặt</span>
                    </a>
                </div>
            </nav>

            <div class="p-2 border-t border-[#E2E8F0]">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-[6px] text-[13px] font-medium text-[#64748B] hover:bg-[#FEE2E2]/50 hover:text-[#DC2626] cursor-pointer">
                        <i data-lucide="log-out" class="w-4 h-4 shrink-0"></i>
                        <span x-show="sidebarOpen" class="truncate">Đăng Xuất</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Shell --}}
        <div class="flex-1 flex flex-col min-w-0 lg:h-screen lg:overflow-hidden">
            {{-- Topbar --}}
            <header class="h-[52px] shrink-0 sticky top-0 z-30 bg-white border-b border-[#E2E8F0] px-3 sm:px-5 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="lg:hidden w-7 h-7 rounded-[6px] bg-[#2563EB] text-white font-bold text-[13px] flex items-center justify-center shrink-0">M</span>
                    <h1 class="text-[16px] sm:text-[18px] font-semibold text-[#0F172A] truncate">
                        {{ $heading ?: 'Tổng Quan Tài Chính' }}
                    </h1>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <x-finance.balance-privacy-toggle :privacyMode="$privacyMode" />

                    @if($user?->hasPinEnabled())
                        <form method="POST" action="{{ route('app.lock.trigger') }}">
                            @csrf
                            <x-ui.icon-button type="submit" label="Khóa ứng dụng bằng PIN">
                                <i data-lucide="lock" class="w-4 h-4"></i>
                            </x-ui.icon-button>
                        </form>
                    @endif

                    <a href="{{ route('settings.index') }}" class="hidden sm:inline-flex items-center gap-2 h-9 px-2.5 rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] text-[13px] font-medium text-[#0F172A] hover:bg-[#F1F5F9]">
                        <i data-lucide="user" class="w-4 h-4 text-[#64748B]"></i>
                        <span class="max-w-[120px] truncate">{{ $user?->name }}</span>
                    </a>
                </div>
            </header>

            {{-- Page Content --}}
            <main class="flex-1 lg:overflow-y-auto no-scrollbar p-3 sm:p-5 pb-24 lg:pb-6 max-w-full">
                @if (! empty($sysBranding['system_notice']))
                    <div class="mb-4 px-4 py-2.5 text-[13px] rounded-[8px] bg-[#EFF6FF] border border-[#BFDBFE] text-[#1E40AF] flex items-center gap-2">
                        <i data-lucide="megaphone" class="w-4 h-4 shrink-0"></i>
                        <span>{{ $sysBranding['system_notice'] }}</span>
                    </div>
                @endif
                @if (session()->has('impersonator_admin_id'))
                    <div class="mb-4 px-4 py-2.5 text-[13px] rounded-[8px] bg-[#FEF3C7] border border-[#F59E0B] text-[#92400E] flex flex-wrap items-center justify-between gap-2">
                        <span>
                            <strong>Chế độ Giám Sát Admin:</strong> Bạn đang xem và quản lý dữ liệu của <strong>{{ $user?->name }}</strong> ({{ $user?->email }}).
                        </span>
                        <form method="POST" action="{{ route('admin.leave-impersonation') }}">
                            @csrf
                            <button type="submit" class="px-3 py-1 text-xs font-semibold bg-[#B45309] hover:bg-[#92400E] text-white rounded-[6px] cursor-pointer">
                                Quay lại tài khoản Admin
                            </button>
                        </form>
                    </div>
                @endif
                @if (session('status'))
                    <div class="mb-4 px-3.5 py-2.5 text-[13px] rounded-[6px] bg-[#F0FDF4] border border-[#BBF7D0] text-[#15803D] flex items-center justify-between">
                        <span>{{ session('status') }}</span>
                    </div>
                @endif
                @if (session('error'))
                    <div class="mb-4 px-3.5 py-2.5 text-[13px] rounded-[6px] bg-[#FEF2F2] border border-[#FECACA] text-[#B91C1C] flex items-center justify-between">
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 px-3.5 py-2.5 text-[13px] rounded-[6px] bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626]">
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Mobile Bottom Navigation --}}
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-[#E2E8F0] safe-bottom">
        <div class="grid grid-cols-5 h-[56px] items-center">
            <a href="{{ route('dashboard') }}" class="flex flex-col items-center justify-center min-h-[44px] text-[11px] {{ request()->routeIs('dashboard') ? 'text-[#2563EB] font-semibold' : 'text-[#64748B]' }}">
                <i data-lucide="layout-dashboard" class="w-5 h-5 mb-0.5"></i>
                <span>Tổng Quan</span>
            </a>
            <a href="{{ route('transactions.index') }}" class="flex flex-col items-center justify-center min-h-[44px] text-[11px] {{ request()->routeIs('transactions.index') ? 'text-[#2563EB] font-semibold' : 'text-[#64748B]' }}">
                <i data-lucide="arrow-left-right" class="w-5 h-5 mb-0.5"></i>
                <span>Giao Dịch</span>
            </a>
            <div class="flex items-center justify-center">
                <a href="{{ route('transactions.quick-add') }}" aria-label="Thêm giao dịch" class="w-11 h-11 rounded-full bg-[#2563EB] text-white flex items-center justify-center hover:bg-[#1D4ED8]">
                    <i data-lucide="plus" class="w-5 h-5"></i>
                </a>
            </div>
            <a href="{{ route('dashboard') }}" class="flex flex-col items-center justify-center min-h-[44px] text-[11px] text-[#64748B]">
                <i data-lucide="pie-chart" class="w-5 h-5 mb-0.5"></i>
                <span>Báo Cáo</span>
            </a>
            <button type="button" x-on:click="mobileMoreOpen = !mobileMoreOpen" class="flex flex-col items-center justify-center min-h-[44px] text-[11px] {{ request()->routeIs('settings.*') ? 'text-[#2563EB] font-semibold' : 'text-[#64748B]' }} cursor-pointer">
                <i data-lucide="menu" class="w-5 h-5 mb-0.5"></i>
                <span>Thêm Nữa</span>
            </button>
        </div>
    </nav>

    {{-- Mobile More Bottom Sheet --}}
    <div x-show="mobileMoreOpen" x-cloak class="lg:hidden fixed inset-0 z-50 bg-[#0F172A]/40 flex items-end" x-on:click.self="mobileMoreOpen = false">
        <div class="w-full bg-white rounded-t-[8px] border-t border-[#E2E8F0] p-4 space-y-2 safe-bottom">
            <div class="flex items-center justify-between pb-2 border-b border-[#E2E8F0]">
                <span class="text-[14px] font-semibold text-[#0F172A]">Menu Mở Rộng</span>
                <button type="button" x-on:click="mobileMoreOpen = false" class="p-2 text-[#64748B]" aria-label="Đóng">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <a href="{{ route('daily.show') }}" class="flex items-center gap-3 px-3 py-3 rounded-[6px] text-[14px] text-[#0F172A] hover:bg-[#F8FAFC]">
                <i data-lucide="calendar-check" class="w-5 h-5 text-[#64748B]"></i>
                <span>Tài Chính Hàng Ngày</span>
            </a>
            <a href="{{ route('calendar.index') }}" class="flex items-center gap-3 px-3 py-3 rounded-[6px] text-[14px] text-[#0F172A] hover:bg-[#F8FAFC]">
                <i data-lucide="calendar-days" class="w-5 h-5 text-[#64748B]"></i>
                <span>Lịch Tài Chính</span>
            </a>
            <a href="{{ route('budgets.index') }}" class="flex items-center gap-3 px-3 py-3 rounded-[6px] text-[14px] text-[#0F172A] hover:bg-[#F8FAFC]">
                <i data-lucide="target" class="w-5 h-5 text-[#64748B]"></i>
                <span>Quản Lý Ngân Sách</span>
            </a>
            <a href="{{ route('plans.index') }}" class="flex items-center gap-3 px-3 py-3 rounded-[6px] text-[14px] text-[#0F172A] hover:bg-[#F8FAFC]">
                <i data-lucide="clipboard-list" class="w-5 h-5 text-[#64748B]"></i>
                <span>Kế Hoạch Tài Chính</span>
            </a>
            <a href="{{ route('accounts.index') }}" class="flex items-center gap-3 px-3 py-3 rounded-[6px] text-[14px] text-[#0F172A] hover:bg-[#F8FAFC]">
                <i data-lucide="wallet" class="w-5 h-5 text-[#64748B]"></i>
                <span>Ví Tiền &amp; Tài Khoản</span>
            </a>
            <a href="{{ route('categories.index') }}" class="flex items-center gap-3 px-3 py-3 rounded-[6px] text-[14px] text-[#0F172A] hover:bg-[#F8FAFC]">
                <i data-lucide="tags" class="w-5 h-5 text-[#64748B]"></i>
                <span>Danh Mục Thu Chi</span>
            </a>
            <a href="{{ route('ledger.index') }}" class="flex items-center gap-3 px-3 py-3 rounded-[6px] text-[14px] text-[#0F172A] hover:bg-[#F8FAFC]">
                <i data-lucide="book-open-check" class="w-5 h-5 text-[#64748B]"></i>
                <span>Sổ Cái Kép</span>
            </a>
            <a href="{{ route('settings.index') }}" class="flex items-center gap-3 px-3 py-3 rounded-[6px] text-[14px] text-[#0F172A] hover:bg-[#F8FAFC]">
                <i data-lucide="settings" class="w-5 h-5 text-[#64748B]"></i>
                <span>Cài Đặt Hệ Thống</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-3 py-3 rounded-[6px] text-[14px] text-[#DC2626] hover:bg-[#FEF2F2]">
                    <i data-lucide="log-out" class="w-5 h-5"></i>
                    <span>Đăng Xuất</span>
                </button>
            </form>
        </div>
    </div>

    @livewireScripts
</body>
</html>
