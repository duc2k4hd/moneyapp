<x-app-layout :pageTitle="$pageTitle" heading="Danh Mục Thu Chi">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- Danh sách danh mục --}}
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4">
                <h2 class="text-[14px] font-semibold text-[#DC2626] mb-3">Danh Mục Chi Tiêu</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach($expenseCategories as $cat)
                        <div class="p-2.5 bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px]">
                            <p class="font-medium text-[13px] text-[#0F172A]">{{ $cat->name }}</p>
                            @if($cat->children->isNotEmpty())
                                <p class="text-[11px] text-[#64748B] mt-1">
                                    {{ $cat->children->pluck('name')->join(', ') }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4">
                <h2 class="text-[14px] font-semibold text-[#16A34A] mb-3">Danh Mục Thu Nhập</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    @foreach($incomeCategories as $cat)
                        <div class="p-2.5 bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] text-[13px] font-medium text-[#0F172A]">
                            {{ $cat->name }}
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Thêm danh mục mới --}}
        <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 h-fit">
            <h2 class="text-[14px] font-semibold mb-3">Thêm Danh Mục Mới</h2>
            <form method="POST" action="{{ route('categories.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Tên danh mục *</label>
                    <input name="name" type="text" required class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Loại *</label>
                    <select name="type" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                        <option value="expense">Chi tiêu</option>
                        <option value="income">Thu nhập</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Danh mục cha (nếu là danh mục con)</label>
                    <select name="parent_id" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                        <option value="">— Danh mục gốc —</option>
                        @foreach($allActive->whereNull('parent_id') as $p)
                            <option value="{{ $p->id }}">[{{ $p->type->label() }}] {{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="flex items-center gap-2 text-[13px] cursor-pointer">
                    <input type="checkbox" name="is_pinned" value="1">
                    <span>Ghim lên Nhập nhanh</span>
                </label>
                <x-ui.button type="submit" class="w-full">Lưu Danh Mục</x-ui.button>
            </form>
        </div>
    </div>
</x-app-layout>
