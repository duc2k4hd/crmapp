@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Báo Cáo & KPI'], ['label' => 'Báo Cáo Kinh Doanh']]">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Trung Tâm Báo Cáo Kinh Doanh</h1>
            <p class="text-[12.5px] text-[#64748B]">Đối chiếu 100% từ sổ cái Doanh số, Thực thu, Công nợ &amp; Pipeline theo REPORT_FORMULAS.md</p>
        </div>
        <form method="GET" action="{{ route('reports.index') }}" class="flex items-center gap-2 text-[12.5px]">
            <input type="date" name="from" value="{{ $from }}" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
            <span>&rarr;</span>
            <input type="date" name="to" value="{{ $to }}" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
            <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white font-medium">Xem Báo Cáo</button>
        </form>
    </div>

    {{-- Khối KPI Chính --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
        <div class="bg-white border border-[#E2E8F0] rounded p-3.5">
            <div class="text-[12px] text-[#64748B]">Doanh số ghi nhận ròng</div>
            <div class="text-[20px] font-semibold text-[#16A34A] tabular-nums mt-0.5">{{ AppFormatter::money($summary['net_sales']) }}</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded p-3.5">
            <div class="text-[12px] text-[#64748B]">Thực thu trong kỳ (Verified)</div>
            <div class="text-[20px] font-semibold text-[#2563EB] tabular-nums mt-0.5">{{ AppFormatter::money($summary['collected_amount']) }}</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded p-3.5">
            <div class="text-[12px] text-[#64748B]">Tổng công nợ phải thu</div>
            <div class="text-[20px] font-semibold text-[#D97706] tabular-nums mt-0.5">{{ AppFormatter::money($summary['aging']['total']) }}</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded p-3.5">
            <div class="text-[12px] text-[#64748B]">Đơn hàng hợp lệ / KH mua</div>
            <div class="text-[20px] font-semibold tabular-nums mt-0.5">{{ $summary['orders_count'] }} / {{ $summary['distinct_buying_customers'] }}</div>
        </div>
    </div>

    {{-- Khối Pipeline & Tỷ lệ chuyển đổi --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
        <div class="bg-white border border-[#E2E8F0] rounded p-3">
            <div class="text-[11.5px] text-[#64748B]">Pipeline đang mở ({{ $summary['open_pipeline_count'] }})</div>
            <div class="text-[15px] font-semibold tabular-nums mt-0.5">{{ AppFormatter::money($summary['open_pipeline_value']) }}</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded p-3">
            <div class="text-[11.5px] text-[#64748B]">Doanh số kỳ vọng</div>
            <div class="text-[15px] font-semibold text-[#16A34A] tabular-nums mt-0.5">{{ AppFormatter::money($summary['weighted_forecast']) }}</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded p-3">
            <div class="text-[11.5px] text-[#64748B]">Tỷ lệ thắng cơ hội (Win Rate)</div>
            <div class="text-[15px] font-semibold tabular-nums mt-0.5">{{ $summary['win_rate'] }}%</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded p-3">
            <div class="text-[11.5px] text-[#64748B]">Chuyển đổi Tiềm năng</div>
            <div class="text-[15px] font-semibold tabular-nums mt-0.5">{{ $summary['lead_conversion_rate'] }}%</div>
        </div>
        <div class="bg-white border border-[#E2E8F0] rounded p-3">
            <div class="text-[11.5px] text-[#64748B]">Chuyển đổi Báo giá &rarr; Đơn</div>
            <div class="text-[15px] font-semibold tabular-nums mt-0.5">{{ $summary['quotation_conversion_rate'] }}%</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">Top Khách Hàng Theo Giá Trị Đơn Hàng</h2>
            <div class="divide-y divide-[#E2E8F0] text-[13px]">
                @forelse ($summary['top_customers'] as $tc)
                    <div class="py-2 flex justify-between gap-2">
                        <a href="{{ route('customers.show', $tc->id) }}" class="text-[#2563EB] hover:underline font-medium">{{ $tc->code }} — {{ $tc->name }}</a>
                        <span class="tabular-nums font-semibold">{{ AppFormatter::money($tc->total_ordered) }} ({{ $tc->orders_count }} đơn)</span>
                    </div>
                @empty
                    <div class="py-6 text-center text-[#64748B]">Chưa có dữ liệu đơn hàng trong kỳ.</div>
                @endforelse
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">Top Hàng Hóa Bán Chạy</h2>
            <div class="divide-y divide-[#E2E8F0] text-[13px]">
                @forelse ($summary['top_products'] as $tp)
                    <div class="py-2 flex justify-between gap-2">
                        <div>
                            <span class="font-mono text-[#64748B]">{{ $tp->sku }}</span> — <span class="font-medium">{{ $tp->name }}</span>
                        </div>
                        <span class="tabular-nums font-semibold">{{ AppFormatter::money($tp->total_value) }} (SL {{ rtrim(rtrim((string) $tp->total_qty, '0'), '.') }})</span>
                    </div>
                @empty
                    <div class="py-6 text-center text-[#64748B]">Chưa có dữ liệu hàng hóa trong kỳ.</div>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.crm>
