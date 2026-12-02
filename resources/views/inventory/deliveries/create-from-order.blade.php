<x-layouts.crm
    :pageTitle="$pageTitle"
    :breadcrumb="[
        ['label' => 'Đơn Hàng', 'url' => route('orders.index')],
        ['label' => $order->code, 'url' => route('orders.show', $order)],
        ['label' => 'Tạo Phiếu Giao Hàng'],
    ]"
>
    <form method="POST" action="{{ route('orders.deliveries.store', $order) }}" class="space-y-4">
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-[20px] font-semibold">Tạo Phiếu Giao Hàng Cho Đơn {{ $order->code }}</h1>
                <p class="text-[12.5px] text-[#64748B]">Hỗ trợ giao nhiều đợt — hệ thống kiểm soát không vượt quá số lượng đặt còn lại.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('orders.show', $order) }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white text-[13px] inline-flex items-center">Quay lại</a>
                <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] text-white text-[13px] font-medium">Tạo Phiếu Giao</button>
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-md p-4 grid grid-cols-1 md:grid-cols-3 gap-3 text-[13px]">
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Kho xuất hàng <span class="text-[#DC2626]">*</span></label>
                <select name="warehouse_id" required class="w-full h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    @foreach ($warehouses as $w)
                        <option value="{{ $w->id }}">{{ $w->code }} — {{ $w->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Đơn vị vận chuyển</label>
                <input type="text" name="carrier_name" value="{{ old('carrier_name') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded">
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Mã vận đơn</label>
                <input type="text" name="tracking_number" value="{{ old('tracking_number') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded">
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Người nhận</label>
                <input type="text" name="receiver_name" value="{{ old('receiver_name', $order->receiver_name) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded">
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">SĐT người nhận</label>
                <input type="text" name="receiver_phone" value="{{ old('receiver_phone', $order->receiver_phone) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded">
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Ngày giao dự kiến</label>
                <input type="date" name="expected_delivery_date" value="{{ old('expected_delivery_date', optional($order->expected_delivery_date)->toDateString()) }}" class="w-full h-8 px-2 border border-[#E2E8F0] rounded">
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">Số Lượng Giao Đợt Này</h2>
            <table class="w-full text-[13px] border-collapse border border-[#E2E8F0]">
                <thead class="bg-[#F8FAFC] text-[#64748B]">
                    <tr>
                        <th class="px-3 py-2 text-left border-b border-[#E2E8F0]">Hàng hóa</th>
                        <th class="px-3 py-2 text-right border-b border-[#E2E8F0]">SL đặt</th>
                        <th class="px-3 py-2 text-right border-b border-[#E2E8F0]">Đã giao</th>
                        <th class="px-3 py-2 text-right border-b border-[#E2E8F0]">Còn lại</th>
                        <th class="px-3 py-2 text-right border-b border-[#E2E8F0] w-36">SL giao đợt này</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @foreach ($order->lines as $line)
                        @php($rem = $line->remainingToDeliver())
                        <tr>
                            <td class="px-3 py-2 font-medium">{{ $line->product_name_snapshot }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ rtrim(rtrim((string) $line->ordered_qty, '0'), '.') }}</td>
                            <td class="px-3 py-2 text-right tabular-nums text-[#64748B]">{{ rtrim(rtrim((string) $line->delivered_qty, '0'), '.') }}</td>
                            <td class="px-3 py-2 text-right tabular-nums text-[#2563EB] font-medium">{{ rtrim(rtrim($rem, '0'), '.') }}</td>
                            <td class="px-3 py-2 text-right">
                                <input type="number" step="0.0001" min="0" max="{{ (float) $rem }}" name="quantities[{{ $line->id }}]" value="{{ old("quantities.{$line->id}", (float) $rem) }}" class="w-28 h-8 px-2 border border-[#E2E8F0] rounded text-right tabular-nums">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </form>
</x-layouts.crm>
