@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Hàng Hóa & Giá'], ['label' => 'Chính Sách Giá']]">
    <div class="mb-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">Chính Sách Giá</h1>
        <p class="text-[12.5px] text-[#64748B]">Ưu tiên chính sách có số thứ tự ưu tiên nhỏ hơn; nếu trùng mức ưu tiên sẽ chọn đơn giá thấp hơn.</p>
    </div>

    <form method="POST" action="{{ route('price-policies.store') }}" class="bg-white border border-[#E2E8F0] rounded-md p-3 mb-4 grid grid-cols-1 sm:grid-cols-6 gap-2">
        @csrf
        <input type="text" name="name" required placeholder="Tên bảng giá (VD: Giá Đại Lý Cấp 1)" class="sm:col-span-2 h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
        <select name="policy_type" class="h-8 px-2 border border-[#E2E8F0] rounded text-[13px] bg-white">
            <option value="wholesale">Bán buôn</option>
            <option value="dealer">Đại lý</option>
            <option value="retail">Bán lẻ</option>
            <option value="customer">Theo khách hàng</option>
        </select>
        <input type="number" name="priority" value="10" min="1" required placeholder="Ưu tiên" class="h-8 px-2 border border-[#E2E8F0] rounded text-[13px] tabular-nums">
        <input type="hidden" name="currency_code" value="VND">
        <select name="target_scope" class="h-8 px-2 border border-[#E2E8F0] rounded text-[13px] bg-white">
            <option value="all">Tất cả KH</option>
            <option value="customer_group">Nhóm KH</option>
            <option value="customer">Khách hàng cụ thể</option>
        </select>
        <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[13px] font-medium">+ Tạo Bảng Giá</button>
    </form>

    <div class="space-y-3">
        @forelse ($policies as $policy)
            <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div>
                        <span class="font-semibold text-[14px]">{{ $policy->name }}</span>
                        <span class="ml-2 font-mono text-[12px] text-[#64748B]">{{ $policy->code }}</span>
                        <span class="ml-2 px-1.5 py-0.5 text-[11px] rounded bg-[#2563EB]/10 text-[#2563EB]">Ưu tiên: {{ $policy->priority }}</span>
                        <span class="ml-1 text-[12px] text-[#64748B]">v{{ $policy->version }}</span>
                    </div>
                </div>

                <form method="POST" action="{{ route('price-policies.items.store', $policy) }}" class="grid grid-cols-1 sm:grid-cols-5 gap-2 mb-3">
                    @csrf
                    <select name="product_id" class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] bg-white">
                        <option value="">Áp dụng tất cả hàng hóa</option>
                        @foreach ($products as $p)
                            <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                        @endforeach
                    </select>
                    <input type="number" step="0.0001" name="min_quantity" value="1" required placeholder="SL tối thiểu" class="h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] tabular-nums">
                    <input type="number" step="0.01" name="unit_price" placeholder="Đơn giá cố định (₫)" class="h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] tabular-nums">
                    <button type="submit" class="h-8 px-2.5 rounded border border-[#2563EB] text-[#2563EB] text-[12.5px] font-medium">+ Thêm Dòng Giá</button>
                </form>

                <div class="divide-y divide-[#E2E8F0] text-[12.5px]">
                    @foreach ($policy->items as $item)
                        <div class="py-1.5 flex justify-between">
                            <span>{{ $item->product?->name ?? 'Tất cả hàng hóa' }} (SL &ge; {{ (float) $item->min_quantity }})</span>
                            <span class="font-semibold tabular-nums">
                                {{ $item->unit_price !== null ? AppFormatter::money($item->unit_price) : "Giảm {$item->discount_value}" }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="bg-white border border-[#E2E8F0] rounded-md p-8 text-center text-[13px] text-[#64748B]">Chưa có chính sách giá nào.</div>
        @endforelse
    </div>
</x-layouts.crm>
