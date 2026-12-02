<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Lịch Làm Việc']]">
    <div class="mb-3 flex items-center justify-between">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Lịch Làm Việc — Tháng {{ $startOfMonth->format('m/Y') }}</h1>
            <p class="text-[12.5px] text-[#64748B]">Ngày đầu tuần: Thứ Hai</p>
        </div>
        <a href="{{ route('tasks.index') }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white text-[13px] inline-flex items-center">
            Danh Sách Công Việc
        </a>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md overflow-hidden">
        <div class="grid grid-cols-7 bg-[#F8FAFC] border-b border-[#E2E8F0] text-center text-[12px] font-semibold text-[#64748B] py-2">
            <div>T2</div><div>T3</div><div>T4</div><div>T5</div><div>T6</div><div>T7</div><div>CN</div>
        </div>
        <div class="grid grid-cols-7 divide-x divide-y divide-[#E2E8F0]">
            @php
                $leadingBlanks = $startOfMonth->dayOfWeekIso - 1;
            @endphp
            @for ($i = 0; $i < $leadingBlanks; $i++)
                <div class="min-h-[88px] bg-[#F8FAFC]/50"></div>
            @endfor

            @for ($day = 1; $day <= $startOfMonth->daysInMonth; $day++)
                @php
                    $dateKey = $startOfMonth->copy()->day($day)->toDateString();
                    $dayItems = $activitiesByDate->get($dateKey, collect());
                @endphp
                <div class="min-h-[88px] p-1.5 text-[12px]">
                    <div class="font-semibold text-[#64748B] tabular-nums mb-1">{{ $day }}</div>
                    <div class="space-y-1">
                        @foreach ($dayItems->take(3) as $item)
                            <div class="px-1.5 py-0.5 rounded bg-[#2563EB]/10 text-[#2563EB] truncate" title="{{ $item->title }}">
                                {{ $item->title }}
                            </div>
                        @endforeach
                        @if ($dayItems->count() > 3)
                            <div class="text-[11px] text-[#64748B]">+{{ $dayItems->count() - 3 }} việc khác</div>
                        @endif
                    </div>
                </div>
            @endfor
        </div>
    </div>
</x-layouts.crm>
