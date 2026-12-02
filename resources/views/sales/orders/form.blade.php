@php
    $isEdit = $order->exists;
    $formAction = $isEdit ? route('orders.update', $order) : route('orders.store');

    $defaultLines = old('lines', count($initialLines) > 0 ? $initialLines : [[
        'product_id' => '',
        'product_sku_snapshot' => '',
        'product_name_snapshot' => '',
        'unit_id' => '',
        'unit_name_snapshot' => 'Cái',
        'ordered_qty' => '1',
        'unit_price' => '0',
        'discount_type' => 'percent',
        'discount_value' => '0',
        'tax_type' => 'taxable',
        'tax_rate' => '10',
        'is_gift' => false,
        'note' => '',
    ]]);
@endphp

<x-layouts.crm
    :pageTitle="$pageTitle"
    :breadcrumb="[
        ['label' => 'Đơn Hàng', 'url' => route('orders.index')],
        ['label' => $isEdit ? 'Sửa '.$order->code : 'Tạo Đơn Hàng Mới'],
    ]"
>
    <form
        method="POST"
        action="{{ $formAction }}"
        x-data="{
            lines: @js($defaultLines),
            productQuery: '',
            searchResults: [],
            addLine() {
                this.lines.push({
                    product_id: '', product_sku_snapshot: '', product_name_snapshot: '',
                    unit_id: '', unit_name_snapshot: 'Cái', ordered_qty: '1', unit_price: '0',
                    discount_type: 'percent', discount_value: '0', tax_type: 'taxable', tax_rate: '10',
                    is_gift: false, note: ''
                });
            },
            removeLine(i) { if (this.lines.length > 1) this.lines.splice(i, 1); },
            async searchProducts() {
                if (this.productQuery.trim().length < 1) { this.searchResults = []; return; }
                const res = await fetch('{{ route('api.v1.products.search') }}?q=' + encodeURIComponent(this.productQuery), { headers: { Accept: 'application/json' } });
                const data = await res.json();
                this.searchResults = data.items || [];
            },
            appendProduct(item) {
                const row = {
                    product_id: item.id, product_sku_snapshot: item.sku || '', product_name_snapshot: item.name || '',
                    unit_id: item.base_unit_id || '', unit_name_snapshot: item.unit_name || 'Cái',
                    ordered_qty: '1', unit_price: String(item.sale_price ?? 0),
                    discount_type: 'percent', discount_value: '0',
                    tax_type: item.tax_type || 'taxable', tax_rate: String(item.tax_rate ?? 10),
                    is_gift: false, note: ''
                };
                if (this.lines.length === 1 && !this.lines[0].product_name_snapshot) this.lines[0] = row;
                else this.lines.push(row);
                this.productQuery = ''; this.searchResults = [];
            }
        }"
        class="space-y-4"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-[20px] font-semibold text-[#0F172A]">{{ $isEdit ? "Sửa Đơn Hàng {$order->code}" : 'Tạo Đơn Hàng Mới' }}</h1>
            <div class="flex items-center gap-2">
                <a href="{{ $isEdit ? route('orders.show', $order) : route('orders.index') }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white text-[13px] inline-flex items-center">Hủy</a>
                <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] text-white text-[13px] font-medium">Lưu Đơn Hàng</button>
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">1. Thông Tin Đơn Hàng</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-3 text-[13px]">
                <div class="md:col-span-2">
                    <label class="block text-[12px] text-[#64748B] mb-1">Tiêu đề đơn hàng <span class="text-[#DC2626]">*</span></label>
                    <input type="text" name="title" required value="{{ old('title', $order->title) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Số PO khách hàng</label>
                    <input type="text" name="customer_po" value="{{ old('customer_po', $order->customer_po) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Khách hàng <span class="text-[#DC2626]">*</span></label>
                    <select name="customer_id" required class="w-full h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                        <option value="">-- Chọn khách hàng --</option>
                        @foreach ($customers as $c)
                            <option value="{{ $c->id }}" @selected((string) old('customer_id', $order->customer_id) === (string) $c->id)>{{ $c->code }} — {{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Hợp đồng liên kết</label>
                    <select name="contract_id" class="w-full h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                        <option value="">-- Không gắn hợp đồng --</option>
                        @foreach ($contracts as $ct)
                            <option value="{{ $ct->id }}" @selected((string) old('contract_id', $order->contract_id) === (string) $ct->id)>{{ $ct->contract_number }} — {{ $ct->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Ngày đặt hàng <span class="text-[#DC2626]">*</span></label>
                    <input type="date" name="order_date" required value="{{ old('order_date', optional($order->order_date)->toDateString()) }}" class="w-full h-8 px-2 border border-[#E2E8F0] rounded">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Ngày giao dự kiến</label>
                    <input type="date" name="expected_delivery_date" value="{{ old('expected_delivery_date', optional($order->expected_delivery_date)->toDateString()) }}" class="w-full h-8 px-2 border border-[#E2E8F0] rounded">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Hạn thanh toán</label>
                    <input type="date" name="payment_due_date" value="{{ old('payment_due_date', optional($order->payment_due_date)->toDateString()) }}" class="w-full h-8 px-2 border border-[#E2E8F0] rounded">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Tiền tệ</label>
                    <select name="currency_code" class="w-full h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                        <option value="VND" @selected(old('currency_code', $order->currency_code ?? 'VND') === 'VND')>VND</option>
                        <option value="USD" @selected(old('currency_code', $order->currency_code) === 'USD')>USD</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Phí giao hàng</label>
                    <input type="number" step="0.01" min="0" name="shipping_fee" value="{{ old('shipping_fee', (float) ($order->shipping_fee ?? 0)) }}" class="w-full h-8 px-2 border border-[#E2E8F0] rounded tabular-nums">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Chiết khấu toàn đơn</label>
                    <div class="flex gap-1">
                        <input type="number" step="0.01" min="0" name="order_discount_value" value="{{ old('order_discount_value', (float) ($order->order_discount_value ?? 0)) }}" class="flex-1 h-8 px-2 border border-[#E2E8F0] rounded tabular-nums">
                        <select name="order_discount_type" class="h-8 px-1.5 border border-[#E2E8F0] rounded bg-white">
                            <option value="fixed" @selected(old('order_discount_type', $order->order_discount_type ?? 'fixed') === 'fixed')>₫</option>
                            <option value="percent" @selected(old('order_discount_type', $order->order_discount_type) === 'percent')>%</option>
                        </select>
                    </div>
                </div>
                <div class="flex items-end pb-1">
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" name="tax_inclusive" value="1" @checked(old('tax_inclusive', $order->tax_inclusive))>
                        <span class="text-[12.5px]">Đơn giá đã gồm VAT</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <h2 class="text-[14px] font-semibold">2. Hàng Hóa Trong Đơn</h2>
                <button type="button" @click="addLine()" class="h-8 px-3 rounded bg-[#2563EB]/10 text-[#2563EB] text-[12.5px] font-medium">+ Thêm Dòng</button>
            </div>

            <div class="relative mb-3">
                <input type="text" x-model="productQuery" @input.debounce.250ms="searchProducts()" placeholder="Tìm nhanh SKU / tên hàng hóa để thêm vào đơn..." class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                <div x-show="searchResults.length > 0" @click.outside="searchResults = []" x-cloak class="absolute left-0 right-0 mt-1 bg-white border border-[#E2E8F0] rounded shadow-md z-30 max-h-56 overflow-y-auto">
                    <template x-for="item in searchResults" :key="item.id">
                        <button type="button" @click="appendProduct(item)" class="w-full px-3 py-1.5 text-left hover:bg-[#F8FAFC] flex justify-between text-[12.5px] border-b border-[#E2E8F0] last:border-b-0">
                            <span><strong class="font-mono text-[#2563EB]" x-text="item.sku"></strong> — <span x-text="item.name"></span></span>
                            <span class="tabular-nums" x-text="item.sale_price"></span>
                        </button>
                    </template>
                </div>
            </div>

            <div class="overflow-x-auto border border-[#E2E8F0] rounded">
                <table class="w-full text-[12.5px] border-collapse">
                    <thead class="bg-[#F8FAFC] text-[#64748B] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="px-2 py-2 text-left w-8">#</th>
                            <th class="px-2 py-2 text-left min-w-[200px]">Hàng hóa</th>
                            <th class="px-2 py-2 text-left w-20">ĐVT</th>
                            <th class="px-2 py-2 text-right w-24">SL đặt</th>
                            <th class="px-2 py-2 text-right w-32">Đơn giá</th>
                            <th class="px-2 py-2 text-right w-32">Chiết khấu</th>
                            <th class="px-2 py-2 text-right w-28">VAT</th>
                            <th class="px-2 py-2 text-right w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <template x-for="(line, idx) in lines" :key="idx">
                            <tr>
                                <td class="px-2 py-1.5 text-[#64748B]" x-text="idx + 1"></td>
                                <td class="px-2 py-1.5 space-y-1">
                                    <input type="hidden" :name="`lines[${idx}][product_id]`" x-model="line.product_id">
                                    <input type="hidden" :name="`lines[${idx}][unit_id]`" x-model="line.unit_id">
                                    <input type="text" :name="`lines[${idx}][product_name_snapshot]`" x-model="line.product_name_snapshot" required class="w-full h-7 px-2 border border-[#E2E8F0] rounded">
                                    <input type="text" :name="`lines[${idx}][product_sku_snapshot]`" x-model="line.product_sku_snapshot" placeholder="SKU" class="w-32 h-6 px-1.5 border border-[#E2E8F0] rounded text-[11.5px] font-mono">
                                </td>
                                <td class="px-2 py-1.5"><input type="text" :name="`lines[${idx}][unit_name_snapshot]`" x-model="line.unit_name_snapshot" class="w-full h-7 px-1.5 border border-[#E2E8F0] rounded"></td>
                                <td class="px-2 py-1.5"><input type="number" step="0.0001" min="0.0001" :name="`lines[${idx}][ordered_qty]`" x-model="line.ordered_qty" required class="w-full h-7 px-1.5 border border-[#E2E8F0] rounded text-right tabular-nums"></td>
                                <td class="px-2 py-1.5"><input type="number" step="0.01" min="0" :name="`lines[${idx}][unit_price]`" x-model="line.unit_price" required class="w-full h-7 px-1.5 border border-[#E2E8F0] rounded text-right tabular-nums"></td>
                                <td class="px-2 py-1.5">
                                    <div class="flex gap-1">
                                        <input type="number" step="0.01" min="0" :name="`lines[${idx}][discount_value]`" x-model="line.discount_value" class="w-20 h-7 px-1 border border-[#E2E8F0] rounded text-right tabular-nums">
                                        <select :name="`lines[${idx}][discount_type]`" x-model="line.discount_type" class="w-12 h-7 border border-[#E2E8F0] rounded bg-white text-[11.5px]">
                                            <option value="percent">%</option>
                                            <option value="fixed">đ</option>
                                        </select>
                                    </div>
                                </td>
                                <td class="px-2 py-1.5">
                                    <div class="flex gap-1">
                                        <input type="number" step="0.01" min="0" max="100" :name="`lines[${idx}][tax_rate]`" x-model="line.tax_rate" class="w-14 h-7 px-1 border border-[#E2E8F0] rounded text-right tabular-nums">
                                        <select :name="`lines[${idx}][tax_type]`" x-model="line.tax_type" class="w-14 h-7 border border-[#E2E8F0] rounded bg-white text-[11px]">
                                            <option value="taxable">VAT</option>
                                            <option value="exempt">Miễn</option>
                                            <option value="non_taxable">KCT</option>
                                        </select>
                                    </div>
                                </td>
                                <td class="px-2 py-1.5 text-right">
                                    <button type="button" @click="removeLine(idx)" x-show="lines.length > 1" class="text-[#DC2626]">&times;</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </form>
</x-layouts.crm>
