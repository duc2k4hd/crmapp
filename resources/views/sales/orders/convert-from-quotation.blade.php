@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm
    :pageTitle="$pageTitle"
    :breadcrumb="[
        ['label' => 'Báo Giá', 'url' => route('quotations.index')],
        ['label' => $quotation->code, 'url' => route('quotations.show', $quotation)],
        ['label' => 'Chuyển Thành Đơn Hàng'],
    ]"
>
    <form method="POST" action="{{ route('quotations.convert-order.store', $quotation) }}" class="space-y-4">
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-[20px] font-semibold text-[#0F172A]">Chuyển Báo Giá {{ $quotation->code }} Thành Đơn Hàng</h1>
                <p class="text-[12.5px] text-[#64748B]">Hỗ trợ chuyển đổi toàn phần hoặc từng phần — hệ thống khóa dòng chống vượt số lượng báo giá.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('quotations.show', $quotation) }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white text-[13px] inline-flex items-center">Quay lại</a>
                <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] text-white text-[13px] font-medium">Tạo Đơn Hàng</button>
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-md p-4 grid grid-cols-1 md:grid-cols-3 gap-3 text-[13px]">
            <div class="md:col-span-2">
                <label class="block text-[12px] text-[#64748B] mb-1">Tiêu đề đơn hàng</label>
                <input type="text" name="title" value="{{ old('title', "Đơn hàng từ {$quotation->code} — {$quotation->title}") }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded">
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Số PO khách hàng</label>
                <input type="text" name="customer_po" value="{{ old('customer_po') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded">
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Ngày đặt hàng <span class="text-[#DC2626]">*</span></label>
                <input type="date" name="order_date" required value="{{ old('order_date', now(config('crm.business_timezone'))->toDateString()) }}" class="w-full h-8 px-2 border border-[#E2E8F0] rounded">
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Ngày giao dự kiến</label>
                <input type="date" name="expected_delivery_date" value="{{ old('expected_delivery_date') }}" class="w-full h-8 px-2 border border-[#E2E8F0] rounded">
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Gắn vào Hợp đồng</label>
                <select name="contract_id" class="w-full h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="">-- Không gắn --</option>
                    @foreach ($contracts as $ct)
                        <option value="{{ $ct->id }}">{{ $ct->contract_number }} — {{ $ct->title }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">Chọn Số Lượng Chuyển Đổi Theo Từng Dòng</h2>
            <div class="overflow-x-auto border border-[#E2E8F0] rounded">
                <table class="w-full text-[13px] border-collapse">
                    <thead class="bg-[#F8FAFC] text-[#64748B] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="px-3 py-2 text-left">Hàng hóa</th>
                            <th class="px-3 py-2 text-right">SL báo giá</th>
                            <th class="px-3 py-2 text-right">Đã lên đơn</th>
                            <th class="px-3 py-2 text-right">Còn lại</th>
                            <th class="px-3 py-2 text-right w-36">SL chuyển đợt này</th>
                            <th class="px-3 py-2 text-right">Đơn giá</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @foreach ($quotation->currentLines as $line)
                            @php
                                $allocated = $line->activeAllocatedQty();
                                $remaining = $line->remainingQtyToConvert();
                            @endphp
                            <tr>
                                <td class="px-3 py-2">
                                    <div class="font-medium">{{ $line->product_name_snapshot }}</div>
                                    <div class="text-[11.5px] text-[#64748B] font-mono">{{ $line->product_sku_snapshot }}</div>
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ rtrim(rtrim((string) $line->quantity, '0'), '.') }}</td>
                                <td class="px-3 py-2 text-right tabular-nums text-[#64748B]">{{ rtrim(rtrim($allocated, '0'), '.') }}</td>
                                <td class="px-3 py-2 text-right tabular-nums font-medium text-[#2563EB]">{{ rtrim(rtrim($remaining, '0'), '.') }}</td>
                                <td class="px-3 py-2 text-right">
                                    <input
                                        type="number"
                                        step="0.0001"
                                        min="0"
                                        max="{{ (float) $remaining }}"
                                        name="quantities[{{ $line->id }}]"
                                        value="{{ old("quantities.{$line->id}", (float) $remaining) }}"
                                        class="w-28 h-8 px-2 border border-[#E2E8F0] rounded text-right tabular-nums"
                                    >
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ AppFormatter::money($line->unit_price, $quotation->currency_code) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </form>
</x-layouts.crm>
