@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Chiến Dịch', 'url' => route('campaigns.index')], ['label' => $campaign->code]]">
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <h1 class="text-[20px] font-semibold">{{ $campaign->name }} <span class="font-mono text-[13px] text-[#64748B]">({{ $campaign->code }})</span></h1>
        <div class="text-[12.5px] text-[#64748B] mb-4">
            Thời gian: {{ AppFormatter::date($campaign->start_date) }} &rarr; {{ AppFormatter::date($campaign->end_date) }} · Mô hình: {{ $campaign->attribution_model }}
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-6 gap-2.5">
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[11.5px] text-[#64748B]">Chi phí thực tế</div>
                <div class="text-[15px] font-semibold tabular-nums">{{ AppFormatter::money($campaign->actual_cost) }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[11.5px] text-[#64748B]">Doanh số quy đổi</div>
                <div class="text-[15px] font-semibold text-[#16A34A] tabular-nums">{{ AppFormatter::money($metrics['attributed_sales']) }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[11.5px] text-[#64748B]">ROI</div>
                <div class="text-[15px] font-bold text-[#2563EB] tabular-nums">{{ $metrics['roi_percent'] }}%</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[11.5px] text-[#64748B]">CPL (Chi phí/TV)</div>
                <div class="text-[15px] font-semibold tabular-nums">{{ AppFormatter::money($metrics['cpl']) }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[11.5px] text-[#64748B]">CPA (Chi phí/Đơn)</div>
                <div class="text-[15px] font-semibold tabular-nums">{{ AppFormatter::money($metrics['cpa']) }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[11.5px] text-[#64748B]">Opt-in / Unsub</div>
                <div class="text-[15px] font-semibold tabular-nums">{{ $metrics['consented_count'] }} / {{ $metrics['unsubscribed_count'] }}</div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">Thành Viên Chiến Dịch ({{ $campaign->members->count() }})</h2>
            <form method="POST" action="{{ route('campaigns.members.store', $campaign) }}" class="flex gap-2 mb-3 text-[12.5px]">
                @csrf
                <input type="hidden" name="member_type" value="customer">
                <select name="member_id" required class="flex-1 h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="">-- Thêm khách hàng vào chiến dịch --</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->code }} — {{ $c->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white font-medium">+ Thêm</button>
            </form>
            <div class="divide-y divide-[#E2E8F0] text-[13px]">
                @forelse ($campaign->members as $m)
                    <div class="py-2 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-medium">{{ $m->member_name_snapshot }}</div>
                            <div class="text-[11.5px] text-[#64748B]">{{ $m->member_email_snapshot ?: '—' }} · {{ $m->consent_status }}</div>
                        </div>
                        @if ($m->consent_status !== 'unsubscribed')
                            <form method="POST" action="{{ route('campaign-members.unsubscribe', $m) }}">
                                @csrf
                                <button type="submit" class="text-[12px] text-[#DC2626] hover:underline">Hủy nhận tin</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="py-4 text-center text-[#64748B]">Chưa có thành viên nào.</div>
                @endforelse
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">Phân Bổ Doanh Số Đơn Hàng (Chống Đếm Trùng)</h2>
            <form method="POST" action="{{ route('campaigns.attribute-order', $campaign) }}" class="flex flex-wrap gap-2 mb-3 text-[12.5px]">
                @csrf
                <select name="order_id" required class="flex-1 h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="">-- Chọn đơn hàng --</option>
                    @foreach ($orders as $o)
                        <option value="{{ $o->id }}">{{ $o->code }} — {{ $o->title }} ({{ AppFormatter::money($o->pre_tax_total) }})</option>
                    @endforeach
                </select>
                <input type="number" step="0.01" min="1" max="100" name="attribution_weight" value="100" class="w-20 h-8 px-2 border border-[#E2E8F0] rounded text-right tabular-nums">
                <button type="submit" class="h-8 px-3 rounded bg-[#16A34A] text-white font-medium">Gắn (%)</button>
            </form>
            <div class="divide-y divide-[#E2E8F0] text-[13px]">
                @forelse ($campaign->attributions as $at)
                    <div class="py-2 flex justify-between">
                        <span>Đơn <a href="{{ route('orders.show', $at->order) }}" class="text-[#2563EB] hover:underline font-medium">{{ $at->order->code }}</a> ({{ number_format((float) $at->attribution_weight, 0) }}%)</span>
                        <span class="tabular-nums font-semibold text-[#16A34A]">{{ AppFormatter::money($at->attributed_sales_amount) }}</span>
                    </div>
                @empty
                    <div class="py-4 text-center text-[#64748B]">Chưa có đơn hàng quy đổi cho chiến dịch này.</div>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.crm>
