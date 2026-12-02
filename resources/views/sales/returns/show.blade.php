@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm
    :pageTitle="$pageTitle"
    :breadcrumb="[
        ['label' => 'Trả Lại Hàng Bán', 'url' => route('sales-returns.index')],
        ['label' => $salesReturn->code],
    ]"
>
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-[20px] font-semibold">Phiếu Trả Hàng {{ $salesReturn->code }}</h1>
                    <span class="px-2 py-0.5 text-[12px] rounded bg-[#2563EB]/10 text-[#2563EB] font-medium">{{ $salesReturn->status }}</span>
                </div>
                <div class="text-[12.5px] text-[#64748B] mt-1">
                    Đơn nguồn: <a href="{{ route('orders.show', $salesReturn->order) }}" class="text-[#2563EB] hover:underline font-medium">{{ $salesReturn->order->code }}</a>
                    · Khách hàng: {{ $salesReturn->customer?->name }}
                    · Ngày trả: {{ AppFormatter::date($salesReturn->return_date) }}
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if (in_array($salesReturn->status, ['draft', 'pending_approval'], true))
                    <form method="POST" action="{{ route('sales-returns.approve', $salesReturn) }}">
                        @csrf
                        <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[13px] font-medium">Bước 2: Phê Duyệt Trả Hàng</button>
                    </form>
                @endif

                @if ($salesReturn->status === 'inspecting')
                    <form method="POST" action="{{ route('sales-returns.finalize', $salesReturn) }}">
                        @csrf
                        <button type="submit" class="h-8 px-4 rounded bg-[#16A34A] text-white text-[13px] font-medium">Bước 4: Chốt Giảm Doanh Số &amp; Công Nợ</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[12px] text-[#64748B]">Tiền hàng trả (trước thuế)</div>
                <div class="text-[16px] font-semibold tabular-nums">{{ AppFormatter::money($salesReturn->subtotal_return) }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[12px] text-[#64748B]">Thuế GTGT trả lại</div>
                <div class="text-[16px] font-semibold tabular-nums">{{ AppFormatter::money($salesReturn->tax_return) }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[12px] text-[#64748B]">Tổng giá trị giảm công nợ</div>
                <div class="text-[16px] font-semibold text-[#2563EB] tabular-nums">{{ AppFormatter::money($salesReturn->total_return_amount) }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[12px] text-[#64748B]">Đã ghi giảm doanh số</div>
                <div class="text-[16px] font-semibold text-[#DC2626] tabular-nums">-{{ AppFormatter::money($salesReturn->sales_reversal_amount) }}</div>
            </div>
        </div>
    </div>

    {{-- Bước 3: Nhận hàng & Kiểm định chất lượng phân kho --}}
    @if ($salesReturn->status === 'approved')
        <div class="bg-white border border-[#2563EB]/40 rounded-md p-4 mb-4">
            <h2 class="text-[14px] font-semibold text-[#2563EB] mb-3">Bước 3: Nhận Hàng &amp; Kiểm Định Chất Lượng Nhập Kho</h2>
            <form method="POST" action="{{ route('sales-returns.receive', $salesReturn) }}" class="space-y-3 text-[13px]">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[12px] text-[#64748B] mb-1">Kho nhập hàng đạt chuẩn</label>
                        <select name="good_warehouse_id" required class="w-full h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                            @foreach ($goodWarehouses as $w)
                                <option value="{{ $w->id }}">{{ $w->code }} — {{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[12px] text-[#64748B] mb-1">Kho cách ly / hàng lỗi</label>
                        <select name="quarantine_warehouse_id" required class="w-full h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                            @foreach ($quarantineWarehouses as $w)
                                <option value="{{ $w->id }}">{{ $w->code }} — {{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <table class="w-full border-collapse border border-[#E2E8F0]">
                    <thead class="bg-[#F8FAFC] text-[#64748B]">
                        <tr>
                            <th class="px-3 py-2 text-left border-b border-[#E2E8F0]">Hàng hóa</th>
                            <th class="px-3 py-2 text-right border-b border-[#E2E8F0]">SL trả</th>
                            <th class="px-3 py-2 text-right border-b border-[#E2E8F0] w-36">SL đạt chuẩn</th>
                            <th class="px-3 py-2 text-right border-b border-[#E2E8F0] w-36">SL lỗi / hỏng</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @foreach ($salesReturn->lines as $line)
                            <tr>
                                <td class="px-3 py-2 font-medium">{{ $line->product_name_snapshot }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ rtrim(rtrim((string) $line->return_qty, '0'), '.') }}</td>
                                <td class="px-3 py-2 text-right">
                                    <input type="number" step="0.0001" min="0" name="inspection[{{ $line->id }}][passed_qty]" value="{{ (float) $line->return_qty }}" class="w-28 h-8 px-2 border border-[#E2E8F0] rounded text-right tabular-nums">
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <input type="number" step="0.0001" min="0" name="inspection[{{ $line->id }}][damaged_qty]" value="0" class="w-28 h-8 px-2 border border-[#E2E8F0] rounded text-right tabular-nums">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="flex justify-end">
                    <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] text-white font-medium">Xác Nhận Nhận Hàng &amp; Nhập Kho</button>
                </div>
            </form>
        </div>
    @endif

    <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
        <h2 class="text-[14px] font-semibold mb-3">Chi Tiết Dòng Hàng Trả Lại</h2>
        <table class="w-full text-[13px] border-collapse border border-[#E2E8F0]">
            <thead class="bg-[#F8FAFC] text-[#64748B]">
                <tr>
                    <th class="px-3 py-2 text-left border-b border-[#E2E8F0]">Hàng hóa</th>
                    <th class="px-3 py-2 text-right border-b border-[#E2E8F0]">SL trả</th>
                    <th class="px-3 py-2 text-right border-b border-[#E2E8F0]">Đạt chuẩn / Lỗi</th>
                    <th class="px-3 py-2 text-right border-b border-[#E2E8F0]">Trước thuế</th>
                    <th class="px-3 py-2 text-right border-b border-[#E2E8F0]">VAT</th>
                    <th class="px-3 py-2 text-right border-b border-[#E2E8F0]">Tổng tiền trả</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                @foreach ($salesReturn->lines as $line)
                    <tr>
                        <td class="px-3 py-2 font-medium">{{ $line->product_name_snapshot }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ rtrim(rtrim((string) $line->return_qty, '0'), '.') }}</td>
                        <td class="px-3 py-2 text-right tabular-nums text-[12px]">
                            {{ rtrim(rtrim((string) $line->passed_qty, '0'), '.') }} / {{ rtrim(rtrim((string) $line->damaged_qty, '0'), '.') }}
                        </td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ AppFormatter::money($line->return_pre_tax_amount) }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ AppFormatter::money($line->return_tax_amount) }}</td>
                        <td class="px-3 py-2 text-right tabular-nums font-semibold">{{ AppFormatter::money($line->return_total_amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.crm>
