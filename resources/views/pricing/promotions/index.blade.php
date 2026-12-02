@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Hàng Hóa & Giá'], ['label' => 'Khuyến Mại']]">
    <div class="mb-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">Chương Trình Khuyến Mại &amp; Chiết Khấu</h1>
    </div>

    <form method="POST" action="{{ route('promotions.store') }}" class="bg-white border border-[#E2E8F0] rounded-md p-3 mb-4 grid grid-cols-1 sm:grid-cols-6 gap-2">
        @csrf
        <input type="text" name="name" required placeholder="Tên chương trình khuyến mại" class="sm:col-span-2 h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
        <select name="promo_type" class="h-8 px-2 border border-[#E2E8F0] rounded text-[13px] bg-white">
            <option value="order_threshold">Giảm theo tổng đơn</option>
            <option value="percent_discount">Giảm %</option>
            <option value="fixed_discount">Giảm tiền cố định</option>
            <option value="buy_x_get_y">Mua X tặng Y</option>
        </select>
        <input type="number" name="min_order_amount" value="0" min="0" placeholder="Đơn tối thiểu (₫)" class="h-8 px-2 border border-[#E2E8F0] rounded text-[13px] tabular-nums">
        <input type="hidden" name="priority" value="10">
        <input type="hidden" name="discount_type" value="percent">
        <input type="number" step="0.01" name="discount_value" value="5" min="0" placeholder="% Giảm" class="h-8 px-2 border border-[#E2E8F0] rounded text-[13px] tabular-nums">
        <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[13px] font-medium">+ Tạo KM</button>
    </form>

    <div class="bg-white border border-[#E2E8F0] rounded-md divide-y divide-[#E2E8F0] text-[13px]">
        @forelse ($promotions as $promo)
            <div class="p-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="font-semibold">{{ $promo->name }}</span>
                    <span class="ml-2 font-mono text-[12px] text-[#64748B]">{{ $promo->code }}</span>
                    <div class="text-[12px] text-[#64748B]">Loại: {{ $promo->promo_type }} · Cộng dồn: {{ $promo->is_stackable ? 'Có' : 'Không' }}</div>
                </div>
                <span class="px-2 py-0.5 text-[11.5px] rounded bg-[#16A34A]/10 text-[#16A34A] font-medium">{{ $promo->status }}</span>
            </div>
        @empty
            <div class="p-8 text-center text-[#64748B]">Chưa có chương trình khuyến mại nào.</div>
        @endforelse
    </div>
</x-layouts.crm>
