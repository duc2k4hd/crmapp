@php
    use App\Support\AppFormatter;

    $lifecycleLabels = [
        'draft' => ['label' => 'Nháp', 'class' => 'bg-[#F8FAFC] text-[#64748B] border-[#E2E8F0]'],
        'sent' => ['label' => 'Đã gửi khách', 'class' => 'bg-[#2563EB]/10 text-[#2563EB] border-[#2563EB]/30'],
        'negotiating' => ['label' => 'Đang đàm phán', 'class' => 'bg-[#D97706]/10 text-[#D97706] border-[#D97706]/30'],
        'accepted' => ['label' => 'Khách chấp nhận', 'class' => 'bg-[#16A34A]/10 text-[#16A34A] border-[#16A34A]/30'],
        'rejected_by_customer' => ['label' => 'Khách từ chối', 'class' => 'bg-[#DC2626]/10 text-[#DC2626] border-[#DC2626]/30'],
        'converted' => ['label' => 'Đã lên đơn', 'class' => 'bg-[#16A34A]/15 text-[#16A34A] border-[#16A34A]/40'],
        'expired' => ['label' => 'Hết hiệu lực', 'class' => 'bg-[#F8FAFC] text-[#64748B] border-[#E2E8F0]'],
        'cancelled' => ['label' => 'Đã hủy', 'class' => 'bg-[#DC2626]/10 text-[#DC2626] border-[#DC2626]/30'],
    ];

    $approvalLabels = [
        'not_submitted' => ['label' => 'Chưa trình duyệt', 'class' => 'text-[#64748B]'],
        'pending' => ['label' => 'Chờ phê duyệt', 'class' => 'text-[#D97706] font-medium'],
        'approved' => ['label' => 'Đã duyệt', 'class' => 'text-[#16A34A] font-medium'],
        'rejected' => ['label' => 'Từ chối duyệt', 'class' => 'text-[#DC2626] font-medium'],
        'withdrawn' => ['label' => 'Đã thu hồi', 'class' => 'text-[#64748B]'],
    ];
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Bán Hàng'], ['label' => 'Báo Giá']]">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Báo Giá</h1>
            <p class="text-[12.5px] text-[#64748B]">{{ number_format($quotations->total()) }} báo giá · Quản lý phiên bản, phê duyệt và gửi khách hàng</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('quotations.create') }}" class="h-8 px-3 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium inline-flex items-center gap-1.5">
                <x-crm.icon name="plus" class="w-4 h-4" />
                <span>Lập Báo Giá</span>
            </a>
        </div>
    </div>

    <x-crm.data-table
        :paginator="$quotations"
        :search="$search"
        searchPlaceholder="Tìm mã báo giá, tiêu đề, tên khách hàng..."
        :sortBy="$sortBy"
        :sortDir="$sortDir"
        :perPage="$perPage"
        :columns="[
            ['key' => 'code', 'label' => 'Mã Báo Giá', 'sortable' => true],
            ['key' => 'title', 'label' => 'Tiêu Đề & Khách Hàng'],
            ['key' => 'quotation_date', 'label' => 'Ngày Báo Giá', 'sortable' => true],
            ['key' => 'valid_until', 'label' => 'Hiệu Lực Đến', 'sortable' => true],
            ['key' => 'grand_total', 'label' => 'Tổng Tiền', 'sortable' => true, 'align' => 'right'],
            ['key' => 'lifecycle_status', 'label' => 'Trạng Thái', 'sortable' => true],
            ['key' => 'actions', 'label' => 'Thao Tác', 'align' => 'right'],
        ]"
    >
        <x-slot:filters>
            <select name="status" onchange="this.form.submit()" class="h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] bg-white">
                <option value="">Tất cả trạng thái</option>
                @foreach ($lifecycleLabels as $key => $meta)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $meta['label'] }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        @forelse ($quotations as $quote)
            @php
                $lMeta = $lifecycleLabels[$quote->lifecycle_status] ?? ['label' => $quote->lifecycle_status, 'class' => 'bg-[#F8FAFC] text-[#64748B] border-[#E2E8F0]'];
                $aMeta = $approvalLabels[$quote->approval_status] ?? ['label' => $quote->approval_status, 'class' => 'text-[#64748B]'];
            @endphp
            <tr class="hover:bg-[#F8FAFC] border-b border-[#E2E8F0] last:border-b-0">
                <td class="px-3 py-2 whitespace-nowrap">
                    <a href="{{ route('quotations.show', $quote) }}" class="font-mono font-medium text-[#2563EB] hover:underline">
                        {{ $quote->code }}
                    </a>
                    <span class="ml-1 text-[11px] px-1 py-0.5 rounded bg-[#F8FAFC] border border-[#E2E8F0] text-[#64748B]">v{{ $quote->revision_number }}</span>
                    @if ($quote->has_below_floor_price)
                        <div class="text-[11px] text-[#DC2626] mt-0.5">Dưới giá sàn</div>
                    @endif
                </td>
                <td class="px-3 py-2 min-w-[220px]">
                    <a href="{{ route('quotations.show', $quote) }}" class="font-medium text-[#0F172A] hover:text-[#2563EB] block truncate max-w-[320px]">
                        {{ $quote->title }}
                    </a>
                    <div class="text-[12px] text-[#64748B] truncate max-w-[320px]">
                        {{ $quote->customer_name_snapshot ?: ($quote->customer?->name ?? '—') }}
                    </div>
                </td>
                <td class="px-3 py-2 whitespace-nowrap tabular-nums text-[#0F172A]">
                    {{ AppFormatter::date($quote->quotation_date) }}
                </td>
                <td class="px-3 py-2 whitespace-nowrap tabular-nums {{ $quote->valid_until && $quote->valid_until->isPast() && !in_array($quote->lifecycle_status, ['accepted', 'converted'], true) ? 'text-[#DC2626]' : 'text-[#64748B]' }}">
                    {{ AppFormatter::date($quote->valid_until) }}
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-right tabular-nums font-semibold text-[#0F172A]">
                    {{ AppFormatter::money($quote->grand_total, $quote->currency_code) }}
                </td>
                <td class="px-3 py-2 whitespace-nowrap">
                    <span class="inline-flex items-center px-2 py-0.5 text-[11.5px] rounded border {{ $lMeta['class'] }}">
                        {{ $lMeta['label'] }}
                    </span>
                    <div class="text-[11.5px] mt-0.5 {{ $aMeta['class'] }}">
                        {{ $aMeta['label'] }}
                    </div>
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-right">
                    <div class="inline-flex items-center gap-2 text-[12.5px]">
                        <a href="{{ route('quotations.show', $quote) }}" class="text-[#2563EB] hover:underline">Chi tiết</a>
                        <a href="{{ route('quotations.edit', $quote) }}" class="text-[#64748B] hover:text-[#0F172A]">Sửa</a>
                        <a href="{{ route('quotations.print', $quote) }}" target="_blank" class="text-[#64748B] hover:text-[#0F172A]">In</a>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-4 py-10 text-center text-[13px] text-[#64748B]">
                    Chưa có báo giá nào. Nhấn <strong>Lập Báo Giá</strong> để tạo báo giá đầu tiên.
                </td>
            </tr>
        @endforelse
    </x-crm.data-table>
</x-layouts.crm>
