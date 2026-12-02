@php
    use App\Support\AppFormatter;

    $orderStatusMap = [
        'draft' => ['label' => 'Nháp', 'class' => 'bg-[#F8FAFC] text-[#64748B] border-[#E2E8F0]'],
        'confirmed' => ['label' => 'Đã xác nhận', 'class' => 'bg-[#2563EB]/10 text-[#2563EB] border-[#2563EB]/30'],
        'processing' => ['label' => 'Đang thực hiện', 'class' => 'bg-[#D97706]/10 text-[#D97706] border-[#D97706]/30'],
        'completed' => ['label' => 'Hoàn tất', 'class' => 'bg-[#16A34A]/10 text-[#16A34A] border-[#16A34A]/30'],
        'cancelled' => ['label' => 'Đã hủy', 'class' => 'bg-[#DC2626]/10 text-[#DC2626] border-[#DC2626]/30'],
    ];

    $salesStatusMap = [
        'draft' => 'Chưa ghi DS',
        'requested' => 'Đề nghị ghi DS',
        'recorded' => 'Đã ghi DS',
        'rejected' => 'Từ chối DS',
        'cancellation_requested' => 'Chờ hủy DS',
        'cancelled' => 'Đã hủy DS',
    ];

    $deliveryStatusMap = [
        'not_delivered' => 'Chưa giao',
        'partially_delivered' => 'Giao 1 phần',
        'delivered' => 'Đã giao đủ',
    ];

    $paymentStatusMap = [
        'unpaid' => 'Chưa thu',
        'partially_paid' => 'Thu 1 phần',
        'paid' => 'Đã thu đủ',
        'overpaid' => 'Thu dư',
    ];
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Bán Hàng'], ['label' => 'Đơn Hàng']]">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Đơn Hàng</h1>
            <p class="text-[12.5px] text-[#64748B]">{{ number_format($orders->total()) }} đơn hàng · Theo dõi độc lập 7 trục trạng thái nghiệp vụ</p>
        </div>
        <a href="{{ route('orders.create') }}" class="h-8 px-3 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium inline-flex items-center gap-1.5">
            <x-crm.icon name="plus" class="w-4 h-4" />
            <span>Tạo Đơn Hàng</span>
        </a>
    </div>

    <x-crm.data-table
        :rows="$orders"
        :search="$search"
        searchPlaceholder="Tìm mã đơn, số PO, tiêu đề, khách hàng..."
        :sortBy="$sortBy"
        :sortDir="$sortDir"
        :perPage="$perPage"
        :columns="[
            ['key' => 'code', 'label' => 'Mã Đơn', 'sortable' => true],
            ['key' => 'title', 'label' => 'Khách Hàng & Nội Dung'],
            ['key' => 'order_date', 'label' => 'Ngày Đặt', 'sortable' => true],
            ['key' => 'grand_total', 'label' => 'Tổng Tiền', 'sortable' => true, 'align' => 'right'],
            ['key' => 'order_status', 'label' => 'Trạng Thái Đơn / Doanh Số', 'sortable' => true],
            ['key' => 'fulfillment', 'label' => 'Giao Hàng / Thanh Toán'],
            ['key' => 'actions', 'label' => 'Thao Tác', 'align' => 'right'],
        ]"
    >
        <x-slot:filters>
            <select name="order_status" onchange="this.form.submit()" class="h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] bg-white">
                <option value="">Tất cả TT đơn</option>
                @foreach ($orderStatusMap as $k => $m)
                    <option value="{{ $k }}" @selected($orderStatus === $k)>{{ $m['label'] }}</option>
                @endforeach
            </select>
            <select name="sales_status" onchange="this.form.submit()" class="h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] bg-white">
                <option value="">Tất cả TT doanh số</option>
                @foreach ($salesStatusMap as $k => $lbl)
                    <option value="{{ $k }}" @selected($salesStatus === $k)>{{ $lbl }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        @forelse ($orders as $order)
            @php($oMeta = $orderStatusMap[$order->order_status] ?? ['label' => $order->order_status, 'class' => 'bg-[#F8FAFC] text-[#64748B] border-[#E2E8F0]'])
            <tr class="hover:bg-[#F8FAFC] border-b border-[#E2E8F0] last:border-b-0">
                <td class="px-3 py-2 whitespace-nowrap">
                    <a href="{{ route('orders.show', $order) }}" class="font-mono font-medium text-[#2563EB] hover:underline">{{ $order->code }}</a>
                    @if ($order->customer_po)
                        <div class="text-[11px] text-[#64748B] font-mono">PO: {{ $order->customer_po }}</div>
                    @endif
                </td>
                <td class="px-3 py-2 min-w-[220px]">
                    <a href="{{ route('orders.show', $order) }}" class="font-medium text-[#0F172A] hover:text-[#2563EB] block truncate max-w-[300px]">{{ $order->title }}</a>
                    <div class="text-[12px] text-[#64748B] truncate max-w-[300px]">{{ $order->customer_name_snapshot ?: ($order->customer?->name ?? '—') }}</div>
                </td>
                <td class="px-3 py-2 whitespace-nowrap tabular-nums">{{ AppFormatter::date($order->order_date) }}</td>
                <td class="px-3 py-2 whitespace-nowrap text-right tabular-nums font-semibold">
                    {{ AppFormatter::money($order->grand_total, $order->currency_code) }}
                </td>
                <td class="px-3 py-2 whitespace-nowrap">
                    <span class="inline-flex px-2 py-0.5 text-[11.5px] rounded border {{ $oMeta['class'] }}">{{ $oMeta['label'] }}</span>
                    <div class="text-[11.5px] text-[#64748B] mt-0.5">{{ $salesStatusMap[$order->sales_status] ?? $order->sales_status }}</div>
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-[12px]">
                    <div class="text-[#0F172A]">{{ $deliveryStatusMap[$order->delivery_status] ?? $order->delivery_status }}</div>
                    <div class="text-[#64748B]">{{ $paymentStatusMap[$order->payment_status] ?? $order->payment_status }}</div>
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-right text-[12.5px]">
                    <a href="{{ route('orders.show', $order) }}" class="text-[#2563EB] hover:underline mr-2">Chi tiết</a>
                    <a href="{{ route('orders.print', $order) }}" target="_blank" class="text-[#64748B] hover:text-[#0F172A]">In</a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-4 py-10 text-center text-[13px] text-[#64748B]">
                    Chưa có đơn hàng nào. Hãy tạo đơn hàng trực tiếp hoặc chuyển đổi từ Báo giá.
                </td>
            </tr>
        @endforelse
    </x-crm.data-table>
</x-layouts.crm>
