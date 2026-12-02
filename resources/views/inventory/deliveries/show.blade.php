@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm
    :pageTitle="$pageTitle"
    :breadcrumb="[
        ['label' => 'Giao Hàng', 'url' => route('deliveries.index')],
        ['label' => $delivery->code],
    ]"
>
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-[20px] font-semibold">Phiếu Giao Hàng {{ $delivery->code }}</h1>
                    <span class="px-2 py-0.5 text-[12px] rounded bg-[#2563EB]/10 text-[#2563EB] font-medium">{{ $delivery->status }}</span>
                </div>
                <div class="text-[12.5px] text-[#64748B] mt-1">
                    Đơn hàng: <a href="{{ route('orders.show', $delivery->order) }}" class="text-[#2563EB] hover:underline font-medium">{{ $delivery->order->code }}</a>
                    · Khách hàng: {{ $delivery->customer?->name }}
                    · Kho xuất: {{ $delivery->warehouse?->name }}
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if (in_array($delivery->status, ['draft', 'pending_issue'], true))
                    <form method="POST" action="{{ route('deliveries.issue', $delivery) }}">
                        @csrf
                        <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[13px] font-medium">Xác Nhận Xuất Kho</button>
                    </form>
                @endif

                @if (in_array($delivery->status, ['issued', 'in_transit'], true))
                    <form method="POST" action="{{ route('deliveries.mark-delivered', $delivery) }}">
                        @csrf
                        <button type="submit" class="h-8 px-3 rounded bg-[#16A34A] text-white text-[13px] font-medium">Xác Nhận Đã Giao Khách</button>
                    </form>
                @endif
            </div>
        </div>

        @if (in_array($delivery->status, ['issued', 'in_transit', 'failed'], true))
            <form method="POST" action="{{ route('deliveries.return', $delivery) }}" class="pt-3 border-t border-[#E2E8F0] flex flex-wrap items-center gap-2 text-[12.5px]">
                @csrf
                <select name="return_warehouse_id" required class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    @foreach ($warehouses as $w)
                        <option value="{{ $w->id }}">{{ $w->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="reason" required placeholder="Lý do giao thất bại / hoàn hàng..." class="h-8 px-2.5 border border-[#E2E8F0] rounded w-64">
                <button type="submit" class="h-8 px-3 rounded border border-[#DC2626] text-[#DC2626]">Hoàn Hàng Về Kho</button>
            </form>
        @endif
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
        <h2 class="text-[14px] font-semibold mb-3">Danh Sách Hàng Hóa Giao</h2>
        <table class="w-full text-[13px] border-collapse border border-[#E2E8F0]">
            <thead class="bg-[#F8FAFC] text-[#64748B]">
                <tr>
                    <th class="px-3 py-2 text-left border-b border-[#E2E8F0]">Hàng hóa</th>
                    <th class="px-3 py-2 text-left border-b border-[#E2E8F0]">ĐVT</th>
                    <th class="px-3 py-2 text-right border-b border-[#E2E8F0]">Số lượng giao</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                @foreach ($delivery->lines as $line)
                    <tr>
                        <td class="px-3 py-2 font-medium">{{ $line->product_name_snapshot }}</td>
                        <td class="px-3 py-2">{{ $line->unit_name_snapshot }}</td>
                        <td class="px-3 py-2 text-right tabular-nums font-semibold">{{ rtrim(rtrim((string) $line->quantity, '0'), '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.crm>
