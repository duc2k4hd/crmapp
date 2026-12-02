@php
    $isEdit = $quotation->exists;
    $formAction = $isEdit ? route('quotations.update', $quotation) : route('quotations.store');

    $customersPayload = $customers->map(fn ($c) => [
        'id' => $c->id,
        'code' => $c->code,
        'name' => $c->name,
        'contacts' => $c->contacts->map(fn ($ct) => [
            'id' => $ct->id,
            'full_name' => $ct->full_name,
            'job_title' => $ct->job_title,
        ])->values()->all(),
    ])->values()->all();

    $productsCatalog = $products->map(fn ($p) => [
        'id' => $p->id,
        'sku' => $p->sku,
        'name' => $p->name,
        'unit_id' => $p->base_unit_id,
        'unit_name' => $p->baseUnit?->name ?? 'Cái',
        'sale_price' => (float) $p->sale_price,
        'floor_price' => (float) $p->floor_price,
        'tax_type' => $p->tax_type ?? 'taxable',
        'tax_rate' => (float) ($p->tax_rate ?? 10),
    ])->values()->all();

    $defaultLines = old('lines', count($initialLines) > 0 ? $initialLines : [[
        'product_id' => '',
        'product_sku_snapshot' => '',
        'product_name_snapshot' => '',
        'unit_id' => '',
        'unit_name_snapshot' => 'Cái',
        'quantity' => '1',
        'unit_price' => '0',
        'discount_type' => 'percent',
        'discount_value' => '0',
        'tax_type' => 'taxable',
        'tax_rate' => '10',
        'is_gift' => false,
        'delivery_time' => '',
        'note' => '',
    ]]);
@endphp

<x-layouts.crm
    :pageTitle="$pageTitle"
    :breadcrumb="[
        ['label' => 'Báo Giá', 'url' => route('quotations.index')],
        ['label' => $isEdit ? 'Sửa '.$quotation->code : 'Lập Báo Giá Mới'],
    ]"
