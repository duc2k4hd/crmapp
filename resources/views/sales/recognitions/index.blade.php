@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Bán Hàng'], ['label' => 'Ghi Nhận Doanh Số']]">
    <div class="mb-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">Sổ Cái Ghi Nhận Doanh Số</h1>
        <p class="text-[12.5px] text-[#64748B]">Ghi nhận doanh số bất biến (Sales Recognition Ledger) · Mọi hủy hoặc trả hàng đều sinh bút toán đối ứng (Reversal)</p>
    </div>

    {{-- KPI Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
        <div class="bg-white border border-[#E2E8F0] rounded-md p-3.5">
            <div class="text-[12px] text-[#64748B]">Tổng doanh số đã ghi (Gộp)</div>
            <div class="text-[20px] font-semibold text-[#0F172A] tabular-nums mt-0.5">{{ AppFormatter::money($grossSales) }}</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded-md p-3.5">
            <div class="text-[12px] text-[#64748B]">Tổng giảm trừ / Hủy (Reversals)</div>
            <div class="text-[20px] font-semibold text-[#DC2626] tabular-nums mt-0.5">-{{ AppFormatter::money($totalReversals) }}</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded-md p-3.5">
            <div class="text-[12px] text-[#64748B]">Doanh số thuần (Net Sales)</div>
            <div class="text-[20px] font-semibold text-[#16A34A] tabular-nums mt-0.5">{{ AppFormatter::money($netSales) }}</div>
        </div>
    </div>

    {{-- Danh sách đơn hàng đang chờ duyệt ghi doanh số --}}
    @if ($pendingOrders->isNotEmpty())
        <div class="bg-white border border-[#D97706]/40 rounded-md p-4 mb-4">
            <h2 class="text-[14px] font-semibold text-[#D97706] mb-3">Đề Nghị Ghi Doanh Số Chờ Phê Duyệt ({{ $pendingOrders->count() }})</h2>
            <div class="divide-y divide-[#E2E8F0] text-[13px]">
                @foreach ($pendingOrders as $pOrder)
                    @php($latestReq = $pOrder->salesRecognitionRequests->first())
                    <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <a href="{{ route('orders.show', $pOrder) }}" class="font-medium text-[#2563EB] hover:underline">{{ $pOrder->code }} — {{ $pOrder->title }}</a>
                            <div class="text-[12px] text-[#64748B]">
                                {{ $pOrder->customer_name_snapshot }} · Đề nghị: <strong class="tabular-nums text-[#0F172A]">{{ AppFormatter::money($latestReq?->proposed_amount ?? 0) }}</strong>
                                ({{ $latestReq?->policy_basis === 'post_tax' ? 'Sau thuế' : 'Trước thuế' }})
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('orders.sales-recognition.approve', $pOrder) }}">
                                @csrf
                                <button type="submit" class="h-7 px-3 rounded bg-[#16A34A] text-white text-[12px] font-medium">Ghi Doanh Số</button>
                            </form>
                            <a href="{{ route('orders.show', $pOrder) }}" class="h-7 px-2.5 rounded border border-[#E2E8F0] bg-white text-[12px] inline-flex items-center">Xem Chi Tiết</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Bảng Sổ Cái Bút Toán Ghi Nhận --}}
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <h2 class="text-[14px] font-semibold text-[#0F172A] mb-3">Bút Toán Ghi Nhận Doanh Số (Entries)</h2>
        <div class="overflow-x-auto border border-[#E2E8F0] rounded">
            <table class="w-full text-[13px] border-collapse">
                <thead class="bg-[#F8FAFC] text-[#64748B] border-b border-[#E2E8F0]">
                    <tr>
                        <th class="px-3 py-2 text-left">Số Bút Toán</th>
                        <th class="px-3 py-2 text-left">Ngày Ghi</th>
                        <th class="px-3 py-2 text-left">Đơn Hàng / Khách Hàng</th>
                        <th class="px-3 py-2 text-left">Phân Bổ Nhân Sự</th>
                        <th class="px-3 py-2 text-right">Doanh Số Ghi Nhận</th>
                        <th class="px-3 py-2 text-left">Trạng Thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($entries as $entry)
                        <tr>
                            <td class="px-3 py-2 font-mono font-medium">{{ $entry->entry_no }}</td>
                            <td class="px-3 py-2 tabular-nums whitespace-nowrap">{{ AppFormatter::date($entry->recognition_date) }}</td>
                            <td class="px-3 py-2">
                                <a href="{{ route('orders.show', $entry->order) }}" class="text-[#2563EB] hover:underline font-medium">{{ $entry->order->code }}</a>
                                <div class="text-[12px] text-[#64748B]">{{ $entry->customer?->name }}</div>
                            </td>
                            <td class="px-3 py-2 text-[12px]">
                                @foreach ($entry->allocations as $al)
                                    <div>{{ $al->user?->name ?? 'NV' }}: <span class="tabular-nums font-medium">{{ number_format((float) $al->share_percent, 2) }}% ({{ AppFormatter::money($al->allocated_amount) }})</span></div>
                                @endforeach
                            </td>
                            <td class="px-3 py-2 text-right tabular-nums font-semibold text-[#16A34A]">
                                {{ AppFormatter::money($entry->recognized_amount) }}
                            </td>
                            <td class="px-3 py-2">
                                <span class="px-2 py-0.5 text-[11.5px] rounded border {{ $entry->status === 'active' ? 'bg-[#16A34A]/10 text-[#16A34A] border-[#16A34A]/30' : 'bg-[#DC2626]/10 text-[#DC2626] border-[#DC2626]/30' }}">
                                    {{ $entry->status === 'active' ? 'Hiệu lực' : 'Đã đảo' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-[#64748B]">Chưa có bút toán ghi nhận doanh số nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $entries->links() }}</div>
    </div>

    {{-- Bút toán giảm trừ / hủy (Reversals) --}}
    @if ($reversals->isNotEmpty())
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold text-[#0F172A] mb-3">Bút Toán Giảm Trừ / Hủy Doanh Số (Reversals)</h2>
            <div class="divide-y divide-[#E2E8F0] text-[13px]">
                @foreach ($reversals as $rev)
                    <div class="py-2 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-mono text-[#64748B]">{{ $rev->originalEntry?->entry_no }}</span>
                            · Đơn <a href="{{ route('orders.show', $rev->order) }}" class="text-[#2563EB] hover:underline font-medium">{{ $rev->order?->code }}</a>
                            · <span class="text-[#64748B]">{{ $rev->reason }}</span>
                        </div>
                        <div class="text-right tabular-nums">
                            <span class="font-semibold text-[#DC2626]">-{{ AppFormatter::money($rev->reversal_amount) }}</span>
                            <span class="text-[12px] text-[#64748B] ml-2">{{ AppFormatter::date($rev->reversal_date) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</x-layouts.crm>
