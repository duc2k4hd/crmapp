@php
    use App\Support\AppFormatter;

    $columns = [
        ['key' => 'sku', 'label' => 'SKU / Mã', 'sortable' => true],
        ['key' => 'name', 'label' => 'Tên Hàng Hóa', 'sortable' => true],
        ['key' => 'type', 'label' => 'Loại', 'sortable' => false],
        ['key' => 'unit', 'label' => 'ĐVT', 'sortable' => false],
        ['key' => 'sale_price', 'label' => 'Giá Bán', 'sortable' => true, 'align' => 'right'],
        ['key' => 'tax', 'label' => 'Thuế', 'sortable' => false, 'align' => 'right'],
        ['key' => 'status', 'label' => 'Trạng Thái', 'sortable' => true],
    ];
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Hàng Hóa & Giá'], ['label' => 'Hàng Hóa']]">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Hàng Hóa &amp; Dịch Vụ</h1>
            <p class="text-[12.5px] text-[#64748B]">{{ number_format($products->total(), 0, ',', '.') }} mặt hàng</p>
        </div>
        <a href="{{ route('products.create') }}" class="h-8 px-3.5 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium inline-flex items-center gap-1.5">
            <x-crm.icon name="plus" class="w-4 h-4" />
            <span>Hàng Hóa</span>
        </a>
    </div>

    <x-crm.data-table
        :columns="$columns"
        :rows="$products"
        :search="$search"
        searchPlaceholder="Tìm SKU, mã, barcode, model, tên..."
        :sortBy="$sortBy"
        :sortDir="$sortDir"
        :perPage="$perPage"
        emptyMessage="Chưa có hàng hóa nào."
    >
        <x-slot:filters>
            <select name="product_type" class="h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                <option value="">Tất cả loại</option>
                <option value="goods" @selected($type === 'goods')>Hàng hóa</option>
                <option value="service" @selected($type === 'service')>Dịch vụ</option>
                <option value="combo" @selected($type === 'combo')>Combo</option>
                <option value="material" @selected($type === 'material')>Vật tư</option>
            </select>
        </x-slot:filters>

        @foreach ($products as $product)
            <tr class="h-10 hover:bg-[#F8FAFC]">
                <td class="px-3"><input type="checkbox" value="{{ $product->id }}" x-model="selectedIds" class="rounded border-[#E2E8F0]"></td>
                <td x-show="visibleColumns['sku']" class="px-3 font-mono text-[12.5px] text-[#64748B]">{{ $product->sku }}</td>
                <td x-show="visibleColumns['name']" class="px-3">
                    <a href="{{ route('products.show', $product) }}" class="font-medium text-[#2563EB] hover:underline">{{ $product->name }}</a>
                    @if ($product->model || $product->brand)
                        <div class="text-[11.5px] text-[#64748B]">{{ implode(' · ', array_filter([$product->model, $product->brand?->name])) }}</div>
                    @endif
                </td>
                <td x-show="visibleColumns['type']" class="px-3 text-[12.5px]">{{ $product->product_type }}</td>
                <td x-show="visibleColumns['unit']" class="px-3 text-[12.5px]">{{ $product->baseUnit?->name }}</td>
                <td x-show="visibleColumns['sale_price']" class="px-3 text-right tabular-nums font-medium">{{ AppFormatter::money($product->sale_price) }}</td>
                <td x-show="visibleColumns['tax']" class="px-3 text-right tabular-nums text-[#64748B]">
                    {{ $product->tax_type === 'taxable' ? number_format((float) $product->tax_rate, 0).'%' : 'KCT' }}
                </td>
                <td x-show="visibleColumns['status']" class="px-3 text-[12.5px]">{{ $product->status }}</td>
            </tr>
        @endforeach
    </x-crm.data-table>
</x-layouts.crm>
