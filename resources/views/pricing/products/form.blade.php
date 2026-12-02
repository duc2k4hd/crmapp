@php
    $isEdit = $product->exists;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Hàng Hóa', 'url' => route('products.index')], ['label' => $isEdit ? $product->code : 'Thêm mới']]">
    <div class="max-w-3xl bg-white border border-[#E2E8F0] rounded-md p-4">
        <h1 class="text-[18px] font-semibold text-[#0F172A] mb-4">
            {{ $isEdit ? "Chỉnh Sửa Hàng Hóa {$product->code}" : 'Thêm Hàng Hóa Mới' }}
        </h1>

        <form method="POST" action="{{ $isEdit ? route('products.update', $product) : route('products.store') }}" class="space-y-3.5">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Tên hàng hóa *</label>
                    <input type="text" name="name" value="{{ old('name', $product->name) }}" required class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">SKU (để trống sẽ tự sinh)</label>
                    <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] uppercase">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Loại hàng</label>
                    <select name="product_type" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        <option value="goods" @selected(old('product_type', $product->product_type) === 'goods')>Hàng hóa vật lý</option>
                        <option value="service" @selected(old('product_type', $product->product_type) === 'service')>Dịch vụ (không tính tồn kho)</option>
                        <option value="combo" @selected(old('product_type', $product->product_type) === 'combo')>Combo</option>
                        <option value="material" @selected(old('product_type', $product->product_type) === 'material')>Vật tư / Linh kiện</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Đơn vị tính cơ bản *</label>
                    <select name="base_unit_id" required class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}" @selected((int) old('base_unit_id', $product->base_unit_id) === $unit->id)>{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Danh mục</label>
                    <select name="category_id" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        <option value="">Chọn danh mục...</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((int) old('category_id', $product->category_id) === $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Thương hiệu</label>
                    <select name="brand_id" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        <option value="">Chọn hãng...</option>
                        @foreach ($brands as $br)
                            <option value="{{ $br->id }}" @selected((int) old('brand_id', $product->brand_id) === $br->id)>{{ $br->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Giá bán (₫) *</label>
                    <input type="number" step="0.01" name="sale_price" value="{{ old('sale_price', $product->sale_price ?? 0) }}" min="0" required class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] tabular-nums">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Giá sàn (₫)</label>
                    <input type="number" step="0.01" name="floor_price" value="{{ old('floor_price', $product->floor_price ?? 0) }}" min="0" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] tabular-nums">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Loại thuế</label>
                    <select name="tax_type" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        <option value="taxable" @selected(old('tax_type', $product->tax_type) === 'taxable')>Chịu thuế GTGT</option>
                        <option value="exempt" @selected(old('tax_type', $product->tax_type) === 'exempt')>Không chịu thuế</option>
                        <option value="non_taxable" @selected(old('tax_type', $product->tax_type) === 'non_taxable')>Không kê khai tính thuế</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Thuế suất (%)</label>
                    <input type="number" step="0.01" name="tax_rate" value="{{ old('tax_rate', $product->tax_rate ?? 10) }}" min="0" max="100" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] tabular-nums">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Model</label>
                    <input type="text" name="model" value="{{ old('model', $product->model) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Trạng thái</label>
                    <select name="status" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        <option value="active" @selected(old('status', $product->status) === 'active')>Đang kinh doanh</option>
                        <option value="inactive" @selected(old('status', $product->status) === 'inactive')>Tạm ẩn</option>
                        <option value="discontinued" @selected(old('status', $product->status) === 'discontinued')>Ngừng kinh doanh</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap gap-4 text-[13px] pt-1">
                <label class="flex items-center gap-1.5"><input type="checkbox" name="is_tax_inclusive_price" value="1" @checked(old('is_tax_inclusive_price', $product->is_tax_inclusive_price))> Giá bán đã gồm thuế</label>
                <label class="flex items-center gap-1.5"><input type="checkbox" name="track_inventory" value="1" @checked(old('track_inventory', $product->track_inventory ?? true))> Theo dõi tồn kho</label>
                <label class="flex items-center gap-1.5"><input type="checkbox" name="track_serial" value="1" @checked(old('track_serial', $product->track_serial))> Theo dõi Serial</label>
                <label class="flex items-center gap-1.5"><input type="checkbox" name="is_sales_recognized" value="1" @checked(old('is_sales_recognized', $product->is_sales_recognized ?? true))> Tính vào doanh số</label>
            </div>

            <div class="flex items-center gap-2 pt-2">
                <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] text-white text-[13px] font-medium">{{ $isEdit ? 'Lưu Cập Nhật' : 'Tạo Hàng Hóa' }}</button>
                <a href="{{ route('products.index') }}" class="h-8 px-3 rounded border border-[#E2E8F0] text-[13px] inline-flex items-center">Hủy</a>
            </div>
        </form>
    </div>
</x-layouts.crm>
