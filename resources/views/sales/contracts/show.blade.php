@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Hợp Đồng', 'url' => route('contracts.index')], ['label' => $contract->code]]">
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-[20px] font-semibold text-[#0F172A]">{{ $contract->title }}</h1>
                    <span class="px-2 py-0.5 text-[12px] font-mono rounded bg-[#F8FAFC] border border-[#E2E8F0]">{{ $contract->code }} · {{ $contract->contract_number }}</span>
                    <span class="px-2 py-0.5 text-[11.5px] rounded bg-[#2563EB]/10 text-[#2563EB] font-medium">{{ $contract->status }}</span>
                </div>
                <div class="text-[12.5px] text-[#64748B] mt-1">
                    Khách hàng: <a href="{{ route('customers.show', $contract->customer) }}" class="text-[#2563EB] hover:underline font-medium">{{ $contract->customer->name }}</a>
                    · Hiệu lực: {{ AppFormatter::date($contract->effective_date) }} &rarr; {{ AppFormatter::date($contract->expiry_date) }}
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('contracts.edit', $contract) }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white text-[13px] inline-flex items-center">Chỉnh Sửa</a>
                @if (in_array($contract->status, ['draft', 'pending_approval', 'pending_signature'], true))
                    <form method="POST" action="{{ route('contracts.sign', $contract) }}">
                        @csrf
                        <button type="submit" class="h-8 px-3 rounded bg-[#16A34A] text-white text-[13px] font-medium">Xác Nhận Ký Kết</button>
                    </form>
                @endif
                @if ($contract->status === 'active')
                    <form method="POST" action="{{ route('contracts.liquidate', $contract) }}">
                        @csrf
                        <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[13px] font-medium">Thanh Lý Hợp Đồng</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- KPI Tiến độ thực hiện Hợp đồng --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-3">
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[12px] text-[#64748B]">Giá trị hợp đồng (gồm phụ lục)</div>
                <div class="text-[18px] font-semibold tabular-nums">{{ AppFormatter::money($contract->total_value, $contract->currency_code) }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[12px] text-[#64748B]">Đã đặt hàng ({{ $progress['linked_orders_count'] }} đơn)</div>
                <div class="text-[18px] font-semibold text-[#2563EB] tabular-nums">{{ AppFormatter::money($progress['linked_orders_total'], $contract->currency_code) }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[12px] text-[#64748B]">Giá trị còn lại</div>
                <div class="text-[18px] font-semibold tabular-nums">{{ AppFormatter::money($progress['remaining_value'], $contract->currency_code) }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[12px] text-[#64748B]">Tỷ lệ thực hiện</div>
                <div class="text-[18px] font-semibold text-[#16A34A] tabular-nums">{{ $progress['progress_percent'] }}%</div>
            </div>
        </div>

        @if (in_array($contract->status, ['draft', 'pending_signature', 'active'], true))
            <form method="POST" action="{{ route('contracts.terminate', $contract) }}" class="pt-3 border-t border-[#E2E8F0] flex flex-wrap items-center gap-2">
                @csrf
                <input type="text" name="reason" required placeholder="Nhập lý do chấm dứt hợp đồng..." class="h-8 px-2.5 border border-[#E2E8F0] rounded text-[12.5px] w-72">
                <button type="submit" class="h-8 px-3 rounded border border-[#DC2626] text-[#DC2626] hover:bg-[#DC2626]/10 text-[12.5px]">Chấm Dứt Hợp Đồng</button>
            </form>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        {{-- Đơn hàng liên kết --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">Đơn Hàng Thuộc Hợp Đồng ({{ $contract->orders->count() }})</h2>
            <form method="POST" action="{{ route('contracts.link-order', $contract) }}" class="flex gap-2 mb-3">
                @csrf
                <select name="order_id" required class="flex-1 h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] bg-white">
                    <option value="">-- Chọn đơn hàng của khách để gắn --</option>
                    @foreach ($linkableOrders as $lo)
                        <option value="{{ $lo->id }}">{{ $lo->code }} — {{ $lo->title }} ({{ AppFormatter::money($lo->grand_total) }})</option>
                    @endforeach
                </select>
                <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[12.5px] font-medium">Gắn Đơn</button>
            </form>

            <div class="divide-y divide-[#E2E8F0] text-[13px]">
                @forelse ($contract->orders as $ord)
                    <div class="py-2 flex items-center justify-between gap-2">
                        <div>
                            <a href="{{ route('orders.show', $ord) }}" class="font-medium text-[#2563EB] hover:underline">{{ $ord->code }} — {{ $ord->title }}</a>
                            <div class="text-[11.5px] text-[#64748B]">Ngày đặt: {{ AppFormatter::date($ord->order_date) }} · Trạng thái: {{ $ord->order_status }}</div>
                        </div>
                        <span class="font-semibold tabular-nums">{{ AppFormatter::money($ord->grand_total, $ord->currency_code) }}</span>
                    </div>
                @empty
                    <div class="py-6 text-center text-[#64748B]">Chưa có đơn hàng nào liên kết với hợp đồng này.</div>
                @endforelse
            </div>
        </div>

        {{-- Phụ lục hợp đồng --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">Phụ Lục Hợp Đồng ({{ $contract->amendments->count() }})</h2>
            <form method="POST" action="{{ route('contracts.amendments.store', $contract) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded mb-3 text-[12.5px]">
                @csrf
                <input type="text" name="amendment_number" required placeholder="Số phụ lục (VD: PL-01)" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <input type="text" name="title" required placeholder="Tên phụ lục..." class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <input type="number" step="0.01" name="value_delta" placeholder="Điều chỉnh giá trị (+/-)" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white tabular-nums">
                <input type="date" name="new_expiry_date" title="Gia hạn đến ngày (tùy chọn)" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <button type="submit" class="sm:col-span-2 h-8 rounded bg-[#2563EB] text-white font-medium">+ Thêm Phụ Lục</button>
            </form>

            <div class="divide-y divide-[#E2E8F0] text-[13px]">
                @forelse ($contract->amendments as $am)
                    <div class="py-2 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-medium">{{ $am->amendment_number }} — {{ $am->title }}</div>
                            <div class="text-[11.5px] text-[#64748B]">
                                {{ $am->new_expiry_date ? 'Gia hạn đến: '.AppFormatter::date($am->new_expiry_date) : '' }}
                                · Tạo bởi {{ $am->creator?->name ?? 'Hệ thống' }}
                            </div>
                        </div>
                        <span class="tabular-nums font-semibold {{ bccomp((string) $am->value_delta, '0', 2) >= 0 ? 'text-[#16A34A]' : 'text-[#DC2626]' }}">
                            {{ AppFormatter::money($am->value_delta, $contract->currency_code) }}
                        </span>
                    </div>
                @empty
                    <div class="py-6 text-center text-[#64748B]">Chưa có phụ lục hợp đồng nào.</div>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.crm>
