@php
    use App\Support\AppFormatter;

    $columns = [
        ['key' => 'code', 'label' => 'Mã CH', 'sortable' => true],
        ['key' => 'name', 'label' => 'Cơ Hội / Khách Hàng', 'sortable' => true],
        ['key' => 'stage', 'label' => 'Giai Đoạn', 'sortable' => false],
        ['key' => 'official_value', 'label' => 'Giá Trị', 'sortable' => true, 'align' => 'right'],
        ['key' => 'weighted_value', 'label' => 'Doanh Số Kỳ Vọng', 'sortable' => true, 'align' => 'right'],
        ['key' => 'expected_close_date', 'label' => 'Dự Kiến Chốt', 'sortable' => true],
        ['key' => 'status', 'label' => 'Trạng Thái', 'sortable' => true],
    ];
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Bán Hàng'], ['label' => 'Cơ Hội Bán Hàng']]">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Cơ Hội Bán Hàng</h1>
            <p class="text-[12.5px] text-[#64748B]">
                Đang mở: <strong class="text-[#0F172A] tabular-nums">{{ (int) ($openSummary?->total_open ?? 0) }}</strong> ·
                Pipeline: <strong class="text-[#2563EB] tabular-nums">{{ AppFormatter::money($openSummary?->total_pipeline ?? 0) }}</strong> ·
                Dự báo kỳ vọng: <strong class="text-[#16A34A] tabular-nums">{{ AppFormatter::money($openSummary?->total_forecast ?? 0) }}</strong>
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('opportunities.kanban') }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[13px] font-medium inline-flex items-center">
                Xem Kanban
            </a>
            <a href="{{ route('opportunities.create') }}" class="h-8 px-3.5 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium inline-flex items-center gap-1.5">
                <x-crm.icon name="plus" class="w-4 h-4" />
                <span>Cơ Hội</span>
            </a>
        </div>
    </div>

    <x-crm.data-table
        :columns="$columns"
        :rows="$opportunities"
        :search="$search"
        searchPlaceholder="Tìm mã, tên cơ hội, khách hàng..."
        :sortBy="$sortBy"
        :sortDir="$sortDir"
        :perPage="$perPage"
        emptyMessage="Chưa có cơ hội bán hàng nào."
    >
        <x-slot:filters>
            <select name="status" class="h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                <option value="">Tất cả trạng thái</option>
                <option value="open" @selected($status === 'open')>Đang mở</option>
                <option value="won" @selected($status === 'won')>Thành công (Won)</option>
                <option value="lost" @selected($status === 'lost')>Thất bại (Lost)</option>
            </select>
            <select name="pipeline_id" class="h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                <option value="">Tất cả quy trình</option>
                @foreach ($pipelines as $pl)
                    <option value="{{ $pl->id }}" @selected($pipelineId === $pl->id)>{{ $pl->name }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        @foreach ($opportunities as $opp)
            <tr class="h-10 hover:bg-[#F8FAFC]">
                <td class="px-3"><input type="checkbox" value="{{ $opp->id }}" x-model="selectedIds" class="rounded border-[#E2E8F0]"></td>
                <td x-show="visibleColumns['code']" class="px-3 font-mono text-[12.5px] text-[#64748B]">{{ $opp->code }}</td>
                <td x-show="visibleColumns['name']" class="px-3">
                    <a href="{{ route('opportunities.show', $opp) }}" class="font-medium text-[#2563EB] hover:underline">{{ $opp->name }}</a>
                    <div class="text-[11.5px] text-[#64748B]">{{ $opp->customer?->name }}</div>
                </td>
                <td x-show="visibleColumns['stage']" class="px-3 text-[12.5px]">
                    {{ $opp->stage?->name ?? '—' }} ({{ number_format((float) $opp->win_probability, 0) }}%)
                </td>
                <td x-show="visibleColumns['official_value']" class="px-3 text-right tabular-nums font-medium">{{ AppFormatter::money($opp->official_value) }}</td>
                <td x-show="visibleColumns['weighted_value']" class="px-3 text-right tabular-nums text-[#16A34A]">{{ AppFormatter::money($opp->weighted_value) }}</td>
                <td x-show="visibleColumns['expected_close_date']" class="px-3 tabular-nums text-[12.5px] text-[#64748B]">{{ AppFormatter::date($opp->expected_close_date) }}</td>
                <td x-show="visibleColumns['status']" class="px-3">
                    <span class="px-2 py-0.5 text-[11.5px] rounded font-medium {{ $opp->status === 'won' ? 'bg-[#16A34A]/10 text-[#16A34A]' : ($opp->status === 'lost' ? 'bg-[#DC2626]/10 text-[#DC2626]' : 'bg-[#2563EB]/10 text-[#2563EB]') }}">
                        {{ $opp->status === 'won' ? 'Thành công' : ($opp->status === 'lost' ? 'Thất bại' : 'Đang mở') }}
                    </span>
                </td>
            </tr>
        @endforeach
    </x-crm.data-table>
</x-layouts.crm>
