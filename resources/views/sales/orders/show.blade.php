@php
    use App\Support\AppFormatter;

    $axes = [
        ['label' => 'Đơn hàng', 'value' => $order->order_status],
        ['label' => 'Phê duyệt', 'value' => $order->approval_status],
        ['label' => 'Doanh số', 'value' => $order->sales_status],
        ['label' => 'Giao hàng', 'value' => $order->delivery_status],
        ['label' => 'Hóa đơn', 'value' => $order->invoice_status],
        ['label' => 'Thanh toán', 'value' => $order->payment_status],
        ['label' => 'Trả hàng', 'value' => $order->return_status],
    ];
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Đơn Hàng', 'url' => route('orders.index')], ['label' => $order->code]]">
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-[20px] font-semibold text-[#0F172A]">{{ $order->title }}</h1>
                    <span class="px-2 py-0.5 text-[12px] font-mono rounded bg-[#F8FAFC] border border-[#E2E8F0]">{{ $order->code }}</span>
                    @if ($order->customer_po)
                        <span class="px-2 py-0.5 text-[12px] font-mono rounded bg-[#2563EB]/10 text-[#2563EB]">PO: {{ $order->customer_po }}</span>
                    @endif
                </div>
                <div class="text-[12.5px] text-[#64748B] mt-1">
                    Khách hàng:
                    @if ($order->customer)
                        <a href="{{ route('customers.show', $order->customer) }}" class="text-[#2563EB] hover:underline font-medium">{{ $order->customer_name_snapshot ?: $order->customer->name }}</a>
                    @else
                        <span>{{ $order->customer_name_snapshot }}</span>
                    @endif
                    @if ($order->quotation)
                        · Từ báo giá: <a href="{{ route('quotations.show', $order->quotation) }}" class="text-[#2563EB] hover:underline">{{ $order->quotation->code }}</a>
                    @endif
                    @if ($order->contract)
                        · Hợp đồng: <a href="{{ route('contracts.show', $order->contract) }}" class="text-[#2563EB] hover:underline">{{ $order->contract->contract_number }}</a>
                    @endif
                    · Ngày đặt: {{ AppFormatter::date($order->order_date) }}
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($order->isEditable())
                    <a href="{{ route('orders.edit', $order) }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[13px] inline-flex items-center">Chỉnh Sửa</a>
                @endif
                <a href="{{ route('orders.print', $order) }}" target="_blank" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[13px] inline-flex items-center">In Đơn Hàng</a>

                @if (! in_array($order->order_status, ['draft', 'cancelled'], true) && $order->sales_status !== 'draft' && $order->invoice_status === 'not_invoiced')
                    <form method="POST" action="{{ route('orders.request-invoice', $order) }}">
                        @csrf
                        <button type="submit" class="h-8 px-3 rounded border border-[#2563EB] text-[#2563EB] hover:bg-[#2563EB]/10 text-[13px] font-medium">Đề Nghị Xuất Hóa Đơn</button>
                    </form>
                @endif

                @if ($order->order_status === 'draft')
                    <form method="POST" action="{{ route('orders.confirm', $order) }}">
                        @csrf
                        <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[13px] font-medium">Xác Nhận Đơn</button>
                    </form>
                @elseif ($order->order_status === 'confirmed')
                    <form method="POST" action="{{ route('orders.process', $order) }}">
                        @csrf
                        <button type="submit" class="h-8 px-3 rounded bg-[#D97706] text-white text-[13px] font-medium">Bắt Đầu Thực Hiện</button>
                    </form>
                    <form method="POST" action="{{ route('orders.complete', $order) }}">
                        @csrf
                        <button type="submit" class="h-8 px-3 rounded bg-[#16A34A] text-white text-[13px] font-medium">Hoàn Tất Đơn</button>
                    </form>
                @elseif ($order->order_status === 'processing')
                    <form method="POST" action="{{ route('orders.complete', $order) }}">
                        @csrf
                        <button type="submit" class="h-8 px-3 rounded bg-[#16A34A] text-white text-[13px] font-medium">Hoàn Tất Đơn</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- 7 Trục State Machine Độc Lập --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2 pt-3 border-t border-[#E2E8F0]">
            @foreach ($axes as $axis)
                <div class="border border-[#E2E8F0] rounded px-2.5 py-1.5 bg-[#F8FAFC]">
                    <div class="text-[11px] text-[#64748B]">{{ $axis['label'] }}</div>
                    <div class="text-[12.5px] font-semibold text-[#0F172A] truncate">{{ $axis['value'] }}</div>
                </div>
            @endforeach
        </div>

        @if ($order->order_status !== 'cancelled' && $order->order_status !== 'completed')
            <form method="POST" action="{{ route('orders.cancel', $order) }}" class="mt-3 pt-3 border-t border-[#E2E8F0] flex flex-wrap items-center gap-2">
                @csrf
                <input type="text" name="reason" required placeholder="Nhập lý do hủy đơn hàng..." class="h-8 px-2.5 border border-[#E2E8F0] rounded text-[12.5px] w-72">
                <button type="submit" class="h-8 px-3 rounded border border-[#DC2626] text-[#DC2626] hover:bg-[#DC2626]/10 text-[12.5px] font-medium">Hủy Đơn Hàng</button>
            </form>
        @elseif ($order->order_status === 'cancelled')
            <div class="mt-3 p-2.5 rounded bg-[#DC2626]/10 border border-[#DC2626]/30 text-[12.5px] text-[#DC2626]">
                Đơn hàng đã hủy lúc {{ AppFormatter::datetime($order->cancelled_at) }} · Lý do: {{ $order->cancel_reason }}
            </div>
        @endif
    </div>

    {{-- Bảng dòng hàng hóa --}}
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
        <h2 class="text-[14px] font-semibold mb-3">Chi Tiết Hàng Hóa &amp; Tiến Độ Thực Hiện</h2>
        <div class="overflow-x-auto border border-[#E2E8F0] rounded">
            <table class="w-full text-[13px] border-collapse">
                <thead class="bg-[#F8FAFC] text-[#64748B] border-b border-[#E2E8F0]">
                    <tr>
                        <th class="px-3 py-2 text-left w-10">#</th>
                        <th class="px-3 py-2 text-left">Hàng hóa</th>
                        <th class="px-3 py-2 text-left">ĐVT</th>
                        <th class="px-3 py-2 text-right">Đặt</th>
                        <th class="px-3 py-2 text-right">Đã giao</th>
                        <th class="px-3 py-2 text-right">Đơn giá</th>
                        <th class="px-3 py-2 text-right">Chiết khấu</th>
                        <th class="px-3 py-2 text-right">VAT</th>
                        <th class="px-3 py-2 text-right">Thành tiền</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @foreach ($order->lines as $idx => $line)
                        <tr>
                            <td class="px-3 py-2 text-[#64748B]">{{ $idx + 1 }}</td>
                            <td class="px-3 py-2">
                                <div class="font-medium">{{ $line->product_name_snapshot }}</div>
                                @if ($line->product_sku_snapshot)
                                    <div class="text-[11.5px] text-[#64748B] font-mono">{{ $line->product_sku_snapshot }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-2">{{ $line->unit_name_snapshot }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ rtrim(rtrim(number_format((float) $line->ordered_qty, 4, '.', ''), '0'), '.') }}</td>
                            <td class="px-3 py-2 text-right tabular-nums text-[#64748B]">{{ rtrim(rtrim(number_format((float) $line->delivered_qty, 4, '.', ''), '0'), '.') }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ AppFormatter::money($line->unit_price, $order->currency_code) }}</td>
                            <td class="px-3 py-2 text-right tabular-nums text-[#DC2626]">{{ AppFormatter::money($line->line_discount_amount, $order->currency_code) }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ AppFormatter::money($line->tax_amount, $order->currency_code) }}</td>
                            <td class="px-3 py-2 text-right tabular-nums font-semibold">{{ AppFormatter::money($line->line_total, $order->currency_code) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4 flex justify-end">
            <div class="w-full sm:w-96 bg-[#F8FAFC] border border-[#E2E8F0] rounded p-3.5 space-y-1.5 text-[13px]">
                <div class="flex justify-between"><span class="text-[#64748B]">Tổng tiền hàng</span><span class="tabular-nums">{{ AppFormatter::money($order->subtotal, $order->currency_code) }}</span></div>
                <div class="flex justify-between"><span class="text-[#64748B]">Tổng chiết khấu</span><span class="tabular-nums text-[#DC2626]">-{{ AppFormatter::money($order->discount_total, $order->currency_code) }}</span></div>
                <div class="flex justify-between"><span class="text-[#64748B]">Tiền trước thuế</span><span class="tabular-nums">{{ AppFormatter::money($order->pre_tax_total, $order->currency_code) }}</span></div>
                <div class="flex justify-between"><span class="text-[#64748B]">Thuế GTGT</span><span class="tabular-nums">{{ AppFormatter::money($order->tax_total, $order->currency_code) }}</span></div>
                <div class="flex justify-between"><span class="text-[#64748B]">Phí giao hàng</span><span class="tabular-nums">{{ AppFormatter::money($order->shipping_fee, $order->currency_code) }}</span></div>
                <div class="pt-2 border-t border-[#E2E8F0] flex justify-between text-[15px] font-semibold">
                    <span>Tổng giá trị đơn hàng</span>
                    <span class="tabular-nums text-[#2563EB]">{{ AppFormatter::money($order->grand_total, $order->currency_code) }}</span>
                </div>
                <div class="flex justify-between text-[12.5px]"><span class="text-[#64748B]">Đã thanh toán</span><span class="tabular-nums text-[#16A34A]">{{ AppFormatter::money($order->paid_amount, $order->currency_code) }}</span></div>
                <div class="flex justify-between text-[12.5px]"><span class="text-[#64748B]">Còn phải thu</span><span class="tabular-nums text-[#D97706] font-medium">{{ AppFormatter::money($order->remaining_amount, $order->currency_code) }}</span></div>
            </div>
        </div>
    </div>

    {{-- Khối Ghi Nhận Doanh Số (Phase 7) --}}
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mt-4">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h2 class="text-[14px] font-semibold text-[#0F172A]">Ghi Nhận Doanh Số (Sales Recognition Ledger)</h2>
                <div class="text-[12px] text-[#64748B]">
                    Doanh số thuần đã ghi nhận: <strong class="tabular-nums text-[#16A34A]">{{ AppFormatter::money($netRecognizedSales ?? 0, $order->currency_code) }}</strong>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($order->order_status !== 'cancelled' && in_array($order->sales_status, ['draft', 'rejected'], true))
                    <form method="POST" action="{{ route('orders.sales-recognition.request', $order) }}">
                        @csrf
                        <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[12.5px] font-medium">Đề Nghị Ghi Doanh Số</button>
                    </form>
                @endif

                @if ($order->sales_status === 'requested')
                    <form method="POST" action="{{ route('orders.sales-recognition.approve', $order) }}" class="flex items-center gap-1.5">
                        @csrf
                        <input type="date" name="recognition_date" value="{{ now(config('crm.business_timezone'))->toDateString() }}" class="h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px]">
                        <button type="submit" class="h-8 px-3 rounded bg-[#16A34A] text-white text-[12.5px] font-medium">Duyệt &amp; Ghi Doanh Số</button>
                    </form>
                    <form method="POST" action="{{ route('orders.sales-recognition.reject', $order) }}" class="flex items-center gap-1.5">
                        @csrf
                        <input type="text" name="reason" required placeholder="Lý do từ chối..." class="h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] w-40">
                        <button type="submit" class="h-8 px-3 rounded border border-[#DC2626] text-[#DC2626] text-[12.5px]">Từ Chối</button>
                    </form>
                @endif

                @if ($order->sales_status === 'recorded')
                    <form method="POST" action="{{ route('orders.sales-recognition.cancel', $order) }}" class="flex items-center gap-1.5">
                        @csrf
                        <input type="text" name="reason" required placeholder="Lý do hủy doanh số..." class="h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] w-44">
                        <button type="submit" class="h-8 px-3 rounded border border-[#DC2626] text-[#DC2626] text-[12.5px]">Hủy Doanh Số</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="divide-y divide-[#E2E8F0] text-[12.5px]">
            @forelse ($order->salesRecognitionEntries as $entry)
                <div class="py-2 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-mono font-medium">{{ $entry->entry_no }}</span>
                        · Ngày ghi: {{ AppFormatter::date($entry->recognition_date) }}
                        · Cơ sở: {{ $entry->policy_basis === 'post_tax' ? 'Sau thuế' : 'Trước thuế' }}
                        @foreach ($entry->allocations as $al)
                            <span class="ml-1 px-1.5 py-0.5 rounded bg-[#F8FAFC] border border-[#E2E8F0]">{{ $al->user?->name }}: {{ number_format((float) $al->share_percent, 2) }}%</span>
                        @endforeach
                    </div>
                    <span class="font-semibold tabular-nums text-[#16A34A]">+{{ AppFormatter::money($entry->recognized_amount, $order->currency_code) }}</span>
                </div>
            @empty
                <div class="py-4 text-center text-[#64748B]">Chưa có bút toán ghi nhận doanh số cho đơn hàng này.</div>
            @endforelse

            @foreach ($order->salesRecognitionReversals as $rev)
                <div class="py-2 flex flex-wrap items-center justify-between gap-2 text-[#DC2626]">
                    <div>Đảo / Giảm doanh số ({{ AppFormatter::date($rev->reversal_date) }}) · {{ $rev->reason }}</div>
                    <span class="font-semibold tabular-nums">-{{ AppFormatter::money($rev->reversal_amount, $order->currency_code) }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Khối Giao Hàng & Yêu Cầu Mua Hàng (Phase 8) --}}
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mt-4">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h2 class="text-[14px] font-semibold text-[#0F172A]">Giao Hàng ({{ $order->deliveries->count() }}) &amp; Yêu Cầu Mua Hàng</h2>
            @if (! in_array($order->order_status, ['draft', 'cancelled'], true))
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('orders.deliveries.create', $order) }}" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[12.5px] font-medium inline-flex items-center">
                        + Tạo Phiếu Giao Hàng
                    </a>
                    @if ($order->delivery_status !== 'not_delivered')
                        <a href="{{ route('orders.return.create', $order) }}" class="h-8 px-3 rounded border border-[#DC2626] text-[#DC2626] hover:bg-[#DC2626]/10 text-[12.5px] font-medium inline-flex items-center">
                            + Trả Lại Hàng Bán
                        </a>
                    @endif
                    @if ($warehouses->isNotEmpty())
                        <form method="POST" action="{{ route('orders.purchase-requests.store', $order) }}">
                            @csrf
                            <input type="hidden" name="warehouse_id" value="{{ $warehouses->first()->id }}">
                            <button type="submit" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[12.5px]">
                                + Tạo Yêu Cầu Mua (Thiếu Tồn)
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        </div>

        <div class="divide-y divide-[#E2E8F0] text-[13px]">
            @forelse ($order->deliveries as $del)
                <div class="py-2 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <a href="{{ route('deliveries.show', $del) }}" class="font-mono font-medium text-[#2563EB] hover:underline">{{ $del->code }}</a>
                        · Kho: {{ $del->warehouse?->name }}
                        · Trạng thái: <span class="font-medium">{{ $del->status }}</span>
                    </div>
                    <a href="{{ route('deliveries.show', $del) }}" class="text-[12.5px] text-[#2563EB] hover:underline">Xem phiếu giao</a>
                </div>
            @empty
                <div class="py-4 text-center text-[#64748B]">Chưa có phiếu giao hàng nào cho đơn hàng này.</div>
            @endforelse
        </div>
    </div>
</x-layouts.crm>
