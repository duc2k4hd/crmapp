@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Hàng Hóa', 'url' => route('products.index')], ['label' => $product->code]]">
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">{{ $product->name }}</h1>
            <div class="text-[12.5px] text-[#64748B]">
                SKU: <span class="font-mono">{{ $product->sku }}</span> · {{ $product->product_type }} · ĐVT cơ bản: {{ $product->baseUnit?->name }}
            </div>
        </div>
        <a href="{{ route('products.edit', $product) }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white text-[13px] inline-flex items-center">Chỉnh Sửa</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">Thông Tin Giá &amp; Thuế</h2>
            <dl class="divide-y divide-[#E2E8F0] text-[13px]">
                <div class="py-1.5 flex justify-between"><dt class="text-[#64748B]">Giá bán chuẩn</dt><dd class="font-semibold tabular-nums">{{ AppFormatter::money($product->sale_price) }}</dd></div>
                <div class="py-1.5 flex justify-between"><dt class="text-[#64748B]">Giá sàn</dt><dd class="tabular-nums">{{ AppFormatter::money($product->floor_price) }}</dd></div>
                <div class="py-1.5 flex justify-between"><dt class="text-[#64748B]">Thuế suất</dt><dd class="tabular-nums">{{ $product->tax_type === 'taxable' ? number_format((float) $product->tax_rate, 0).'%' : 'Không chịu thuế' }}</dd></div>
                <div class="py-1.5 flex justify-between"><dt class="text-[#64748B]">Quản lý tồn kho</dt><dd>{{ $product->track_inventory ? 'Có' : 'Không (Dịch vụ / Phi vật lý)' }}</dd></div>
                <div class="py-1.5 flex justify-between"><dt class="text-[#64748B]">Ghi nhận doanh số</dt><dd>{{ $product->is_sales_recognized ? 'Có' : 'Không tính doanh số' }}</dd></div>
            </dl>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">Đơn Vị Tính Quy Đổi</h2>
            <form method="POST" action="{{ route('products.conversions.store', $product) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 mb-3">
                @csrf
                <select name="unit_id" required class="h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] bg-white">
                    <option value="">Chọn ĐVT...</option>
                    @foreach ($units as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
                <input type="number" step="0.0001" name="conversion_factor" required placeholder="Hệ số quy đổi" class="h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] tabular-nums">
                <input type="number" step="0.01" name="sale_price_override" placeholder="Giá bán riêng" class="h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] tabular-nums">
                <button type="submit" class="h-8 px-2.5 rounded bg-[#2563EB] text-white text-[12.5px] font-medium">+ Thêm</button>
            </form>

            <div class="divide-y divide-[#E2E8F0] text-[13px]">
                @forelse ($product->unitConversions as $conv)
                    <div class="py-2 flex justify-between">
                        <span>1 {{ $conv->unit?->name }} = {{ (float) $conv->conversion_factor }} {{ $product->baseUnit?->name }}</span>
                        <span class="tabular-nums text-[#64748B]">{{ $conv->sale_price_override !== null ? AppFormatter::money($conv->sale_price_override) : 'Theo hệ số' }}</span>
                    </div>
                @empty
                    <div class="py-4 text-center text-[#64748B]">Chưa có đơn vị quy đổi.</div>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.crm>
