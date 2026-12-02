@php
    use App\Support\AppFormatter;

    $columns = [
        ['key' => 'code', 'label' => 'Mã', 'sortable' => true],
        ['key' => 'full_name', 'label' => 'Khách Hàng / Công Ty', 'sortable' => true],
        ['key' => 'contact', 'label' => 'Liên Hệ', 'sortable' => false],
        ['key' => 'source', 'label' => 'Nguồn', 'sortable' => false],
        ['key' => 'received_at', 'label' => 'Tiếp Nhận', 'sortable' => true],
        ['key' => 'status', 'label' => 'Trạng Thái', 'sortable' => true],
        ['key' => 'actions', 'label' => '', 'sortable' => false, 'align' => 'right'],
    ];

    $statusLabels = [
        'new' => ['Mới', 'bg-[#2563EB]/10 text-[#2563EB]'],
        'pending' => ['Chờ Xử Lý', 'bg-[#D97706]/10 text-[#D97706]'],
        'claimed' => ['Đã Tiếp Nhận', 'bg-[#38BDF8]/20 text-[#0F172A]'],
        'processing' => ['Đang Xử Lý', 'bg-[#D97706]/10 text-[#D97706]'],
        'converted' => ['Đã Chuyển Đổi', 'bg-[#16A34A]/10 text-[#16A34A]'],
        'cancelled' => ['Đã Hủy', 'bg-[#DC2626]/10 text-[#DC2626]'],
    ];
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Ao Cơ Hội']]">
    <div x-data="{ createOpen: false }">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-[20px] font-semibold text-[#0F172A]">Ao Cơ Hội</h1>
                <p class="text-[12.5px] text-[#64748B]">{{ number_format($pools->total(), 0, ',', '.') }} đầu mối tiếp nhận</p>
            </div>
            <button type="button" @click="createOpen = true" class="h-8 px-3.5 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium inline-flex items-center gap-1.5">
                <x-crm.icon name="plus" class="w-4 h-4" />
                <span>Tiếp Nhận Đầu Mối</span>
            </button>
        </div>

        <x-crm.data-table
            :columns="$columns"
            :rows="$pools"
            :search="$search"
            searchPlaceholder="Tìm mã, tên, công ty, SĐT..."
            :sortBy="$sortBy"
            :sortDir="$sortDir"
            :perPage="$perPage"
            emptyMessage="Chưa có bản ghi nào trong Ao cơ hội."
        >
            <x-slot:filters>
                <select name="status" class="h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                    <option value="">Tất cả trạng thái</option>
                    @foreach ($statusLabels as $key => [$label])
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-slot:filters>

            @foreach ($pools as $pool)
                @php([$badgeText, $badgeClass] = $statusLabels[$pool->status] ?? [$pool->status, 'bg-[#F8FAFC] text-[#64748B]'])
                <tr class="h-10 hover:bg-[#F8FAFC]">
                    <td class="px-3"><input type="checkbox" value="{{ $pool->id }}" x-model="selectedIds" class="rounded border-[#E2E8F0]"></td>
                    <td x-show="visibleColumns['code']" class="px-3 font-mono text-[12.5px] text-[#64748B]">{{ $pool->code }}</td>
                    <td x-show="visibleColumns['full_name']" class="px-3">
                        <div class="font-medium text-[#0F172A]">{{ $pool->full_name }}</div>
                        @if ($pool->company_name)
                            <div class="text-[11.5px] text-[#64748B]">{{ $pool->company_name }}</div>
                        @endif
                    </td>
                    <td x-show="visibleColumns['contact']" class="px-3 text-[12.5px]">
                        <div>{{ $pool->phone ?? '—' }}</div>
                        @if ($pool->email)
                            <div class="text-[#64748B]">{{ $pool->email }}</div>
                        @endif
                    </td>
                    <td x-show="visibleColumns['source']" class="px-3 text-[12.5px]">{{ $pool->source?->name ?? $pool->source_channel ?? '—' }}</td>
                    <td x-show="visibleColumns['received_at']" class="px-3 tabular-nums text-[12.5px] text-[#64748B]">{{ AppFormatter::datetime($pool->received_at) }}</td>
                    <td x-show="visibleColumns['status']" class="px-3">
                        <span class="px-2 py-0.5 text-[11.5px] rounded font-medium {{ $badgeClass }}">{{ $badgeText }}</span>
                    </td>
                    <td x-show="visibleColumns['actions']" class="px-3 text-right whitespace-nowrap">
                        @if (! in_array($pool->status, ['converted', 'cancelled'], true))
                            <form method="POST" action="{{ route('lead-pools.claim', $pool) }}" class="inline">
                                @csrf
                                <button type="submit" class="h-7 px-2.5 rounded bg-[#2563EB] text-white text-[12px] font-medium hover:bg-[#3B82F6]">
                                    Nhận Xử Lý
                                </button>
                            </form>
                        @elseif ($pool->converted_to_id)
                            <a href="{{ route('leads.show', $pool->converted_to_id) }}" class="text-[12.5px] text-[#2563EB] hover:underline">
                                Xem Tiềm Năng
                            </a>
                        @endif
                    </td>
                </tr>
            @endforeach

            <x-slot:mobile>
                @foreach ($pools as $pool)
                    @php([$badgeText, $badgeClass] = $statusLabels[$pool->status] ?? [$pool->status, 'bg-[#F8FAFC] text-[#64748B]'])
                    <div class="p-3 space-y-1.5 text-[13px]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-medium text-[#0F172A]">{{ $pool->full_name }}</span>
                            <span class="px-2 py-0.5 text-[11px] rounded font-medium {{ $badgeClass }}">{{ $badgeText }}</span>
                        </div>
                        <div class="text-[12px] text-[#64748B]">{{ $pool->code }} · {{ $pool->phone ?? $pool->email ?? '—' }}</div>
                        @if (! in_array($pool->status, ['converted', 'cancelled'], true))
                            <form method="POST" action="{{ route('lead-pools.claim', $pool) }}">
                                @csrf
                                <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[12px] font-medium">Nhận Xử Lý</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </x-slot:mobile>
        </x-crm.data-table>

        {{-- Modal Tiếp Nhận Ao Cơ Hội --}}
        <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 bg-[#0F172A]/40 flex items-center justify-center p-4">
            <div @click.outside="createOpen = false" class="w-full max-w-lg bg-white border border-[#E2E8F0] rounded-md p-4">
                <div class="flex items-center justify-between pb-2 mb-3 border-b border-[#E2E8F0]">
                    <h2 class="text-[15px] font-semibold">Tiếp Nhận Đầu Mối Mới</h2>
                    <button type="button" @click="createOpen = false" class="text-[#64748B]"><x-crm.icon name="x" class="w-4 h-4" /></button>
                </div>
                <form method="POST" action="{{ route('lead-pools.store') }}" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[12.5px] font-medium mb-1">Họ tên *</label>
                            <input type="text" name="full_name" required class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                        </div>
                        <div>
                            <label class="block text-[12.5px] font-medium mb-1">Công ty</label>
                            <input type="text" name="company_name" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                        </div>
                        <div>
                            <label class="block text-[12.5px] font-medium mb-1">Điện thoại</label>
                            <input type="text" name="phone" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                        </div>
                        <div>
                            <label class="block text-[12.5px] font-medium mb-1">Email</label>
                            <input type="email" name="email" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                        </div>
                        <div>
                            <label class="block text-[12.5px] font-medium mb-1">Nguồn tiếp nhận</label>
                            <select name="source_id" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                                <option value="">Chọn nguồn...</option>
                                @foreach ($sources as $src)
                                    <option value="{{ $src->id }}">{{ $src->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[12.5px] font-medium mb-1">Ưu tiên</label>
                            <select name="priority" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                                <option value="normal">Bình thường</option>
                                <option value="high">Cao</option>
                                <option value="urgent">Khẩn cấp</option>
                                <option value="low">Thấp</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[12.5px] font-medium mb-1">Nhu cầu</label>
                        <textarea name="need_description" rows="2" class="w-full p-2 border border-[#E2E8F0] rounded text-[13px]"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="createOpen = false" class="h-8 px-3 rounded border border-[#E2E8F0] text-[13px]">Hủy</button>
                        <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] text-white text-[13px] font-medium">Lưu Đầu Mối</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.crm>
