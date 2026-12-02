@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Báo Cáo & KPI'], ['label' => 'Mục Tiêu KPI']]">
    <div class="mb-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">Mục Tiêu Kinh Doanh (KPI)</h1>
        <p class="text-[12.5px] text-[#64748B]">Tự động đo tỷ lệ hoàn thành mục tiêu trực tiếp từ sổ cái Doanh số, Thực thu &amp; Khách hàng</p>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <h2 class="text-[14px] font-semibold mb-3">Giao Mục Tiêu KPI Mới</h2>
        <form method="POST" action="{{ route('targets.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-2 text-[12.5px]">
            @csrf
            <input type="text" name="name" required placeholder="Tên mục tiêu (VD: Doanh số Tháng 12)" class="sm:col-span-2 h-8 px-2.5 border border-[#E2E8F0] rounded">
            <select name="target_type" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <option value="sales_recognition">Doanh số ghi nhận</option>
                <option value="collected_amount">Thực thu tiền</option>
                <option value="new_customers">Khách hàng mới</option>
                <option value="won_opportunities">Cơ hội thắng</option>
            </select>
            <input type="number" step="0.01" min="1" name="target_value" required placeholder="Chỉ tiêu" class="h-8 px-2 border border-[#E2E8F0] rounded tabular-nums">
            <select name="user_id" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <option value="">Toàn công ty</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="h-8 rounded bg-[#2563EB] text-white font-medium">+ Giao KPI</button>
            <input type="hidden" name="period_type" value="monthly">
            <input type="date" name="period_start" required value="{{ now(config('crm.business_timezone'))->startOfMonth()->toDateString() }}" class="sm:col-span-3 h-8 px-2 border border-[#E2E8F0] rounded">
            <input type="date" name="period_end" required value="{{ now(config('crm.business_timezone'))->endOfMonth()->toDateString() }}" class="sm:col-span-3 h-8 px-2 border border-[#E2E8F0] rounded">
        </form>
    </div>

    <div class="space-y-3">
        @forelse ($evaluatedTargets as $row)
            @php
                $t = $row['target'];
                $m = $row['metrics'];
                $isMoney = in_array($t->target_type, ['sales_recognition', 'collected_amount'], true);
            @endphp
            <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <div>
                        <span class="font-mono text-[#64748B]">{{ $t->code }}</span>
                        <span class="font-semibold text-[#0F172A] ml-1">{{ $t->name }}</span>
                        <div class="text-[12px] text-[#64748B]">
                            Kỳ: {{ AppFormatter::date($t->period_start) }} &rarr; {{ AppFormatter::date($t->period_end) }}
                            · Áp dụng: {{ $t->user?->name ?? 'Toàn công ty' }}
                        </div>
                    </div>
                    <div class="text-right tabular-nums">
                        <div class="text-[16px] font-bold text-[#2563EB]">{{ $m['attainment_percent'] }}%</div>
                        <div class="text-[12px] text-[#64748B]">
                            Đạt {{ $isMoney ? AppFormatter::money($m['actual_value']) : rtrim(rtrim($m['actual_value'], '0'), '.') }}
                            / {{ $isMoney ? AppFormatter::money($t->target_value) : rtrim(rtrim((string) $t->target_value, '0'), '.') }}
                        </div>
                    </div>
                </div>
                <div class="w-full h-2 bg-[#F8FAFC] border border-[#E2E8F0] rounded overflow-hidden">
                    <div class="h-full bg-[#2563EB]" style="width: {{ min(100, (float) $m['attainment_percent']) }}%"></div>
                </div>
            </div>
        @empty
            <div class="bg-white border border-[#E2E8F0] rounded-md p-8 text-center text-[13px] text-[#64748B]">Chưa có mục tiêu KPI nào được giao.</div>
        @endforelse
    </div>
</x-layouts.crm>
