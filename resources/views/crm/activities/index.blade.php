@php
    use App\Support\AppFormatter;

    $tabs = [
        'today' => 'Hôm Nay',
        'tomorrow' => 'Ngày Mai',
        'upcoming' => 'Sắp Tới',
        'overdue' => 'Quá Hạn',
        'completed' => 'Đã Hoàn Thành',
        'all' => 'Tất Cả',
    ];
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Công Việc & Hoạt Động']]">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Công Việc &amp; Hoạt Động Chăm Sóc</h1>
            <p class="text-[12.5px] text-[#64748B]">Tách biệt ngày kế hoạch (planned_date) và hạn chót gốc (due_date).</p>
        </div>
        <a href="{{ route('calendar.index') }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white text-[13px] inline-flex items-center">
            Xem Lịch Tháng
        </a>
    </div>

    {{-- Form tạo nhanh hoạt động --}}
    <form method="POST" action="{{ route('activities.store') }}" class="bg-white border border-[#E2E8F0] rounded-md p-3 mb-3 grid grid-cols-1 sm:grid-cols-6 gap-2">
        @csrf
        <select name="type" class="h-8 px-2 border border-[#E2E8F0] rounded text-[13px] bg-white">
            <option value="task">Nhiệm vụ</option>
            <option value="call">Cuộc gọi</option>
            <option value="meeting">Lịch hẹn</option>
            <option value="email">Email</option>
            <option value="care">Chăm sóc</option>
        </select>
        <input type="text" name="title" required placeholder="Tiêu đề công việc / cuộc gọi..." class="sm:col-span-2 h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
        <select name="customer_id" class="h-8 px-2 border border-[#E2E8F0] rounded text-[13px] bg-white">
            <option value="">Khách hàng (tùy chọn)</option>
            @foreach ($customers as $c)
                <option value="{{ $c->id }}">{{ $c->name }}</option>
            @endforeach
        </select>
        <input type="date" name="planned_date" value="{{ now(config('crm.business_timezone'))->toDateString() }}" class="h-8 px-2 border border-[#E2E8F0] rounded text-[13px]">
        <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[13px] font-medium">+ Thêm Việc</button>
    </form>

    {{-- Tabs --}}
    <div class="flex items-center gap-4 border-b border-[#E2E8F0] mb-3 overflow-x-auto text-[13px]">
        @foreach ($tabs as $tabKey => $tabLabel)
            <a
                href="{{ route('tasks.index', ['tab' => $tabKey, 'type' => $type, 'search' => $search]) }}"
                class="py-2 whitespace-nowrap border-b-2 {{ $tab === $tabKey ? 'border-[#2563EB] text-[#2563EB] font-semibold' : 'border-transparent text-[#64748B] hover:text-[#0F172A]' }}"
            >
                {{ $tabLabel }}
            </a>
        @endforeach
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md divide-y divide-[#E2E8F0]">
        @forelse ($activities as $activity)
            <div class="p-3 flex flex-wrap items-center justify-between gap-3 text-[13px]">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="px-1.5 py-0.5 text-[11px] rounded bg-[#F8FAFC] border border-[#E2E8F0] uppercase">{{ $activity->type }}</span>
                        <span class="font-medium {{ $activity->status === 'completed' ? 'line-through text-[#64748B]' : 'text-[#0F172A]' }}">
                            {{ $activity->title }}
                        </span>
                        @if ($activity->isOverdue())
                            <span class="px-1.5 py-0.5 text-[11px] rounded bg-[#DC2626]/10 text-[#DC2626] font-medium">Quá hạn</span>
                        @endif
                    </div>
                    <div class="text-[12px] text-[#64748B] mt-0.5">
                        Kế hoạch: <span class="tabular-nums">{{ AppFormatter::date($activity->planned_date) }}</span>
                        @if ($activity->due_date)
                            · Hạn chót gốc: <span class="tabular-nums">{{ AppFormatter::datetime($activity->due_date) }}</span>
                        @endif
                    </div>
                </div>

                @if ($activity->status !== 'completed')
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('activities.reschedule', $activity) }}">
                            @csrf
                            <input type="hidden" name="planned_date" value="{{ now(config('crm.business_timezone'))->addDay()->toDateString() }}">
                            <button type="submit" class="h-7 px-2.5 rounded border border-[#E2E8F0] text-[12px] hover:bg-[#F8FAFC]">
                                Dời Ngày Mai
                            </button>
                        </form>
                        <form method="POST" action="{{ route('activities.complete', $activity) }}">
                            @csrf
                            <button type="submit" class="h-7 px-2.5 rounded bg-[#16A34A] text-white text-[12px] font-medium">
                                Hoàn Thành
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div class="px-4 py-8 text-center text-[13px] text-[#64748B]">Không có công việc nào trong mục này.</div>
        @endforelse
    </div>
</x-layouts.crm>
