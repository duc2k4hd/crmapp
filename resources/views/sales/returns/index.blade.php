@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Bán Hàng'], ['label' => 'Trả Lại Hàng Bán']]">
    <div class="mb-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">Trả Lại Hàng Bán</h1>
        <p class="text-[12.5px] text-[#64748B]">Quy trình 4 bước: Đề nghị &rarr; Phê duyệt &rarr; Nhận &amp; kiểm hàng nhập kho &rarr; Giảm doanh số &amp; công nợ</p>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md overflow-hidden">
        <table class="w-full text-[13px] border-collapse">
            <thead class="bg-[#F8FAFC] text-[#64748B] border-b border-[#E2E8F0]">
                <tr>
                    <th class="px-3 py-2 text-left">Mã Phiếu Trả</th>
                    <th class="px-3 py-2 text-left">Đơn Hàng / Khách Hàng</th>
                    <th class="px-3 py-2 text-left">Ngày Trả</th>
                    <th class="px-3 py-2 text-right">Tổng Giá Trị Trả</th>
                    <th class="px-3 py-2 text-right">Giảm Doanh Số</th>
                    <th class="px-3 py-2 text-left">Trạng Thái</th>
                    <th class="px-3 py-2 text-right">Thao Tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                @forelse ($returns as $ret)
                    <tr class="hover:bg-[#F8FAFC]">
                        <td class="px-3 py-2 font-mono font-medium">
                            <a href="{{ route('sales-returns.show', $ret) }}" class="text-[#2563EB] hover:underline">{{ $ret->code }}</a>
                        </td>
                        <td class="px-3 py-2">
                            <a href="{{ route('orders.show', $ret->order) }}" class="text-[#2563EB] hover:underline font-medium">{{ $ret->order->code }}</a>
                            <div class="text-[12px] text-[#64748B]">{{ $ret->customer?->name }}</div>
                        </td>
                        <td class="px-3 py-2 tabular-nums">{{ AppFormatter::date($ret->return_date) }}</td>
                        <td class="px-3 py-2 text-right tabular-nums font-semibold">{{ AppFormatter::money($ret->total_return_amount) }}</td>
                        <td class="px-3 py-2 text-right tabular-nums text-[#DC2626]">-{{ AppFormatter::money($ret->sales_reversal_amount) }}</td>
                        <td class="px-3 py-2">
                            <span class="px-2 py-0.5 text-[11.5px] rounded border border-[#E2E8F0] bg-[#F8FAFC]">{{ $ret->status }}</span>
                        </td>
                        <td class="px-3 py-2 text-right">
                            <a href="{{ route('sales-returns.show', $ret) }}" class="text-[#2563EB] hover:underline">Chi tiết</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-[#64748B]">Chưa có phiếu trả lại hàng bán nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $returns->links() }}</div>
</x-layouts.crm>
