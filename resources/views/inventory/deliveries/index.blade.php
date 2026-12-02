@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Kho & Giao Hàng'], ['label' => 'Phiếu Giao Hàng']]">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Quản Lý Giao Hàng</h1>
            <p class="text-[12.5px] text-[#64748B]">Tách bạch bước Xuất kho (trừ tồn vật lý) và Đã giao (cập nhật tiến độ đơn hàng)</p>
        </div>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md overflow-hidden">
        <table class="w-full text-[13px] border-collapse">
            <thead class="bg-[#F8FAFC] text-[#64748B] border-b border-[#E2E8F0]">
                <tr>
                    <th class="px-3 py-2 text-left">Mã Phiếu Giao</th>
                    <th class="px-3 py-2 text-left">Đơn Hàng / Khách Hàng</th>
                    <th class="px-3 py-2 text-left">Kho Xuất</th>
                    <th class="px-3 py-2 text-left">Vận Đơn</th>
                    <th class="px-3 py-2 text-left">Trạng Thái</th>
                    <th class="px-3 py-2 text-right">Thao Tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                @forelse ($deliveries as $d)
                    <tr class="hover:bg-[#F8FAFC]">
                        <td class="px-3 py-2 font-mono font-medium">
                            <a href="{{ route('deliveries.show', $d) }}" class="text-[#2563EB] hover:underline">{{ $d->code }}</a>
                        </td>
                        <td class="px-3 py-2">
                            <a href="{{ route('orders.show', $d->order) }}" class="text-[#2563EB] hover:underline font-medium">{{ $d->order->code }}</a>
                            <div class="text-[12px] text-[#64748B]">{{ $d->customer?->name }}</div>
                        </td>
                        <td class="px-3 py-2">{{ $d->warehouse?->name }}</td>
                        <td class="px-3 py-2 text-[12px]">{{ $d->carrier_name ?: '—' }} {{ $d->tracking_number ? "({$d->tracking_number})" : '' }}</td>
                        <td class="px-3 py-2">
                            <span class="px-2 py-0.5 text-[11.5px] rounded border border-[#E2E8F0] bg-[#F8FAFC]">{{ $d->status }}</span>
                        </td>
                        <td class="px-3 py-2 text-right">
                            <a href="{{ route('deliveries.show', $d) }}" class="text-[#2563EB] hover:underline">Chi tiết</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-[#64748B]">Chưa có phiếu giao hàng nào. Tạo phiếu giao từ màn hình Chi tiết Đơn hàng.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $deliveries->links() }}</div>
</x-layouts.crm>
