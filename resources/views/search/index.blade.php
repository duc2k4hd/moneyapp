<x-app-layout :title="$pageTitle">
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-bold text-[#0F172A]">Tìm Kiếm Toàn Cục</h1>
            <p class="text-sm text-[#64748B]">Tra cứu nhanh giao dịch, tài khoản, hóa đơn, công nợ, tài sản và mục tiêu tiết kiệm.</p>
        </div>

        <form method="GET" action="{{ route('search.index') }}" class="flex items-center gap-2">
            <input type="search" name="q" value="{{ $query }}" placeholder="Nhập từ khóa (tối thiểu 2 ký tự)..." autofocus
                   class="flex-1 px-4 py-2.5 text-sm bg-white border border-[#E2E8F0] rounded-[8px] focus:outline-none focus:border-[#2563EB]">
            <button type="submit" class="px-5 py-2.5 bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-medium rounded-[8px]">
                Tìm kiếm
            </button>
        </form>

        @if ($query !== '' && mb_strlen($query) < 2)
            <div class="bg-[#FEF3C7] border border-[#FDE68A] text-[#92400E] text-sm rounded-[10px] p-4">
                Vui lòng nhập ít nhất 2 ký tự để tìm kiếm.
            </div>
        @elseif ($query !== '')
            @php
                $totalFound = $results['transactions']->count()
                    + $results['accounts']->count()
                    + $results['bills']->count()
                    + $results['debts']->count()
                    + $results['assets']->count()
                    + $results['goals']->count();
            @endphp

            <p class="text-sm text-[#475569]">Tìm thấy <strong>{{ $totalFound }}</strong> kết quả cho từ khóa "<strong>{{ $query }}</strong>".</p>

            @if ($results['transactions']->isNotEmpty())
                <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs space-y-3">
                    <h2 class="text-base font-semibold text-[#0F172A]">Giao Dịch ({{ $results['transactions']->count() }})</h2>
                    <div class="divide-y divide-[#F1F5F9]">
                        @foreach ($results['transactions'] as $tx)
                            <div class="py-2.5 flex items-center justify-between gap-4">
                                <div>
                                    <div class="text-sm font-medium text-[#0F172A]">{{ $tx->title }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $tx->effective_date->format('d/m/Y') }} · {{ $tx->category?->name ?? $tx->type->label() }}</div>
                                </div>
                                <div class="text-sm font-semibold tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($tx->amount_minor) }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @if ($results['accounts']->isNotEmpty())
                    <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs space-y-2">
                        <h3 class="text-sm font-semibold text-[#0F172A]">Tài Khoản ({{ $results['accounts']->count() }})</h3>
                        @foreach ($results['accounts'] as $acc)
                            <a href="{{ route('accounts.index') }}" class="flex items-center justify-between text-sm py-1 hover:text-[#2563EB]">
                                <span>{{ $acc->name }}</span>
                                <span class="tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($acc->currentBalanceMinor()) }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($results['bills']->isNotEmpty())
                    <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs space-y-2">
                        <h3 class="text-sm font-semibold text-[#0F172A]">Hóa Đơn ({{ $results['bills']->count() }})</h3>
                        @foreach ($results['bills'] as $bill)
                            <a href="{{ route('bills.index') }}" class="flex items-center justify-between text-sm py-1 hover:text-[#2563EB]">
                                <span>{{ $bill->name }}</span>
                                <span class="text-xs text-[#64748B]">Hạn {{ $bill->due_date->format('d/m/Y') }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($results['debts']->isNotEmpty())
                    <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs space-y-2">
                        <h3 class="text-sm font-semibold text-[#0F172A]">Công Nợ ({{ $results['debts']->count() }})</h3>
                        @foreach ($results['debts'] as $debt)
                            <a href="{{ route('debts.index') }}" class="flex items-center justify-between text-sm py-1 hover:text-[#2563EB]">
                                <span>{{ $debt->name }} ({{ $debt->counterparty_name }})</span>
                                <span class="tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($debt->remaining_principal_minor) }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($results['assets']->isNotEmpty() || $results['goals']->isNotEmpty())
                    <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs space-y-2">
                        <h3 class="text-sm font-semibold text-[#0F172A]">Tài Sản &amp; Mục Tiêu</h3>
                        @foreach ($results['assets'] as $asset)
                            <a href="{{ route('assets.index') }}" class="flex items-center justify-between text-sm py-1 hover:text-[#2563EB]">
                                <span>{{ $asset->name }}</span>
                                <span class="tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($asset->current_valuation) }}</span>
                            </a>
                        @endforeach
                        @foreach ($results['goals'] as $goal)
                            <a href="{{ route('savings.index') }}" class="flex items-center justify-between text-sm py-1 hover:text-[#2563EB]">
                                <span>{{ $goal->name }}</span>
                                <span class="tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($goal->target_amount) }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
