@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Tài Chính'], ['label' => 'Công Nợ & Tuổi Nợ']]">
    <div class="mb-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">Công Nợ Phải Thu &amp; Báo Cáo Tuổi Nợ</h1>
        <p class="text-[12.5px] text-[#64748B]">Một nguồn chứng từ duy nhất (chống đếm trùng) · Phân nhóm 5 bậc tuổi nợ chuẩn tài chính</p>
    </div>

    {{-- 5 Bậc Tuổi Nợ --}}
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-2.5 mb-4">
        <div class="bg-white border border-[#E2E8F0] rounded p-3">
            <div class="text-[11.5px] text-[#64748B]">Tổng phải thu</div>
            <div class="text-[16px] font-bold text-[#0F172A] tabular-nums mt-0.5">{{ AppFormatter::money($aging['total']) }}</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded p-3">
            <div class="text-[11.5px] text-[#64748B]">Chưa đến hạn</div>
            <div class="text-[15px] font-semibold text-[#16A34A] tabular-nums mt-0.5">{{ AppFormatter::money($aging['current']) }}</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded p-3">
            <div class="text-[11.5px] text-[#64748B]">Quá hạn 1–30 ngày</div>
            <div class="text-[15px] font-semibold text-[#D97706] tabular-nums mt-0.5">{{ AppFormatter::money($aging['overdue_1_30']) }}</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded p-3">
            <div class="text-[11.5px] text-[#64748B]">Quá hạn 31–60 ngày</div>
            <div class="text-[15px] font-semibold text-[#D97706] tabular-nums mt-0.5">{{ AppFormatter::money($aging['overdue_31_60']) }}</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded p-3">
            <div class="text-[11.5px] text-[#64748B]">Quá hạn 61–90 ngày</div>
            <div class="text-[15px] font-semibold text-[#DC2626] tabular-nums mt-0.5">{{ AppFormatter::money($aging['overdue_61_90']) }}</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded p-3">
            <div class="text-[11.5px] text-[#64748B]">Quá hạn &gt; 90 ngày</div>
            <div class="text-[15px] font-semibold text-[#DC2626] tabular-nums mt-0.5">{{ AppFormatter::money($aging['overdue_over_90']) }}</div>
        </div>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md overflow-hidden">
        <table class="w-full text-[13px] border-collapse">
            <thead class="bg-[#F8FAFC] text-[#64748B] border-b border-[#E2E8F0]">
                <tr>
                    <th class="px-3 py-2 text-left">Mã Công Nợ</th>
                    <th class="px-3 py-2 text-left">Khách Hàng</th>
                    <th class="px-3 py-2 text-left">Hạn TT</th>
                    <th class="px-3 py-2 text-right">Số Tiền Gốc</th>
                    <th class="px-3 py-2 text-right">Đã Thu</th>
                    <th class="px-3 py-2 text-right">Còn Phải Thu</th>
                    <th class="px-3 py-2 text-left">Trạng Thái</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                @forelse ($receivables as $r)
                    <tr class="hover:bg-[#F8FAFC]">
                        <td class="px-3 py-2 font-mono font-medium">{{ $r->code }}</td>
                        <td class="px-3 py-2">
                            <a href="{{ route('customers.show', $r->customer) }}" class="text-[#2563EB] hover:underline">{{ $r->customer?->name }}</a>
                        </td>
                        <td class="px-3 py-2 tabular-nums {{ $r->isOverdue() ? 'text-[#DC2626] font-medium' : '' }}">
                            {{ AppFormatter::date($r->due_date) }}
                            @if ($r->isOverdue())
                                <span class="text-[11px] ml-1">(Quá hạn)</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ AppFormatter::money($r->original_amount, $r->currency_code) }}</td>
                        <td class="px-3 py-2 text-right tabular-nums text-[#16A34A]">{{ AppFormatter::money($r->allocated_paid_amount, $r->currency_code) }}</td>
                        <td class="px-3 py-2 text-right tabular-nums font-semibold text-[#D97706]">{{ AppFormatter::money($r->remaining_balance, $r->currency_code) }}</td>
                        <td class="px-3 py-2">
                            <span class="px-2 py-0.5 text-[11.5px] rounded border border-[#E2E8F0] bg-[#F8FAFC]">{{ $r->status }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-[#64748B]">Chưa có khoản công nợ phải thu nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $receivables->links() }}</div>
</x-layouts.crm>