>
    <form
        method="POST"
        action="{{ $formAction }}"
        x-data="quotationEditor({
            customerId: '{{ old('customer_id', $quotation->customer_id) }}',
            contactId: '{{ old('contact_id', $quotation->contact_id) }}',
            taxInclusive: {{ old('tax_inclusive', $quotation->tax_inclusive) ? 'true' : 'false' }},
            orderDiscountType: '{{ old('order_discount_type', $quotation->order_discount_type ?? 'fixed') }}',
            orderDiscountValue: Number('{{ old('order_discount_value', (float) ($quotation->order_discount_value ?? 0)) }}') || 0,
            shippingFee: Number('{{ old('shipping_fee', (float) ($quotation->shipping_fee ?? 0)) }}') || 0,
            lines: @js($defaultLines),
            customers: @js($customersPayload),
            catalog: @js($productsCatalog),
            searchUrl: '{{ route('api.v1.products.search') }}',
            resolvePriceUrl: '{{ route('api.v1.price-policies.resolve') }}'
        })"
        class="space-y-4"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        {{-- Header Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-[20px] font-semibold text-[#0F172A]">
                    {{ $isEdit ? "Chỉnh Sửa Báo Giá {$quotation->code} (v{$quotation->revision_number})" : 'Lập Báo Giá Mới' }}
                </h1>
                <p class="text-[12.5px] text-[#64748B]">
                    Giá trị cuối cùng luôn được máy chủ tính toán lại chuẩn xác bằng Pricing Engine (decimal arithmetic).
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ $isEdit ? route('quotations.show', $quotation) : route('quotations.index') }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[13px] inline-flex items-center">
                    Hủy
                </a>
                <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium">
                    {{ $isEdit ? 'Lưu Phiên Bản' : 'Lưu Báo Giá' }}
                </button>
            </div>
        </div>

        {{-- Thông tin chung --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold text-[#0F172A] mb-3">1. Thông Tin Chung</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-3 text-[13px]">
                <div class="md:col-span-2">
                    <label class="block text-[12px] font-medium text-[#64748B] mb-1">Tiêu đề báo giá <span class="text-[#DC2626]">*</span></label>
                    <input type="text" name="title" required value="{{ old('title', $quotation->title) }}" placeholder="VD: Báo giá cung cấp thiết bị cảm biến Q4" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded">
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#64748B] mb-1">Khách hàng <span class="text-[#DC2626]">*</span></label>
                    <select name="customer_id" required x-model="customerId" @change="contactId = ''" class="w-full h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                        <option value="">-- Chọn khách hàng --</option>
                        @foreach ($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->code }} — {{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#64748B] mb-1">Người liên hệ</label>
                    <select name="contact_id" x-model="contactId" class="w-full h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                        <option value="">-- Không chọn --</option>
                        <template x-for="ct in availableContacts()" :key="ct.id">
                            <option :value="String(ct.id)" x-text="ct.full_name + (ct.job_title ? ' (' + ct.job_title + ')' : '')"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#64748B] mb-1">Cơ hội bán hàng</label>
                    <select name="opportunity_id" class="w-full h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                        <option value="">-- Không gắn cơ hội --</option>
                        @foreach ($opportunities as $opp)
                            <option value="{{ $opp->id }}" @selected((string) old('opportunity_id', $quotation->opportunity_id) === (string) $opp->id)>
                                {{ $opp->code }} — {{ $opp->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#64748B] mb-1">Ngày báo giá <span class="text-[#DC2626]">*</span></label>
                    <input type="date" name="quotation_date" required value="{{ old('quotation_date', optional($quotation->quotation_date)->toDateString()) }}" class="w-full h-8 px-2 border border-[#E2E8F0] rounded">
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#64748B] mb-1">Hiệu lực đến <span class="text-[#DC2626]">*</span></label>
                    <input type="date" name="valid_until" required value="{{ old('valid_until', optional($quotation->valid_until)->toDateString()) }}" class="w-full h-8 px-2 border border-[#E2E8F0] rounded">
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[12px] font-medium text-[#64748B] mb-1">Tiền tệ</label>
                        <select name="currency_code" class="w-full h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                            <option value="VND" @selected(old('currency_code', $quotation->currency_code ?? 'VND') === 'VND')>VND</option>
                            <option value="USD" @selected(old('currency_code', $quotation->currency_code) === 'USD')>USD</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#64748B] mb-1">Tỷ giá</label>
                        <input type="number" step="0.0001" min="0.0001" name="exchange_rate" value="{{ old('exchange_rate', (float) ($quotation->exchange_rate ?? 1)) }}" class="w-full h-8 px-2 border border-[#E2E8F0] rounded tabular-nums">
                    </div>
                </div>

                <div class="flex items-end pb-1">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="tax_inclusive" value="1" x-model="taxInclusive" class="rounded border-[#E2E8F0]">
                        <span class="text-[12.5px] text-[#0F172A]">Đơn giá đã bao gồm VAT</span>
                    </label>
                </div>

                @if ($isEdit && in_array($quotation->lifecycle_status, ['sent', 'negotiating', 'accepted'], true))
                    <div class="md:col-span-3">
                        <label class="block text-[12px] font-medium text-[#D97706] mb-1">Lý do cập nhật phiên bản mới (sẽ sinh Revision v{{ $quotation->revision_number + 1 }} và reset phê duyệt)</label>
                        <input type="text" name="revision_reason" value="{{ old('revision_reason') }}" placeholder="VD: Điều chỉnh chiết khấu theo phản hồi khách hàng..." class="w-full h-8 px-2.5 border border-[#D97706]/40 rounded">
                    </div>
                @endif
            </div>
        </div>

        {{-- Chi tiết hàng hóa --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <h2 class="text-[14px] font-semibold text-[#0F172A]">2. Chi Tiết Hàng Hóa / Dịch Vụ</h2>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="pasteModalOpen = !pasteModalOpen" class="h-8 px-2.5 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[12.5px]">
                        Dán Từ Excel
                    </button>
                    <button type="button" @click="addLine()" class="h-8 px-3 rounded bg-[#2563EB]/10 text-[#2563EB] hover:bg-[#2563EB]/20 text-[12.5px] font-medium">
                        + Thêm Dòng
                    </button>
                </div>
            </div>

            {{-- Hộp dán nhanh từ Excel --}}
            <div x-show="pasteModalOpen" x-cloak class="mb-3 p-3 rounded border border-[#2563EB]/30 bg-[#F8FAFC] space-y-2">
                <div class="text-[12px] text-[#64748B]">
                    Dán nhiều dòng theo định dạng tab (từ Excel): <code class="px-1 bg-white border border-[#E2E8F0] rounded">SKU[Tab]Số lượng[Tab]Đơn giá (tùy chọn)[Tab]Chiết khấu % (tùy chọn)</code>
                </div>
                <textarea x-model="pasteText" rows="3" placeholder="SP-001	10	1000000	10" class="w-full p-2 border border-[#E2E8F0] rounded text-[12.5px] font-mono bg-white"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="pasteModalOpen = false" class="h-7 px-2.5 rounded border border-[#E2E8F0] bg-white text-[12px]">Đóng</button>
                    <button type="button" @click="importPastedLines()" class="h-7 px-3 rounded bg-[#2563EB] text-white text-[12px] font-medium">Nhập Dòng</button>
                </div>
            </div>

            {{-- Thanh chọn nhanh sản phẩm từ danh mục --}}
            <div class="mb-3 flex flex-wrap items-center gap-2">
                <div class="relative flex-1 min-w-[260px]">
                    <input
                        type="text"
                        x-model="productQuery"
                        @input.debounce.250ms="searchProducts()"
                        placeholder="Gõ mã SKU hoặc tên hàng hóa để thêm nhanh (tìm server-side)..."
                        class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]"
                    >
                    <div
                        x-show="searchResults.length > 0"
                        @click.outside="searchResults = []"
                        x-cloak
                        class="absolute left-0 right-0 mt-1 bg-white border border-[#E2E8F0] rounded shadow-md z-30 max-h-60 overflow-y-auto"
                    >
                        <template x-for="item in searchResults" :key="item.id">
                            <button
                                type="button"
                                @click="appendProduct(item)"
                                class="w-full px-3 py-1.5 text-left hover:bg-[#F8FAFC] flex items-center justify-between gap-2 text-[12.5px] border-b border-[#E2E8F0] last:border-b-0"
                            >
                                <div>
                                    <span class="font-mono font-medium text-[#2563EB]" x-text="item.sku"></span>
                                    <span class="ml-1.5 text-[#0F172A]" x-text="item.name"></span>
                                </div>
                                <span class="tabular-nums font-medium text-[#0F172A]" x-text="formatMoney(item.sale_price)"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Bảng dòng hàng hóa --}}
            <div class="overflow-x-auto border border-[#E2E8F0] rounded">
                <table class="w-full text-[12.5px] border-collapse">
                    <thead class="bg-[#F8FAFC] text-[#64748B] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="px-2 py-2 text-left w-8">#</th>
                            <th class="px-2 py-2 text-left min-w-[210px]">Hàng hóa / Dịch vụ</th>
                            <th class="px-2 py-2 text-left w-20">ĐVT</th>
                            <th class="px-2 py-2 text-right w-24">SL</th>
                            <th class="px-2 py-2 text-right w-32">Đơn giá</th>
                            <th class="px-2 py-2 text-right w-32">Chiết khấu</th>
                            <th class="px-2 py-2 text-right w-28">Thuế VAT</th>
                            <th class="px-2 py-2 text-center w-14">Tặng</th>
                            <th class="px-2 py-2 text-right w-32">Thành tiền</th>
                            <th class="px-2 py-2 text-right w-16"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <template x-for="(line, idx) in lines" :key="idx">
                            <tr class="align-top hover:bg-[#F8FAFC]/60">
                                <td class="px-2 py-2 text-[#64748B] tabular-nums" x-text="idx + 1"></td>
                                <td class="px-2 py-1.5 space-y-1">
                                    <input type="hidden" :name="`lines[${idx}][product_id]`" x-model="line.product_id">
                                    <input type="hidden" :name="`lines[${idx}][unit_id]`" x-model="line.unit_id">
                                    <input type="text" :name="`lines[${idx}][product_name_snapshot]`" x-model="line.product_name_snapshot" required placeholder="Tên hàng hóa / dịch vụ..." class="w-full h-7 px-2 border border-[#E2E8F0] rounded text-[12.5px]">
                                    <div class="flex gap-1.5">
                                        <input type="text" :name="`lines[${idx}][product_sku_snapshot]`" x-model="line.product_sku_snapshot" placeholder="Mã SKU" class="w-28 h-6 px-1.5 border border-[#E2E8F0] rounded text-[11.5px] font-mono">
                                        <input type="text" :name="`lines[${idx}][note]`" x-model="line.note" placeholder="Ghi chú dòng..." class="flex-1 h-6 px-1.5 border border-[#E2E8F0] rounded text-[11.5px]">
                                    </div>
                                    <template x-if="line.price_note">
                                        <div class="text-[11px] text-[#2563EB]" x-text="line.price_note"></div>
                                    </template>
                                </td>
                                <td class="px-2 py-1.5">
                                    <input type="text" :name="`lines[${idx}][unit_name_snapshot]`" x-model="line.unit_name_snapshot" class="w-full h-7 px-1.5 border border-[#E2E8F0] rounded text-[12.5px]">
                                </td>
                                <td class="px-2 py-1.5">
                                    <input type="number" step="0.0001" min="0.0001" :name="`lines[${idx}][quantity]`" x-model="line.quantity" @change="resolveLinePrice(idx)" required class="w-full h-7 px-1.5 border border-[#E2E8F0] rounded text-right tabular-nums">
                                </td>
                                <td class="px-2 py-1.5">
                                    <input type="number" step="0.01" min="0" :name="`lines[${idx}][unit_price]`" x-model="line.unit_price" required class="w-full h-7 px-1.5 border border-[#E2E8F0] rounded text-right tabular-nums">
                                </td>
                                <td class="px-2 py-1.5">
                                    <div class="flex gap-1">
                                        <input type="number" step="0.01" min="0" :name="`lines[${idx}][discount_value]`" x-model="line.discount_value" class="w-20 h-7 px-1.5 border border-[#E2E8F0] rounded text-right tabular-nums">
                                        <select :name="`lines[${idx}][discount_type]`" x-model="line.discount_type" class="w-12 h-7 px-0.5 border border-[#E2E8F0] rounded bg-white text-[11.5px]">
                                            <option value="percent">%</option>
                                            <option value="fixed">đ</option>
                                        </select>
                                    </div>
                                </td>
                                <td class="px-2 py-1.5 space-y-1">
                                    <div class="flex gap-1">
                                        <input type="number" step="0.01" min="0" max="100" :name="`lines[${idx}][tax_rate]`" x-model="line.tax_rate" :readonly="line.tax_type !== 'taxable'" class="w-14 h-7 px-1 border border-[#E2E8F0] rounded text-right tabular-nums">
                                        <select :name="`lines[${idx}][tax_type]`" x-model="line.tax_type" @change="if(line.tax_type !== 'taxable') line.tax_rate = 0" class="w-14 h-7 px-0.5 border border-[#E2E8F0] rounded bg-white text-[11px]">
                                            <option value="taxable">VAT</option>
                                            <option value="exempt">Miễn</option>
                                            <option value="non_taxable">KCT</option>
                                        </select>
                                    </div>
                                </td>
                                <td class="px-2 py-2 text-center">
                                    <input type="checkbox" :name="`lines[${idx}][is_gift]`" value="1" x-model="line.is_gift" class="rounded border-[#E2E8F0]">
                                </td>
                                <td class="px-2 py-2 text-right font-medium tabular-nums text-[#0F172A]" x-text="formatMoney(computeLinePreview(line).total)"></td>
                                <td class="px-2 py-1.5 text-right whitespace-nowrap">
                                    <button type="button" @click="duplicateLine(idx)" class="text-[#64748B] hover:text-[#2563EB] mr-1" title="Nhân bản dòng">+</button>
                                    <button type="button" @click="removeLine(idx)" x-show="lines.length > 1" class="text-[#64748B] hover:text-[#DC2626]" title="Xóa dòng">&times;</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Khối tổng hợp tiền --}}
            <div class="mt-4 grid grid-cols-1 lg:grid-cols-12 gap-4">
                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-3 text-[13px]">
                    <div>
                        <label class="block text-[12px] font-medium text-[#64748B] mb-1">Điều khoản thanh toán</label>
                        <textarea name="payment_terms" rows="2" class="w-full p-2 border border-[#E2E8F0] rounded text-[12.5px]">{{ old('payment_terms', $quotation->payment_terms) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#64748B] mb-1">Điều khoản giao hàng</label>
                        <textarea name="delivery_terms" rows="2" class="w-full p-2 border border-[#E2E8F0] rounded text-[12.5px]">{{ old('delivery_terms', $quotation->delivery_terms) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#64748B] mb-1">Ghi chú gửi khách (hiển thị khi in)</label>
                        <textarea name="customer_note" rows="2" class="w-full p-2 border border-[#E2E8F0] rounded text-[12.5px]">{{ old('customer_note', $quotation->customer_note) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#64748B] mb-1">Ghi chú nội bộ (ẩn khi gửi khách)</label>
                        <textarea name="internal_note" rows="2" class="w-full p-2 border border-[#E2E8F0] rounded text-[12.5px]">{{ old('internal_note', $quotation->internal_note) }}</textarea>
                    </div>
                </div>

                <div class="lg:col-span-5 bg-[#F8FAFC] border border-[#E2E8F0] rounded p-3.5 space-y-2 text-[13px]">
                    <div class="flex items-center justify-between">
                        <span class="text-[#64748B]">Tạm tính (tổng dòng)</span>
                        <span class="tabular-nums font-medium" x-text="formatMoney(summary().subtotal)"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[#64748B]">Chiết khấu dòng</span>
                        <span class="tabular-nums text-[#DC2626]" x-text="'-' + formatMoney(summary().lineDiscount)"></span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[#64748B]">Chiết khấu toàn đơn</span>
                        <div class="flex items-center gap-1">
                            <input type="number" step="0.01" min="0" name="order_discount_value" x-model.number="orderDiscountValue" class="w-24 h-7 px-2 border border-[#E2E8F0] rounded bg-white text-right tabular-nums text-[12.5px]">
                            <select name="order_discount_type" x-model="orderDiscountType" class="h-7 px-1 border border-[#E2E8F0] rounded bg-white text-[12px]">
                                <option value="fixed">₫</option>
                                <option value="percent">%</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[#64748B]">Thuế GTGT (tạm tính)</span>
                        <span class="tabular-nums" x-text="formatMoney(summary().taxTotal)"></span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[#64748B]">Phí giao hàng</span>
                        <input type="number" step="0.01" min="0" name="shipping_fee" x-model.number="shippingFee" class="w-32 h-7 px-2 border border-[#E2E8F0] rounded bg-white text-right tabular-nums text-[12.5px]">
                    </div>
                    <div class="pt-2 border-t border-[#E2E8F0] flex items-center justify-between text-[15px] font-semibold">
                        <span>Tổng thanh toán (tạm tính)</span>
                        <span class="tabular-nums text-[#2563EB]" x-text="formatMoney(summary().grandTotal)"></span>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script>
        function quotationEditor(config) {
            return {
                customerId: String(config.customerId || ''),
                contactId: String(config.contactId || ''),
                taxInclusive: Boolean(config.taxInclusive),
                orderDiscountType: config.orderDiscountType || 'fixed',
                orderDiscountValue: Number(config.orderDiscountValue) || 0,
                shippingFee: Number(config.shippingFee) || 0,
                lines: config.lines.map(l => ({ ...l, is_gift: Boolean(l.is_gift), price_note: '' })),
                customers: config.customers || [],
                catalog: config.catalog || [],
                productQuery: '',
                searchResults: [],
                pasteModalOpen: false,
                pasteText: '',

                availableContacts() {
                    const found = this.customers.find(c => String(c.id) === String(this.customerId));
                    return found ? found.contacts : [];
                },

                addLine() {
                    this.lines.push({
                        product_id: '',
                        product_sku_snapshot: '',
                        product_name_snapshot: '',
                        unit_id: '',
                        unit_name_snapshot: 'Cái',
                        quantity: '1',
                        unit_price: '0',
                        discount_type: 'percent',
                        discount_value: '0',
                        tax_type: 'taxable',
                        tax_rate: '10',
                        is_gift: false,
                        delivery_time: '',
                        note: '',
                        price_note: '',
                    });
                },

                duplicateLine(idx) {
                    this.lines.splice(idx + 1, 0, { ...this.lines[idx] });
                },

                removeLine(idx) {
                    if (this.lines.length > 1) {
                        this.lines.splice(idx, 1);
                    }
                },

                async searchProducts() {
                    const q = this.productQuery.trim();
                    if (q.length < 1) {
                        this.searchResults = [];
                        return;
                    }
                    try {
                        const res = await fetch(`${config.searchUrl}?q=${encodeURIComponent(q)}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await res.json();
                        this.searchResults = data.items || [];
                    } catch (e) {
                        this.searchResults = [];
                    }
                },

                async appendProduct(item) {
                    const newLine = {
                        product_id: item.id,
                        product_sku_snapshot: item.sku || '',
                        product_name_snapshot: item.name || '',
                        unit_id: item.base_unit_id || '',
                        unit_name_snapshot: item.unit_name || 'Cái',
                        quantity: '1',
                        unit_price: String(item.sale_price ?? 0),
                        discount_type: 'percent',
                        discount_value: '0',
                        tax_type: item.tax_type || 'taxable',
                        tax_rate: String(item.tax_rate ?? 10),
                        is_gift: false,
                        delivery_time: '',
                        note: '',
                        price_note: '',
                    };
                    if (this.lines.length === 1 && !this.lines[0].product_name_snapshot) {
                        this.lines[0] = newLine;
                        await this.resolveLinePrice(0);
                    } else {
                        this.lines.push(newLine);
                        await this.resolveLinePrice(this.lines.length - 1);
                    }
                    this.productQuery = '';
                    this.searchResults = [];
                },

                async resolveLinePrice(idx) {
                    const line = this.lines[idx];
                    if (!line || !line.product_id) return;
                    try {
                        const params = new URLSearchParams({
                            product_id: String(line.product_id),
                            quantity: String(line.quantity || 1),
                        });
                        if (this.customerId) {
                            params.set('customer_id', String(this.customerId));
                        }
                        const res = await fetch(`${config.resolvePriceUrl}?${params.toString()}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        if (data.unit_price !== undefined) {
                            line.unit_price = String(data.unit_price);
                            line.price_note = data.reason || '';
                        }
                    } catch (e) {}
                },

                importPastedLines() {
                    const rows = this.pasteText.split(/\r?\n/).map(r => r.trim()).filter(Boolean);
                    if (rows.length === 0) return;

                    const imported = rows.map(row => {
                        const cols = row.split('\t').map(c => c.trim());
                        const sku = cols[0] || '';
                        const qty = Number(cols[1]) || 1;
                        const match = this.catalog.find(p => p.sku.toLowerCase() === sku.toLowerCase());
                        const unitPrice = cols[2] !== undefined && cols[2] !== '' ? Number(cols[2]) : (match ? match.sale_price : 0);
                        const disc = cols[3] !== undefined && cols[3] !== '' ? Number(cols[3]) : 0;

                        return {
                            product_id: match ? match.id : '',
                            product_sku_snapshot: sku,
                            product_name_snapshot: match ? match.name : sku,
                            unit_id: match ? match.unit_id : '',
                            unit_name_snapshot: match ? match.unit_name : 'Cái',
                            quantity: String(qty),
                            unit_price: String(unitPrice),
                            discount_type: 'percent',
                            discount_value: String(disc),
                            tax_type: match ? match.tax_type : 'taxable',
                            tax_rate: String(match ? match.tax_rate : 10),
                            is_gift: false,
                            delivery_time: '',
                            note: '',
                            price_note: '',
                        };
                    });

                    if (this.lines.length === 1 && !this.lines[0].product_name_snapshot) {
                        this.lines = imported;
                    } else {
                        this.lines.push(...imported);
                    }
                    this.pasteText = '';
                    this.pasteModalOpen = false;
                },

                computeLinePreview(line) {
                    if (line.is_gift) return { gross: 0, discount: 0, preTax: 0, tax: 0, total: 0 };
                    const qty = Number(line.quantity) || 0;
                    const price = Number(line.unit_price) || 0;
                    const gross = qty * price;
                    const dVal = Number(line.discount_value) || 0;
                    const discount = line.discount_type === 'percent' ? Math.round(gross * dVal / 100) : Math.min(gross, dVal);
                    const net = Math.max(0, gross - discount);
                    const rate = line.tax_type === 'taxable' ? (Number(line.tax_rate) || 0) : 0;
                    let preTax = net;
                    let tax = 0;
                    if (this.taxInclusive && rate > 0) {
                        preTax = Math.round(net / (1 + rate / 100));
                        tax = net - preTax;
                    } else {
                        tax = Math.round(net * rate / 100);
                    }
                    return { gross, discount, preTax, tax, total: preTax + tax };
                },

                summary() {
                    let subtotal = 0, lineDiscount = 0, netAfterLine = 0, taxTotal = 0;
                    for (const l of this.lines) {
                        const r = this.computeLinePreview(l);
                        subtotal += r.gross;
                        lineDiscount += r.discount;
                        netAfterLine += r.preTax;
                        taxTotal += r.tax;
                    }
                    const orderDisc = this.orderDiscountType === 'percent'
                        ? Math.round(netAfterLine * (Number(this.orderDiscountValue) || 0) / 100)
                        : Math.min(netAfterLine, Number(this.orderDiscountValue) || 0);
                    const grandTotal = Math.max(0, netAfterLine - orderDisc + taxTotal + (Number(this.shippingFee) || 0));
                    return { subtotal, lineDiscount, orderDisc, taxTotal, grandTotal };
                },

                formatMoney(val) {
                    return new Intl.NumberFormat('vi-VN').format(Math.round(Number(val) || 0)) + ' ₫';
                }
            };
        }
    </script>
</x-layouts.crm>
