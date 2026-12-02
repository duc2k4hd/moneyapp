<x-app-layout :title="$pageTitle">
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-[#0F172A]">Nhập &amp; Xuất Dữ Liệu CSV</h1>
                <p class="text-sm text-[#64748B]">Nhập sao kê có tự động phát hiện dòng trùng lặp và xuất dữ liệu chuẩn UTF-8 BOM chống CSV Injection.</p>
            </div>
            <a href="{{ route('data-transfer.export.csv') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-[#16A34A] hover:bg-[#15803D] text-white text-sm font-medium rounded-[8px]">
                <i data-lucide="download" class="w-4 h-4"></i>
                Xuất toàn bộ CSV
            </a>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
            <h2 class="text-base font-semibold text-[#0F172A] mb-3">Tải Lên File CSV Sao Kê</h2>
            <p class="text-xs text-[#64748B] mb-4">Cột tiêu đề hỗ trợ: <code>date,type,amount,title</code> (<code>type</code> là <code>income</code> hoặc <code>expense</code>, <code>date</code> dạng <code>YYYY-MM-DD</code>).</p>
            <form method="POST" action="{{ route('data-transfer.import.preview') }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-[#475569] mb-1">Tài khoản áp dụng</label>
                    <select name="financial_account_id" required class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#475569] mb-1">Chọn file CSV</label>
                    <input type="file" name="csv_file" accept=".csv,.txt" required class="w-full text-sm text-[#475569]">
                </div>
                <button type="submit" class="py-2.5 px-4 bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-medium rounded-[8px]">
                    Phân tích &amp; Xem trước
                </button>
            </form>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
            <h2 class="text-base font-semibold text-[#0F172A] mb-4">Lịch Sử Lô Import</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-[#64748B] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-2 pr-4">Lô / File</th>
                            <th class="py-2 px-4">Tài khoản</th>
                            <th class="py-2 px-4 text-right">Tổng dòng</th>
                            <th class="py-2 px-4 text-right">Trùng lặp</th>
                            <th class="py-2 px-4 text-right">Đã ghi sổ</th>
                            <th class="py-2 pl-4 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F5F9]">
                        @forelse ($batches as $batch)
                            <tr>
                                <td class="py-3 pr-4">
                                    <div class="font-medium text-[#0F172A]">#{{ $batch->id }} · {{ $batch->filename }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $batch->created_at->format('d/m/Y H:i') }}</div>
                                </td>
                                <td class="py-3 px-4">{{ $batch->financialAccount?->name ?? '—' }}</td>
                                <td class="py-3 px-4 text-right tabular-nums">{{ $batch->total_rows }}</td>
                                <td class="py-3 px-4 text-right tabular-nums text-[#D97706]">{{ $batch->duplicate_rows }}</td>
                                <td class="py-3 px-4 text-right tabular-nums text-[#16A34A]">{{ $batch->imported_rows }}</td>
                                <td class="py-3 pl-4 text-right">
                                    @if ($batch->status === 'preview')
                                        <form method="POST" action="{{ route('data-transfer.import.commit', $batch) }}">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-[#2563EB] text-white rounded-[6px] hover:bg-[#1D4ED8]">
                                                Xác nhận ghi sổ
                                            </button>
                                        </form>
                                    @else
                                        <span class="px-2 py-0.5 text-xs rounded-full bg-[#DCFCE7] text-[#15803D]">Đã hoàn tất</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-[#64748B]">Chưa có lô import CSV nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
