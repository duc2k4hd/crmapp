@props([
    'columns' => [],
    'rows' => null,
    'search' => '',
    'searchPlaceholder' => 'Tìm kiếm...',
    'sortBy' => 'id',
    'sortDir' => 'desc',
    'perPage' => 25,
    'emptyMessage' => 'Chưa có dữ liệu phù hợp.',
    'selectable' => true,
])

@php
    $columnState = collect($columns)->mapWithKeys(fn (array $col): array => [
        $col['key'] => ! ($col['hidden'] ?? false),
    ])->all();
@endphp

<div
    class="bg-white border border-[#E2E8F0] rounded-md"
    x-data="{
        visibleColumns: @js($columnState),
        columnMenuOpen: false,
        selectedIds: [],
        allIds: @js($rows ? collect($rows->items())->pluck('id')->values()->all() : []),
        toggleAll() {
            if (this.selectedIds.length === this.allIds.length) {
                this.selectedIds = [];
            } else {
                this.selectedIds = [...this.allIds];
            }
        }
    }"
>
    {{-- Toolbar --}}
    <div class="px-3 py-2.5 border-b border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2">
        <form method="GET" class="flex flex-wrap items-center gap-2 flex-1 min-w-[220px]">
            @foreach (request()->except(['search', 'page', 'per_page']) as $paramKey => $paramVal)
                @if (is_string($paramVal))
                    <input type="hidden" name="{{ $paramKey }}" value="{{ $paramVal }}">
                @endif
            @endforeach

            <div class="relative w-full sm:w-64">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="{{ $searchPlaceholder }}"
                    class="w-full h-8 pl-8 pr-2.5 text-[13px] border border-[#E2E8F0] rounded bg-white focus:border-[#2563EB] outline-none"
                >
                <x-crm.icon name="search" class="w-3.5 h-3.5 text-[#64748B] absolute left-2.5 top-2.5" />
            </div>

            {{ $filters ?? '' }}

            <button type="submit" class="h-8 px-3 rounded border border-[#E2E8F0] bg-[#F8FAFC] hover:bg-white text-[13px] font-medium">
                Lọc
            </button>
        </form>

        <div class="flex items-center gap-2">
            <template x-if="selectedIds.length > 0">
                <span class="text-[12.5px] px-2 py-1 rounded bg-[#2563EB]/10 text-[#2563EB] font-medium tabular-nums">
                    Đã chọn <span x-text="selectedIds.length"></span> dòng
                </span>
            </template>

            <div class="relative">
                <button
                    type="button"
                    @click="columnMenuOpen = !columnMenuOpen"
                    class="h-8 px-2.5 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[13px] flex items-center gap-1.5"
                >
                    <x-crm.icon name="columns" class="w-3.5 h-3.5 text-[#64748B]" />
                    <span>Cột</span>
                </button>

                <div
                    x-show="columnMenuOpen"
                    @click.outside="columnMenuOpen = false"
                    x-cloak
                    class="absolute right-0 mt-1 w-48 bg-white border border-[#E2E8F0] rounded-md shadow-sm p-2 z-30 space-y-1"
                >
                    @foreach ($columns as $col)
                        <label class="flex items-center gap-2 text-[12.5px] px-1 py-0.5 hover:bg-[#F8FAFC] rounded cursor-pointer">
                            <input type="checkbox" x-model="visibleColumns['{{ $col['key'] }}']" class="rounded border-[#E2E8F0]">
                            <span>{{ $col['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{ $actions ?? '' }}
        </div>
    </div>

    {{-- Desktop Table --}}
    <div class="hidden md:block overflow-x-auto crm-scrollbar">
        <table class="w-full border-collapse text-left text-[13px]">
            <thead class="bg-[#F8FAFC] border-b border-[#E2E8F0] sticky top-0 z-10">
                <tr class="h-9 text-[#64748B] font-semibold">
                    @if ($selectable)
                        <th class="w-9 px-3">
                            <input type="checkbox" @click="toggleAll()" :checked="allIds.length > 0 && selectedIds.length === allIds.length" class="rounded border-[#E2E8F0]">
                        </th>
                    @endif
                    @foreach ($columns as $col)
                        <th
                            x-show="visibleColumns['{{ $col['key'] }}']"
                            class="px-3 whitespace-nowrap {{ ($col['align'] ?? 'left') === 'right' ? 'text-right' : '' }}"
                        >
                            @if (!empty($col['sortable']))
                                @php
                                    $nextDir = ($sortBy === $col['key'] && $sortDir === 'asc') ? 'desc' : 'asc';
                                @endphp
                                <a href="{{ request()->fullUrlWithQuery(['sort' => $col['key'], 'dir' => $nextDir]) }}" class="inline-flex items-center gap-1 hover:text-[#0F172A]">
                                    <span>{{ $col['label'] }}</span>
                                    @if ($sortBy === $col['key'])
                                        <span class="text-[#2563EB]">{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>
                                    @endif
                                </a>
                            @else
                                {{ $col['label'] }}
                            @endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                @if ($rows && $rows->count() > 0)
                    {{ $slot }}
                @else
                    <tr>
                        <td colspan="{{ count($columns) + ($selectable ? 1 : 0) }}" class="px-4 py-8 text-center text-[#64748B]">
                            {{ $emptyMessage }}
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    {{-- Mobile Card List --}}
    <div class="md:hidden divide-y divide-[#E2E8F0]">
        @if ($rows && $rows->count() > 0)
            {{ $mobile ?? $slot }}
        @else
            <div class="px-4 py-8 text-center text-[13px] text-[#64748B]">
                {{ $emptyMessage }}
            </div>
        @endif
    </div>

    {{-- Pagination Footer --}}
    @if ($rows)
        <div class="px-3 py-2 border-t border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2 text-[12.5px] text-[#64748B]">
            <div class="tabular-nums">
                Hiển thị {{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }} / {{ number_format($rows->total(), 0, ',', '.') }} bản ghi
            </div>
            <div class="flex items-center gap-2">
                @if ($rows->hasPages())
                    <div class="flex items-center gap-1">
                        @if ($rows->onFirstPage())
                            <span class="px-2 py-1 rounded border border-[#E2E8F0] text-[#64748B]/50">&lsaquo;</span>
                        @else
                            <a href="{{ $rows->previousPageUrl() }}" class="px-2 py-1 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[#0F172A]">&lsaquo;</a>
                        @endif
                        <span class="px-2 py-1 tabular-nums text-[#0F172A]">
                            {{ $rows->currentPage() }} / {{ $rows->lastPage() }}
                        </span>
                        @if ($rows->hasMorePages())
                            <a href="{{ $rows->nextPageUrl() }}" class="px-2 py-1 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[#0F172A]">&rsaquo;</a>
                        @else
                            <span class="px-2 py-1 rounded border border-[#E2E8F0] text-[#64748B]/50">&rsaquo;</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
