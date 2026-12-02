@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Kho & Giao Hàng'], ['label' => 'Yêu Cầu Mua Hàng']]">
    <div class="mb-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">Yêu Cầu Mua Hàng</h1>
        <p class="text-[12.5px] text-[#64748B]">Lập tự động từ phần thiếu tồn kho của Đơn hàng · Tồn kho chỉ tăng khi xác nhận Nhập kho thực tế</p>
    </div>

    <div class="space-y-3">
        @forelse ($requests as $pr)
            <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <div>
                        <span class="font-mono font-semibold text-[#2563EB]">{{ $pr->code }}</span>
                        <span class="ml-2 px-2 py-0.5 text-[11.5px] rounded border border-[#E2E8F0] bg-[#F8FAFC]">{{ $pr->status }}</span>
                        @if ($pr->order)
                            <span class="ml-2 text-[12.5px] text-[#64748B]">
                                Đơn nguồn: <a href="{{ route('orders.show', $pr->order) }}" class="text-[#2563EB] hover:underline">{{ $pr->order->code }}</a>
                            </span>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        @if (in_array($pr->status, ['draft', 'pending_approval'], true))
                            <form method="POST" action="{{ route('purchase-requests.approve', $pr) }}">
                                @csrf
                                <button type="submit" class="h-7 px-3 rounded bg-[#2563EB] text-white text-[12px] font-medium">Phê Duyệt</button>
                            </form>
                        @endif
                        @if (in_array($pr->status, ['approved', 'ordered', 'partially_received'], true))
                            <form method="POST" action="{{ route('purchase-requests.receive', $pr) }}" class="flex items-center gap-1.5">
                                @csrf
                                <select name="warehouse_id" class="h-7 px-2 border border-[#E2E8F0] rounded text-[12px] bg-white">
                                    @foreach ($warehouses as $w)
                                        <option value="{{ $w->id }}">{{ $w->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="h-7 px-3 rounded bg-[#16A34A] text-white text-[12px] font-medium">Xác Nhận Nhập Kho</button>
                            </form>
                        @endif
                    </div>
                </div>
                <div class="text-[12.5px] divide-y divide-[#E2E8F0]">
                    @foreach ($pr->lines as $line)
                        <div class="py-1.5 flex justify-between">
                            <span>{{ $line->product_name_snapshot }}</span>
                            <span class="tabular-nums">Yêu cầu: <strong>{{ rtrim(rtrim((string) $line->requested_qty, '0'), '.') }}</strong> · Đã nhận: {{ rtrim(rtrim((string) $line->received_qty, '0'), '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="bg-white border border-[#E2E8F0] rounded-md p-8 text-center text-[13px] text-[#64748B]">
                Chưa có yêu cầu mua hàng nào.
            </div>
        @endforelse
    </div>
    <div class="mt-3">{{ $requests->links() }}</div>
</x-layouts.crm>
