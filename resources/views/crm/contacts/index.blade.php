@php
    $columns = [
        ['key' => 'code', 'label' => 'Mã LH', 'sortable' => true],
        ['key' => 'full_name', 'label' => 'Họ Tên', 'sortable' => true],
        ['key' => 'job_title', 'label' => 'Chức Danh', 'sortable' => false],
        ['key' => 'customer', 'label' => 'Khách Hàng', 'sortable' => false],
        ['key' => 'contact', 'label' => 'Điện Thoại / Email', 'sortable' => false],
        ['key' => 'status', 'label' => 'Trạng Thái', 'sortable' => true],
    ];
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Liên Hệ']]">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Liên Hệ</h1>
            <p class="text-[12.5px] text-[#64748B]">{{ number_format($contacts->total(), 0, ',', '.') }} liên hệ</p>
        </div>
        <a href="{{ route('contacts.create') }}" class="h-8 px-3.5 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium inline-flex items-center gap-1.5">
            <x-crm.icon name="plus" class="w-4 h-4" />
            <span>Liên Hệ</span>
        </a>
    </div>

    <x-crm.data-table
        :columns="$columns"
        :rows="$contacts"
        :search="$search"
        searchPlaceholder="Tìm mã, họ tên, SĐT, email..."
        :sortBy="$sortBy"
        :sortDir="$sortDir"
        :perPage="$perPage"
        emptyMessage="Chưa có liên hệ nào."
    >
        @foreach ($contacts as $contact)
            <tr class="h-10 hover:bg-[#F8FAFC]">
                <td class="px-3"><input type="checkbox" value="{{ $contact->id }}" x-model="selectedIds" class="rounded border-[#E2E8F0]"></td>
                <td x-show="visibleColumns['code']" class="px-3 font-mono text-[12.5px] text-[#64748B]">{{ $contact->code }}</td>
                <td x-show="visibleColumns['full_name']" class="px-3">
                    <a href="{{ route('contacts.show', $contact) }}" class="font-medium text-[#2563EB] hover:underline">{{ $contact->full_name }}</a>
                </td>
                <td x-show="visibleColumns['job_title']" class="px-3 text-[12.5px]">{{ $contact->job_title ?? '—' }}</td>
                <td x-show="visibleColumns['customer']" class="px-3 text-[12.5px]">
                    @if ($contact->customers->isNotEmpty())
                        <a href="{{ route('customers.show', $contact->customers->first()) }}" class="text-[#2563EB] hover:underline">
                            {{ $contact->customers->first()->name }}
                        </a>
                    @else
                        —
                    @endif
                </td>
                <td x-show="visibleColumns['contact']" class="px-3 text-[12.5px]">
                    <div>{{ $contact->phone ?? '—' }}</div>
                    @if ($contact->work_email)
                        <div class="text-[#64748B]">{{ $contact->work_email }}</div>
                    @endif
                </td>
                <td x-show="visibleColumns['status']" class="px-3 text-[12.5px]">{{ $contact->status }}</td>
            </tr>
        @endforeach
    </x-crm.data-table>
</x-layouts.crm>
