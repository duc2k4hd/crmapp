@php
    use App\Support\AppFormatter;

    $columns = [
        ['key' => 'id', 'label' => 'ID', 'sortable' => true],
        ['key' => 'created_at', 'label' => 'Thời Gian', 'sortable' => true],
        ['key' => 'action', 'label' => 'Hành Động', 'sortable' => true],
        ['key' => 'actor', 'label' => 'Người Thực Hiện', 'sortable' => false],
        ['key' => 'entity', 'label' => 'Đối Tượng', 'sortable' => false],
        ['key' => 'source', 'label' => 'Nguồn', 'sortable' => true],
        ['key' => 'ip_address', 'label' => 'IP', 'sortable' => false],
    ];
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Nhật Ký Hệ Thống']]">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Nhật Ký Hệ Thống (Audit Log)</h1>
            <p class="text-[12.5px] text-[#64748B]">Lưu vết bất biến mọi thao tác bảo mật, cài đặt và nghiệp vụ.</p>
        </div>
    </div>

    <x-crm.data-table
        :columns="$columns"
        :rows="$logs"
        :search="$search"
        searchPlaceholder="Tìm hành động, correlation ID, IP..."
        :sortBy="$sortBy"
        :sortDir="$sortDir"
        :perPage="$perPage"
        emptyMessage="Chưa có bản ghi nhật ký phù hợp."
    >
        <x-slot:filters>
            <select name="source" class="h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                <option value="">Tất cả nguồn</option>
                <option value="web" @selected($source === 'web')>Web</option>
                <option value="api" @selected($source === 'api')>API</option>
                <option value="cli" @selected($source === 'cli')>CLI</option>
                <option value="workflow" @selected($source === 'workflow')>Workflow</option>
            </select>
        </x-slot:filters>

        @foreach ($logs as $log)
            <tr class="h-9 hover:bg-[#F8FAFC]">
                <td class="px-3">
                    <input type="checkbox" value="{{ $log->id }}" x-model="selectedIds" class="rounded border-[#E2E8F0]">
                </td>
                <td x-show="visibleColumns['id']" class="px-3 tabular-nums text-[#64748B]">#{{ $log->id }}</td>
                <td x-show="visibleColumns['created_at']" class="px-3 tabular-nums whitespace-nowrap">{{ AppFormatter::datetime($log->created_at) }}</td>
                <td x-show="visibleColumns['action']" class="px-3 font-medium text-[#0F172A]">{{ $log->action }}</td>
                <td x-show="visibleColumns['actor']" class="px-3">{{ $log->actor?->name ?? 'Hệ thống' }}</td>
                <td x-show="visibleColumns['entity']" class="px-3 text-[#64748B]">
                    @if ($log->entity_type)
                        {{ class_basename($log->entity_type) }} #{{ $log->entity_id }}
                    @else
                        —
                    @endif
                </td>
                <td x-show="visibleColumns['source']" class="px-3">
                    <span class="px-1.5 py-0.5 text-[11px] rounded bg-[#F8FAFC] border border-[#E2E8F0]">{{ $log->source }}</span>
                </td>
                <td x-show="visibleColumns['ip_address']" class="px-3 tabular-nums text-[#64748B]">{{ $log->ip_address ?? '—' }}</td>
            </tr>
        @endforeach

        <x-slot:mobile>
            @foreach ($logs as $log)
                <div class="p-3 space-y-1 text-[13px]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-medium text-[#0F172A]">{{ $log->action }}</span>
                        <span class="text-[11.5px] text-[#64748B] tabular-nums">{{ AppFormatter::datetime($log->created_at) }}</span>
                    </div>
                    <div class="text-[12px] text-[#64748B]">
                        {{ $log->actor?->name ?? 'Hệ thống' }} · {{ $log->source }} · IP {{ $log->ip_address ?? '—' }}
                    </div>
                </div>
            @endforeach
        </x-slot:mobile>
    </x-crm.data-table>
</x-layouts.crm>
