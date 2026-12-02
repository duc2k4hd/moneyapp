<x-app-layout :title="$pageTitle">
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-[#0F172A]">Tài Sản &amp; Danh Mục Đầu Tư</h1>
                <p class="text-sm text-[#64748B]">Theo dõi tài sản thực, lịch sử định giá theo thời gian và danh mục chứng khoán theo giá vốn bình quân.</p>
            </div>
            <a href="{{ route('net-worth.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-[#E2E8F0] rounded-[8px] text-sm font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <i data-lucide="trending-up" class="w-4 h-4 text-[#2563EB]"></i>
                Xem Tài Sản Ròng
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Form ghi nhận tài sản mới --}}
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <h2 class="text-base font-semibold text-[#0F172A] mb-4">Ghi Nhận Tài Sản</h2>
                <form method="POST" action="{{ route('assets.store') }}" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Tên tài sản</label>
                            <input type="text" name="name" required placeholder="VD: Vàng SJC / Căn hộ"
                                class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px]">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Loại tài sản</label>
                            <select name="asset_type" required class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                                @foreach ($assetTypes as $type)
                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Giá mua gốc (₫)</label>
                            <input type="number" name="purchase_price" min="0" value="0"
                                class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] tabular-nums">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Định giá hiện tại (₫)</label>
                            <input type="number" name="current_valuation" min="0" required
                                class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] tabular-nums">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Ngày mua</label>
                            <input type="date" name="purchase_date" value="{{ $today }}"
                                class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px]">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#475569] mb-1">Gắn tài khoản đầu tư (tùy chọn — để trống nếu là tài sản độc lập)</label>
                        <select name="financial_account_id" class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                            <option value="">-- Tài sản độc lập (tính vào Net Worth) --</option>
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }} (Không đếm trùng)</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="w-full py-2.5 px-4 bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-medium rounded-[8px]">
                        Lưu Tài Sản
                    </button>
                </form>
            </div>

            {{-- Form mua chứng khoán / đầu tư --}}
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <h2 class="text-base font-semibold text-[#0F172A] mb-4">Mua Tài Sản Đầu Tư (Weighted Avg Cost)</h2>
                <form method="POST" action="{{ route('investments.buy') }}" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Tài khoản đầu tư</label>
                            <select name="financial_account_id" required class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                                @foreach ($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Tài khoản thanh toán</label>
                            <select name="source_payment_account_id" required class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                                @foreach ($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Mã CK/Quỹ</label>
                            <input type="text" name="symbol" required placeholder="VD: VNM" class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Tên tài sản</label>
                            <input type="text" name="name" required placeholder="Vinamilk" class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px]">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Loại</label>
                            <select name="asset_type" required class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                                <option value="stock">Cổ phiếu</option>
                                <option value="fund">Chứng chỉ quỹ</option>
                                <option value="bond">Trái phiếu</option>
                                <option value="crypto">Tài sản số</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Số lượng</label>
                            <input type="number" step="0.0001" min="0.0001" name="quantity" required class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] tabular-nums">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Đơn giá (₫)</label>
                            <input type="number" min="1" name="unit_price_minor" required class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] tabular-nums">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Phí (₫)</label>
                            <input type="number" min="0" name="fee_minor" value="0" class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] tabular-nums">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Ngày GD</label>
                            <input type="date" name="occurred_date" value="{{ $today }}" required class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px]">
                        </div>
                    </div>
                    <button type="submit" class="w-full py-2.5 px-4 bg-[#16A34A] hover:bg-[#15803D] text-white text-sm font-medium rounded-[8px]">
                        Ghi Nhận Lệnh Mua
                    </button>
                </form>
            </div>
        </div>

        {{-- Danh sách tài sản & định giá --}}
        <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
            <h2 class="text-base font-semibold text-[#0F172A] mb-4">Danh Sách Tài Sản &amp; Định Giá</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-[#64748B] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-2.5 pr-4">Tài sản</th>
                            <th class="py-2.5 px-4">Phân loại</th>
                            <th class="py-2.5 px-4 text-right">Giá mua</th>
                            <th class="py-2.5 px-4 text-right">Định giá hiện tại</th>
                            <th class="py-2.5 pl-4">Cập nhật định giá</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F5F9]">
                        @forelse ($assets as $asset)
                            <tr>
                                <td class="py-3 pr-4">
                                    <div class="font-medium text-[#0F172A]">{{ $asset->name }}</div>
                                    <div class="text-xs text-[#64748B]">
                                        {{ $asset->is_standalone ? 'Độc lập (Tính vào Net Worth)' : 'Gắn TK: ' . ($asset->financialAccount?->name ?? '—') }}
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-[#475569]">{{ $asset->asset_type->label() }}</td>
                                <td class="py-3 px-4 text-right tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($asset->purchase_price) }}</td>
                                <td class="py-3 px-4 text-right font-semibold text-[#0F172A] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($asset->current_valuation) }}</td>
                                <td class="py-3 pl-4">
                                    <form method="POST" action="{{ route('assets.valuations.store', $asset) }}" class="flex items-center gap-2">
                                        @csrf
                                        <input type="number" name="valuation_amount" min="0" required placeholder="Giá mới" class="w-28 px-2 py-1 text-xs border border-[#E2E8F0] rounded-[6px] tabular-nums">
                                        <input type="date" name="valued_at" value="{{ $today }}" required class="px-2 py-1 text-xs border border-[#E2E8F0] rounded-[6px]">
                                        <button type="submit" class="px-2.5 py-1 text-xs font-medium bg-[#2563EB] text-white rounded-[6px]">Định giá</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-[#64748B]">Chưa có tài sản nào được ghi nhận.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Danh mục đầu tư --}}
        <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
            <h2 class="text-base font-semibold text-[#0F172A] mb-4">Danh Mục Nắm Giữ Đầu Tư</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-[#64748B] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-2.5 pr-4">Mã</th>
                            <th class="py-2.5 px-4 text-right">Số lượng</th>
                            <th class="py-2.5 px-4 text-right">Giá vốn TB</th>
                            <th class="py-2.5 px-4 text-right">Tổng giá vốn</th>
                            <th class="py-2.5 px-4 text-right">Lãi/Lỗ thực hiện</th>
                            <th class="py-2.5 pl-4">Bán bớt</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F5F9]">
                        @forelse ($holdings as $holding)
                            <tr>
                                <td class="py-3 pr-4">
                                    <div class="font-semibold text-[#0F172A]">{{ $holding->symbol }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $holding->name }} · {{ $holding->financialAccount?->name }}</div>
                                </td>
                                <td class="py-3 px-4 text-right tabular-nums">{{ rtrim(rtrim(bcdiv((string) $holding->quantity_scaled, (string) \App\Models\InvestmentHolding::QUANTITY_SCALE, 6), '0'), '.') }}</td>
                                <td class="py-3 px-4 text-right tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($holding->avg_cost_minor) }}</td>
                                <td class="py-3 px-4 text-right tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($holding->total_cost_minor) }}</td>
                                <td class="py-3 px-4 text-right font-semibold tabular-nums privacy-sensitive {{ $holding->realized_gain_minor >= 0 ? 'text-[#16A34A]' : 'text-[#DC2626]' }}">
                                    {{ \App\Services\MoneyFormatter::format($holding->realized_gain_minor) }}
                                </td>
                                <td class="py-3 pl-4">
                                    @if ($holding->quantity_scaled > 0)
                                        <form method="POST" action="{{ route('investments.sell', $holding) }}" class="flex flex-wrap items-center gap-1.5">
                                            @csrf
                                            <select name="destination_account_id" required class="px-2 py-1 text-xs border border-[#E2E8F0] rounded-[6px] bg-white">
                                                @foreach ($accounts as $acc)
                                                    <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                                @endforeach
                                            </select>
                                            <input type="number" step="0.0001" min="0.0001" name="quantity" required placeholder="SL" class="w-16 px-2 py-1 text-xs border border-[#E2E8F0] rounded-[6px] tabular-nums">
                                            <input type="number" min="1" name="unit_price_minor" required placeholder="Giá bán" class="w-24 px-2 py-1 text-xs border border-[#E2E8F0] rounded-[6px] tabular-nums">
                                            <input type="hidden" name="fee_minor" value="0">
                                            <input type="hidden" name="occurred_date" value="{{ $today }}">
                                            <button type="submit" class="px-2.5 py-1 text-xs font-medium bg-[#DC2626] text-white rounded-[6px]">Bán</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-[#94A3B8]">Đã tất toán</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-[#64748B]">Chưa có khoản đầu tư nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
