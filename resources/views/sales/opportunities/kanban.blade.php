@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Cơ Hội', 'url' => route('opportunities.index')], ['label' => 'Kanban Pipeline']]">
    <div
        x-data="{
            draggingId: null,
            errorMsg: '',
            async dropOnStage(stageId, isLost) {
                if (!this.draggingId) return;
                let reason = '';
                if (isLost) {
                    reason = window.prompt('Nhập lý do thất bại bắt buộc:') || '';
                    if (!reason.trim()) {
                        this.draggingId = null;
                        return;
                    }
                }
                this.errorMsg = '';
                try {
                    const res = await fetch('/opportunities/' + this.draggingId + '/move-stage', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                        },
                        body: JSON.stringify({ stage_id: stageId, reason: reason })
                    });
                    if (!res.ok) {
                        const data = await res.json();
                        this.errorMsg = data.message || 'Không thể chuyển giai đoạn.';
                    } else {
                        window.location.reload();
                    }
                } catch (e) {
                    this.errorMsg = 'Lỗi kết nối máy chủ khi chuyển giai đoạn.';
                } finally {
                    this.draggingId = null;
                }
            }
        }"
    >
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-[20px] font-semibold text-[#0F172A]">Kanban — {{ $pipeline->name }}</h1>
                <p class="text-[12.5px] text-[#64748B]">Kéo thả thẻ cơ hội giữa các cột để chuyển giai đoạn (kiểm tra điều kiện phía máy chủ).</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('opportunities.index') }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white text-[13px] inline-flex items-center">Dạng Bảng</a>
                <a href="{{ route('opportunities.create') }}" class="h-8 px-3.5 rounded bg-[#2563EB] text-white text-[13px] font-medium inline-flex items-center">+ Cơ Hội</a>
            </div>
        </div>

        <template x-if="errorMsg">
            <div class="mb-3 px-3 py-2 text-[13px] rounded border border-[#DC2626]/30 bg-[#DC2626]/10 text-[#DC2626]" x-text="errorMsg"></div>
        </template>

        <div class="flex gap-3 overflow-x-auto pb-3 crm-scrollbar">
            @foreach ($pipeline->stages as $stage)
                @php
                    $items = $opportunitiesByStage->get($stage->id, collect());
                    $stageSum = $items->reduce(fn (string $carry, $item) => bcadd($carry, (string) $item->official_value, 2), '0.00');
                @endphp
                <div
                    class="w-[270px] shrink-0 bg-white border border-[#E2E8F0] rounded-md flex flex-col max-h-[calc(100vh-190px)]"
                    @dragover.prevent
                    @drop.prevent="dropOnStage({{ $stage->id }}, {{ $stage->forecast_category === 'lost' ? 'true' : 'false' }})"
                >
                    <div class="p-2.5 border-b border-[#E2E8F0] bg-[#F8FAFC]">
                        <div class="flex items-center justify-between gap-1">
                            <span class="font-semibold text-[13px] text-[#0F172A] truncate">{{ $stage->name }}</span>
                            <span class="text-[11px] px-1.5 py-0.5 rounded bg-white border border-[#E2E8F0] tabular-nums">{{ $items->count() }}</span>
                        </div>
                        <div class="text-[11.5px] text-[#64748B] mt-0.5 tabular-nums flex justify-between">
                            <span>{{ number_format((float) $stage->default_probability, 0) }}%</span>
                            <span class="font-medium text-[#0F172A]">{{ AppFormatter::money($stageSum) }}</span>
                        </div>
                    </div>

                    <div class="p-2 space-y-2 overflow-y-auto crm-scrollbar flex-1">
                        @forelse ($items as $opp)
                            <div
                                draggable="{{ $opp->status === 'open' ? 'true' : 'false' }}"
                                @dragstart="draggingId = {{ $opp->id }}"
                                class="p-2.5 rounded border border-[#E2E8F0] bg-white hover:border-[#2563EB] cursor-grab space-y-1 text-[12.5px]"
                            >
                                <a href="{{ route('opportunities.show', $opp) }}" class="font-medium text-[#2563EB] hover:underline block truncate">
                                    {{ $opp->name }}
                                </a>
                                <div class="text-[11.5px] text-[#64748B] truncate">{{ $opp->customer?->name }}</div>
                                <div class="flex items-center justify-between pt-1 border-t border-[#E2E8F0]/60 tabular-nums">
                                    <span class="font-semibold text-[#0F172A]">{{ AppFormatter::money($opp->official_value) }}</span>
                                    <span class="text-[11px] text-[#64748B]">{{ AppFormatter::date($opp->expected_close_date) }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="py-6 text-center text-[12px] text-[#64748B]">Trống</div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.crm>
