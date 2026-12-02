@php
    $columns = [
        ['key' => 'code', 'label' => 'Mã TN', 'sortable' => true],
        ['key' => 'full_name', 'label' => 'Tiềm Năng', 'sortable' => true],
        ['key' => 'contact', 'label' => 'Liên Hệ', 'sortable' => false],
        ['key' => 'source', 'label' => 'Nguồn', 'sortable' => false],
        ['key' => 'score', 'label' => 'Điểm', 'sortable' => true, 'align' => 'right'],
        ['key' => 'status', 'label' => 'Trạng Thái', 'sortable' => true],
        ['key' => 'actions', 'label' => '', 'sortable' => false, 'align' => 'right'],
    ];

    $statusLabels = [
        'uncontacted' => 'Chưa Tiếp Cận',
        'contacting' => 'Đang Liên Hệ',
        'contacted' => 'Đã Liên Hệ',
        'qualified_need' => 'Có Nhu Cầu',
        'consulting' => 'Đang Tư Vấn',
        'qualified' => 'Đủ Điều Kiện',
        'no_need' => 'Chưa Có Nhu Cầu',
        'unqualified' => 'Không Phù Hợp',
        'converted' => 'Đã Chuyển Đổi',
    ];
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Tiềm Năng']]">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Tiềm Năng</h1>
            <p class="text-[12.5px] text-[#64748B]">{{ number_format($leads->total(), 0, ',', '.') }} tiềm năng</p>
        </div>
        <a href="{{ route('leads.create') }}" class="h-8 px-3.5 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium inline-flex items-center gap-1.5">
            <x-crm.icon name="plus" class="w-4 h-4" />
            <span>Tiềm Năng</span>
        </a>
    </div>

    <x-crm.data-table
        :columns="$columns"
        :rows="$leads"
        :search="$search"
        searchPlaceholder="Tìm mã, tên, công ty, SĐT, email..."
        :sortBy="$sortBy"
        :sortDir="$sortDir"
        :perPage="$perPage"
        emptyMessage="Chưa có tiềm năng nào."
    >
        <x-slot:filters>
            <select name="status" class="h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                <option value="">Tất cả trạng thái</option>
                @foreach ($statusLabels as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="rating" class="h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                <option value="">Mức độ</option>
                <option value="hot" @selected($rating === 'hot')>Nóng (Hot)</option>
                <option value="warm" @selected($rating === 'warm')>Ấm (Warm)</option>
                <option value="cold" @selected($rating === 'cold')>Lạnh (Cold)</option>
            </select>
        </x-slot:filters>

        @foreach ($leads as $lead)
            <tr class="h-10 hover:bg-[#F8FAFC]">
                <td class="px-3"><input type="checkbox" value="{{ $lead->id }}" x-model="selectedIds" class="rounded border-[#E2E8F0]"></td>
                <td x-show="visibleColumns['code']" class="px-3 font-mono text-[12.5px] text-[#64748B]">{{ $lead->code }}</td>
                <td x-show="visibleColumns['full_name']" class="px-3">
                    <a href="{{ route('leads.show', $lead) }}" class="font-medium text-[#2563EB] hover:underline">{{ $lead->full_name }}</a>
                    @if ($lead->company_name)
                        <div class="text-[11.5px] text-[#64748B]">{{ $lead->company_name }}</div>
                    @endif
                </td>
                <td x-show="visibleColumns['contact']" class="px-3 text-[12.5px]">
                    <div>{{ $lead->phone ?? '—' }}</div>
                    @if ($lead->email)
                        <div class="text-[#64748B]">{{ $lead->email }}</div>
                    @endif
                </td>
                <td x-show="visibleColumns['source']" class="px-3 text-[12.5px]">{{ $lead->source?->name ?? '—' }}</td>
                <td x-show="visibleColumns['score']" class="px-3 text-right tabular-nums font-semibold {{ $lead->rating === 'hot' ? 'text-[#DC2626]' : ($lead->rating === 'warm' ? 'text-[#D97706]' : 'text-[#64748B]') }}">
                    {{ $lead->score }}
                </td>
                <td x-show="visibleColumns['status']" class="px-3">
                    <span class="px-2 py-0.5 text-[11.5px] rounded {{ $lead->status === 'converted' ? 'bg-[#16A34A]/10 text-[#16A34A]' : 'bg-[#F8FAFC] border border-[#E2E8F0] text-[#0F172A]' }}">
                        {{ $statusLabels[$lead->status] ?? $lead->status }}
                    </span>
                </td>
                <td x-show="visibleColumns['actions']" class="px-3 text-right whitespace-nowrap">
                    @if ($lead->status !== 'converted')
                        <a href="{{ route('leads.convert.form', $lead) }}" class="text-[12.5px] text-[#2563EB] hover:underline font-medium">Chuyển Đổi</a>
                    @else
                        <a href="{{ route('leads.show', $lead) }}" class="text-[12.5px] text-[#64748B] hover:underline">Chi Tiết</a>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-crm.data-table>
</x-layouts.crm>
