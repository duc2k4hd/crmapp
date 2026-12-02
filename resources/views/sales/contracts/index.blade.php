@php
    use App\Support\AppFormatter;

    $statusLabels = [
        'draft' => 'Nháp',
        'pending_approval' => 'Chờ duyệt',
        'pending_signature' => 'Chờ ký',
        'active' => 'Đang hiệu lực',
        'liquidated' => 'Đã thanh lý',
        'expired' => 'Hết hiệu lực',
        'terminated' => 'Đã chấm dứt',
        'cancelled' => 'Đã hủy',
    ];
    $typeLabels = [
        'one_time' => 'Một lần',
        'long_term' => 'Dài hạn',
        'framework' => 'Hợp đồng khung',
        'installment' => 'Theo đợt giao',
    ];
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Bán Hàng'], ['label' => 'Hợp Đồng']]">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Hợp Đồng</h1>
            <p class="text-[12.5px] text-[#64748B]">{{ number_format($contracts->total()) }} hợp đồng · Theo dõi phụ lục, hiệu lực và tiến độ đơn hàng liên kết</p>
        </div>
        <a href="{{ route('contracts.create') }}" class="h-8 px-3 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium inline-flex items-center gap-1.5">
            <x-crm.icon name="plus" class="w-4 h-4" />
            <span>Tạo Hợp Đồng</span>
        </a>
    </div>

    <x-crm.data-table
        :rows="$contracts"
        :search="$search"
        searchPlaceholder="Tìm mã HĐ, số hợp đồng, tên hợp đồng..."
        :sortBy="$sortBy"
        :sortDir="$sortDir"
        :perPage="$perPage"
        :columns="[
            ['key' => 'code', 'label' => 'Mã / Số HĐ', 'sortable' => true],
            ['key' => 'title', 'label' => 'Hợp Đồng & Khách Hàng'],
            ['key' => 'contract_type', 'label' => 'Loại HĐ'],
            ['key' => 'expiry_date', 'label' => 'Hiệu Lực', 'sortable' => true],
            ['key' => 'total_value', 'label' => 'Giá Trị HĐ', 'sortable' => true, 'align' => 'right'],
            ['key' => 'status', 'label' => 'Trạng Thái', 'sortable' => true],
            ['key' => 'actions', 'label' => 'Thao Tác', 'align' => 'right'],
        ]"
    >
        <x-slot:filters>
            <select name="status" onchange="this.form.submit()" class="h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] bg-white">
                <option value="">Tất cả trạng thái</option>
                @foreach ($statusLabels as $k => $lbl)
                    <option value="{{ $k }}" @selected($status === $k)>{{ $lbl }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        @forelse ($contracts as $ct)
            <tr class="hover:bg-[#F8FAFC] border-b border-[#E2E8F0] last:border-b-0">
                <td class="px-3 py-2 whitespace-nowrap">
                    <a href="{{ route('contracts.show', $ct) }}" class="font-mono font-medium text-[#2563EB] hover:underline">{{ $ct->code }}</a>
                    <div class="text-[11.5px] text-[#64748B] font-mono">{{ $ct->contract_number }}</div>
                </td>
                <td class="px-3 py-2 min-w-[220px]">
                    <a href="{{ route('contracts.show', $ct) }}" class="font-medium text-[#0F172A] hover:text-[#2563EB] block truncate max-w-[300px]">{{ $ct->title }}</a>
                    <div class="text-[12px] text-[#64748B]">{{ $ct->customer?->name ?? '—' }}</div>
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-[12.5px]">{{ $typeLabels[$ct->contract_type] ?? $ct->contract_type }}</td>
                <td class="px-3 py-2 whitespace-nowrap text-[12px] tabular-nums">
                    <div>{{ AppFormatter::date($ct->effective_date) }} &rarr; {{ AppFormatter::date($ct->expiry_date) }}</div>
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-right tabular-nums font-semibold">
                    {{ AppFormatter::money($ct->total_value, $ct->currency_code) }}
                </td>
                <td class="px-3 py-2 whitespace-nowrap">
                    <span class="px-2 py-0.5 text-[11.5px] rounded border border-[#E2E8F0] bg-[#F8FAFC]">{{ $statusLabels[$ct->status] ?? $ct->status }}</span>
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-right text-[12.5px]">
                    <a href="{{ route('contracts.show', $ct) }}" class="text-[#2563EB] hover:underline mr-2">Chi tiết</a>
                    <a href="{{ route('contracts.edit', $ct) }}" class="text-[#64748B] hover:text-[#0F172A]">Sửa</a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-4 py-10 text-center text-[13px] text-[#64748B]">Chưa có hợp đồng nào.</td>
            </tr>
        @endforelse
    </x-crm.data-table>
</x-layouts.crm>
