@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm
    :pageTitle="$pageTitle"
    :breadcrumb="[
        ['label' => 'Đơn Hàng', 'url' => route('orders.index')],
        ['label' => $order->code, 'url' => route('orders.show', $order)],
        ['label' => 'Đề Nghị Trả Hàng'],
    ]"
>
    <form method="POST" action="{{ route('orders.return.store', $order) }}" class="space-y-4">
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-[20px] font-semibold">Lập Đề Nghị Trả Hàng Cho Đơn {{ $order->code }}</h1>
                <p class="text-[12.5px] text-[#64748B]">Giá trị trả lại tính trên đơn giá, chiết khấu và thuế lịch sử của đơn hàng gốc.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('orders.show', $order) }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white text-[13px] inline-flex items-center">Quay lại</a>
                <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] text-white text-[13px] font-medium">Gửi Đề Nghị Trả Hàng</button>
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-md p-4 grid grid-cols-1 md:grid-cols-3 gap-3 text-[13px]">
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Ngày trả hàng <span class="text-[#DC2626]">*</span></label>
                <input type="date" name="return_date" required value="{{ old('return_date', now(config('crm.business_timezone'))->toDateString()) }}" class="w-full h-8 px-2 border border-[#E2E8F0] rounded">
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Lý do trả hàng</label>
                <select name="reason_type" class="w-full h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="defective">Hàng lỗi kỹ thuật</option>
                    <option value="wrong_item">Giao sai mẫu / quy cách</option>
                    <option value="damaged_in_transit">Hư hại vận chuyển</option>
                    <option value="customer_change">Khách đổi nhu cầu</option>
                    <option value="other">Lý do khác</option>
                </select>
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Phương án xử lý</label>
                <select name="handling_method" class="w-full h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="credit_note">Bù trừ công nợ</option>
                    <option value="refund">Hoàn tiền khách hàng</option>
                    <option value="exchange">Đổi hàng mới</option>
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="block text-[12px] text-[#64748B] mb-1">Ghi chú chi tiết</label>
                <input type="text" name="reason_note" value="{{ old('reason_note') }}" placeholder="Mô tả tình trạng hàng trả..." class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded">
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">Chọn Số Lượng Trả Theo Từng Dòng Đã Giao</h2>
            <table class="w-full text-[13px] border-collapse border border-[#E2E8F0]">
                <thead class="bg-[#F8FAFC] text-[#64748B]">
                    <tr>
                        <th class="px-3 py-2 text-left border-b border-[#E2E8F0]">Hàng hóa</th>
                        <th class="px-3 py-2 text-right border-b border-[#E2E8F0]">Đã giao</th>
                        <th class="px-3 py-2 text-right border-b border-[#E2E8F0]">Đã trả</th>
                        <th class="px-3 py-2 text-right border-b border-[#E2E8F0]">Còn quyền trả</th>
                        <th class="px-3 py-2 text-right border-b border-[#E2E8F0] w-36">SL trả đợt này</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @foreach ($order->lines as $line)
                        @php($returnable = bcsub((string) $line->delivered_qty, (string) $line->returned_qty, 4))
                        <tr>
                            <td class="px-3 py-2 font-medium">{{ $line->product_name_snapshot }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ rtrim(rtrim((string) $line->delivered_qty, '0'), '.') }}</td>
                            <td class="px-3 py-2 text-right tabular-nums text-[#64748B]">{{ rtrim(rtrim((string) $line->returned_qty, '0'), '.') }}</td>
                            <td class="px-3 py-2 text-right tabular-nums font-medium text-[#2563EB]">{{ rtrim(rtrim($returnable, '0'), '.') }}</td>
                            <td class="px-3 py-2 text-right">
                                <input type="number" step="0.0001" min="0" max="{{ (float) $returnable }}" name="quantities[{{ $line->id }}]" value="{{ old("quantities.{$line->id}", 0) }}" class="w-28 h-8 px-2 border border-[#E2E8F0] rounded text-right tabular-nums">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </form>
</x-layouts.crm>
