@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Chăm Sóc Khách Hàng'], ['label' => 'Bảo Hành & Serial']]">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Quản Lý Bảo Hành &amp; Tra Cứu Serial</h1>
            <p class="text-[12.5px] text-[#64748B]">Quản lý thời hạn bảo hành theo ngày giao/kích hoạt, lịch sử sửa chữa và đổi serial</p>
        </div>
        <form method="GET" action="{{ route('warranties.index') }}" class="flex gap-1.5">
            <input type="text" name="serial" value="{{ $serial }}" placeholder="Tra cứu nhanh số Serial..." class="h-8 px-2.5 border border-[#E2E8F0] rounded text-[12.5px] bg-white w-56">
            <button type="submit" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white text-[12.5px]">Tìm</button>
        </form>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <h2 class="text-[14px] font-semibold mb-3">Cấp Phiếu Bảo Hành Mới</h2>
        <form method="POST" action="{{ route('warranties.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-2 text-[12.5px]">
            @csrf
            <select name="customer_id" required class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <option value="">-- Khách hàng --</option>
                @foreach ($customers as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
            <select name="product_id" required class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <option value="">-- Sản phẩm --</option>
                @foreach ($products as $p)
                    <option value="{{ $p->id }}">{{ $p->sku }} — {{ $p->name }}</option>
                @endforeach
            </select>
            <input type="text" name="serial_number" required placeholder="Số Serial..." class="h-8 px-2 border border-[#E2E8F0] rounded font-mono">
            <input type="date" name="delivery_date" required value="{{ now(config('crm.business_timezone'))->toDateString() }}" class="h-8 px-2 border border-[#E2E8F0] rounded">
            <input type="number" name="warranty_months" required value="12" min="1" max="120" placeholder="Số tháng" class="h-8 px-2 border border-[#E2E8F0] rounded tabular-nums">
            <button type="submit" class="h-8 rounded bg-[#2563EB] text-white font-medium">+ Cấp Bảo Hành</button>
        </form>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md overflow-hidden">
        <table class="w-full text-[13px] border-collapse">
            <thead class="bg-[#F8FAFC] text-[#64748B] border-b border-[#E2E8F0]">
                <tr>
                    <th class="px-3 py-2 text-left">Mã Phiếu BH</th>
                    <th class="px-3 py-2 text-left">Số Serial</th>
                    <th class="px-3 py-2 text-left">Sản Phẩm &amp; Khách Hàng</th>
                    <th class="px-3 py-2 text-left">Hạn Bảo Hành</th>
                    <th class="px-3 py-2 text-left">Trạng Thái</th>
                    <th class="px-3 py-2 text-right">Thao Tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                @forelse ($warranties as $w)
                    <tr class="hover:bg-[#F8FAFC]">
                        <td class="px-3 py-2 font-mono font-medium"><a href="{{ route('warranties.show', $w) }}" class="text-[#2563EB] hover:underline">{{ $w->code }}</a></td>
                        <td class="px-3 py-2 font-mono font-semibold">{{ $w->serial_number }}</td>
                        <td class="px-3 py-2">
                            <div class="font-medium">{{ $w->product?->name }}</div>
                            <div class="text-[12px] text-[#64748B]">{{ $w->customer?->name }}</div>
                        </td>
                        <td class="px-3 py-2 tabular-nums">{{ AppFormatter::date($w->delivery_date) }} &rarr; <strong>{{ AppFormatter::date($w->expires_at) }}</strong> ({{ $w->warranty_months }} tháng)</td>
                        <td class="px-3 py-2"><span class="px-2 py-0.5 text-[11.5px] rounded border border-[#E2E8F0] bg-[#F8FAFC]">{{ $w->status }}</span></td>
                        <td class="px-3 py-2 text-right"><a href="{{ route('warranties.show', $w) }}" class="text-[#2563EB] hover:underline">Chi tiết</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-[#64748B]">Chưa có phiếu bảo hành nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.crm>
