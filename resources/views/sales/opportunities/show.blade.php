@php
    use App\Support\AppFormatter;

    $stages = $opportunity->pipeline?->stages ?? collect();
    $wonStage = $stages->firstWhere('forecast_category', 'won');
    $lostStage = $stages->firstWhere('forecast_category', 'lost');
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Cơ Hội', 'url' => route('opportunities.index')], ['label' => $opportunity->code]]">
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-[20px] font-semibold text-[#0F172A]">{{ $opportunity->name }}</h1>
                    <span class="px-2 py-0.5 text-[11.5px] rounded bg-[#F8FAFC] border border-[#E2E8F0] font-mono">{{ $opportunity->code }}</span>
                </div>
                <div class="text-[12.5px] text-[#64748B] mt-0.5">
                    Khách hàng:
                    <a href="{{ route('customers.show', $opportunity->customer) }}" class="text-[#2563EB] hover:underline font-medium">{{ $opportunity->customer->name }}</a>
                    · Dự kiến chốt: {{ AppFormatter::date($opportunity->expected_close_date) }}
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('quotations.create', ['opportunity_id' => $opportunity->id, 'customer_id' => $opportunity->customer_id]) }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[13px] font-medium inline-flex items-center">
                    + Tạo Báo Giá
                </a>
                @if ($opportunity->status === 'open')
                    @if ($wonStage)
                        <form method="POST" action="{{ route('opportunities.move-stage', $opportunity) }}">
                            @csrf
                            <input type="hidden" name="stage_id" value="{{ $wonStage->id }}">
                            <button type="submit" class="h-8 px-3 rounded bg-[#16A34A] text-white text-[13px] font-medium">
                                Đánh Dấu Thắng
                            </button>
                        </form>
                    @endif
                    @if ($lostStage)
                        <form method="POST" action="{{ route('opportunities.move-stage', $opportunity) }}" class="flex items-center gap-1.5">
                            @csrf
                            <input type="hidden" name="stage_id" value="{{ $lostStage->id }}">
                            <input type="text" name="reason" required placeholder="Lý do thua..." class="h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] w-40">
                            <button type="submit" class="h-8 px-3 rounded border border-[#DC2626] text-[#DC2626] hover:bg-[#DC2626]/10 text-[13px] font-medium">
                                Đánh Dấu Thua
                            </button>
                        </form>
                    @endif
                @else
                    <form method="POST" action="{{ route('opportunities.reopen', $opportunity) }}" class="flex items-center gap-1.5">
                        @csrf
                        <input type="text" name="reason" required placeholder="Lý do mở lại..." class="h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] w-44">
                        <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[13px] font-medium">Mở Lại Cơ Hội</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- 4 KPI Cơ Hội --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]/50">
                <div class="text-[12px] text-[#64748B]">Giá trị cơ hội</div>
                <div class="text-[18px] font-semibold tabular-nums">{{ AppFormatter::money($opportunity->official_value) }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]/50">
                <div class="text-[12px] text-[#64748B]">Xác suất thắng</div>
                <div class="text-[18px] font-semibold tabular-nums">{{ number_format((float) $opportunity->win_probability, 0) }}%</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]/50">
                <div class="text-[12px] text-[#64748B]">Doanh số kỳ vọng</div>
                <div class="text-[18px] font-semibold text-[#16A34A] tabular-nums">{{ AppFormatter::money($opportunity->weighted_value) }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]/50">
                <div class="text-[12px] text-[#64748B]">Giai đoạn hiện tại</div>
                <div class="text-[15px] font-semibold text-[#2563EB] mt-0.5">{{ $opportunity->stage?->name }}</div>
            </div>
        </div>

        {{-- Thanh chuyển giai đoạn nhanh --}}
        @if ($opportunity->status === 'open')
            <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-[#E2E8F0]">
                @foreach ($stages->where('forecast_category', 'open') as $st)
                    <form method="POST" action="{{ route('opportunities.move-stage', $opportunity) }}">
                        @csrf
                        <input type="hidden" name="stage_id" value="{{ $st->id }}">
                        <button
                            type="submit"
                            class="h-7 px-2.5 rounded text-[12px] font-medium border {{ $opportunity->stage_id === $st->id ? 'bg-[#2563EB] text-white border-[#2563EB]' : 'bg-white border-[#E2E8F0] text-[#0F172A] hover:bg-[#F8FAFC]' }}"
                        >
                            {{ $st->sort_order }}. {{ $st->name }}
                        </button>
                    </form>
                @endforeach
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        {{-- Hoạt động gắn cơ hội --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">Hoạt Động &amp; Chăm Sóc</h2>
            <form method="POST" action="{{ route('activities.store') }}" class="flex flex-wrap gap-2 mb-3">
                @csrf
                <input type="hidden" name="opportunity_id" value="{{ $opportunity->id }}">
                <input type="hidden" name="customer_id" value="{{ $opportunity->customer_id }}">
                <select name="type" class="h-8 px-2 border border-[#E2E8F0] rounded text-[12.5px] bg-white">
                    <option value="call">Cuộc gọi</option>
                    <option value="meeting">Lịch hẹn</option>
                    <option value="task">Nhiệm vụ</option>
                    <option value="email">Email</option>
                </select>
                <input type="text" name="title" required placeholder="Ghi nhận cuộc gọi / lịch hẹn..." class="flex-1 min-w-[160px] h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[12.5px] font-medium">Lưu</button>
            </form>

            <div class="divide-y divide-[#E2E8F0] text-[13px]">
                @forelse ($opportunity->activities as $act)
                    <div class="py-2 flex items-center justify-between gap-2">
                        <div>
                            <span class="px-1.5 py-0.5 text-[11px] rounded bg-[#F8FAFC] border border-[#E2E8F0] uppercase mr-1">{{ $act->type }}</span>
                            <span class="font-medium">{{ $act->title }}</span>
                        </div>
                        <span class="text-[12px] text-[#64748B] tabular-nums">{{ AppFormatter::date($act->planned_date) }}</span>
                    </div>
                @empty
                    <div class="py-6 text-center text-[#64748B]">Chưa có hoạt động nào.</div>
                @endforelse
            </div>
        </div>

        {{-- Lịch sử giai đoạn --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">Lịch Sử Chuyển Giai Đoạn</h2>
            <div class="divide-y divide-[#E2E8F0] text-[13px]">
                @foreach ($opportunity->stageHistories as $hist)
                    <div class="py-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-medium">
                                {{ $hist->fromStage?->name ?? 'Khởi tạo' }} &rarr; <span class="text-[#2563EB]">{{ $hist->toStage?->name }}</span>
                            </span>
                            <span class="text-[12px] text-[#64748B] tabular-nums">{{ AppFormatter::datetime($hist->changed_at) }}</span>
                        </div>
                        <div class="text-[11.5px] text-[#64748B]">
                            {{ $hist->changer?->name ?? 'Hệ thống' }} · Giá trị: {{ AppFormatter::money($hist->value_at_change) }}
                            @if ($hist->reason)
                                · Lý do: {{ $hist->reason }}
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.crm>
