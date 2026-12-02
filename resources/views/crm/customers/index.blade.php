@php
    use App\Support\AppFormatter;

    $columns = [
        ['key' => 'code', 'label' => 'Mã KH', 'sortable' => true],
        ['key' => 'name', 'label' => 'Tên Khách Hàng', 'sortable' => true],
        ['key' => 'sales', 'label' => 'Doanh Số', 'sortable' => false, 'align' => 'right'],
        ['key' => 'debt', 'label' => 'Công Nợ', 'sortable' => false, 'align' => 'right'],
        ['key' => 'status', 'label' => 'Trạng Thái', 'sortable' => true],
        ['key' => 'actions', 'label' => '', 'sortable' => false, 'align' => 'right'],
    ];

    $tabs = [
        'all' => 'Tất Cả',
        'new' => 'Khách Hàng Mới',
        'active' => 'Đang Giao Dịch',
        'needs_care' => 'Cần Chăm Sóc',
    ];

    $statusBadge = [
        'new' => ['Khách mới', 'text-[#2563EB]'],
        'active' => ['Đang giao dịch', 'text-[#16A34A]'],
        'needs_care' => ['Cần chăm sóc', 'text-[#D97706]'],
        'inactive' => ['Ngừng giao dịch', 'text-[#64748B]'],
        'blacklisted' => ['Hạn chế', 'text-[#DC2626]'],
    ];
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Bán Hàng'], ['label' => 'Khách Hàng']]">
    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Khách Hàng</h1>
            <p class="text-[12.5px] text-[#64748B]">{{ number_format($totalCount, 0, ',', '.') }} khách hàng</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('customers.merge.form') }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[13px] inline-flex items-center">
                Gộp Trùng
            </a>
            <a href="{{ route('customers.create') }}" class="h-8 px-3.5 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium inline-flex items-center gap-1.5">
                <x-crm.icon name="plus" class="w-4 h-4" />
                <span>Khách Hàng</span>
            </a>
        </div>
    </div>

    {{-- Quick Filter Tabs giống thiết kế tham chiếu --}}
    <div class="flex items-center gap-4 border-b border-[#E2E8F0] mb-3 overflow-x-auto text-[13px]">
        @foreach ($tabs as $tabKey => $tabLabel)
            <a
                href="{{ route('customers.index', array_filter(['tab' => $tabKey, 'search' => $search])) }}"
                class="py-2 whitespace-nowrap border-b-2 transition-colors {{ $tab === $tabKey ? 'border-[#2563EB] text-[#2563EB] font-semibold' : 'border-transparent text-[#64748B] hover:text-[#0F172A]' }}"
            >
                {{ $tabLabel }}
            </a>
        @endforeach
    </div>

    <x-crm.data-table
        :columns="$columns"
        :rows="$customers"
        :search="$search"
        searchPlaceholder="Tìm mã, tên, điện thoại, MST..."
        :sortBy="$sortBy"
        :sortDir="$sortDir"
        :perPage="$perPage"
        emptyMessage="Chưa có khách hàng nào."
    >
        @foreach ($customers as $customer)
            @php([$statusText, $statusClass] = $statusBadge[$customer->status] ?? [$customer->status, 'text-[#64748B]'])
            <tr class="h-10 hover:bg-[#F8FAFC]">
                <td class="px-3"><input type="checkbox" value="{{ $customer->id }}" x-model="selectedIds" class="rounded border-[#E2E8F0]"></td>
                <td x-show="visibleColumns['code']" class="px-3 font-mono text-[12.5px] text-[#64748B] whitespace-nowrap">{{ $customer->code }}</td>
                <td x-show="visibleColumns['name']" class="px-3">
                    <a href="{{ route('customers.show', $customer) }}" class="font-medium text-[#2563EB] hover:underline">
                        {{ $customer->name }}
                    </a>
                    @if ($customer->phone || $customer->tax_code)
                        @php($displayPhone = $customer->phone ? \App\Domains\System\Services\DataScopeService::maskPhone($customer->phone, auth()->user()) : null)
                        <div class="text-[11.5px] text-[#64748B]">
                            {{ implode(' · ', array_filter([$displayPhone, $customer->tax_code ? 'MST: '.$customer->tax_code : null])) }}
                        </div>
                    @endif
                </td>
                <td x-show="visibleColumns['sales']" class="px-3 text-right tabular-nums text-[#0F172A]">{{ AppFormatter::money(0, null, false) }}</td>
                <td x-show="visibleColumns['debt']" class="px-3 text-right tabular-nums text-[#64748B]">{{ AppFormatter::money(0, null, false) }}</td>
                <td x-show="visibleColumns['status']" class="px-3 font-medium text-[12.5px] {{ $statusClass }} whitespace-nowrap">{{ $statusText }}</td>
                <td x-show="visibleColumns['actions']" class="px-3 text-right whitespace-nowrap">
                    <a href="{{ route('customers.show', $customer) }}" class="text-[12.5px] text-[#64748B] hover:text-[#0F172A]">Chi tiết</a>
                </td>
            </tr>
        @endforeach

        <x-slot:mobile>
            @foreach ($customers as $customer)
                @php([$statusText, $statusClass] = $statusBadge[$customer->status] ?? [$customer->status, 'text-[#64748B]'])
                <a href="{{ route('customers.show', $customer) }}" class="block p-3 hover:bg-[#F8FAFC] space-y-1 text-[13px]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-medium text-[#2563EB]">{{ $customer->name }}</span>
                        <span class="text-[11.5px] font-medium {{ $statusClass }}">{{ $statusText }}</span>
                    </div>
                    <div class="text-[12px] text-[#64748B]">
                        {{ $customer->code }} · {{ $customer->phone ? \App\Domains\System\Services\DataScopeService::maskPhone($customer->phone, auth()->user()) : 'Chưa có SĐT' }}
                    </div>
                </a>
            @endforeach
        </x-slot:mobile>
    </x-crm.data-table>
</x-layouts.crm>
