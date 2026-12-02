@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Trung Tâm Thông Báo']]">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-[20px] font-semibold text-[#0F172A]">Trung Tâm Thông Báo</h1>
            <p class="text-[12.5px] text-[#64748B]">Theo dõi nhắc việc và cảnh báo vận hành ({{ $unreadCount }} chưa đọc).</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('notifications.index', ['filter' => 'all']) }}" class="h-8 px-3 rounded border border-[#E2E8F0] text-[13px] inline-flex items-center {{ $filter === 'all' ? 'bg-[#2563EB]/10 text-[#2563EB] font-medium' : 'bg-white' }}">
                Tất cả
            </a>
            <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="h-8 px-3 rounded border border-[#E2E8F0] text-[13px] inline-flex items-center {{ $filter === 'unread' ? 'bg-[#2563EB]/10 text-[#2563EB] font-medium' : 'bg-white' }}">
                Chưa đọc
            </a>
            <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                @csrf
                <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[13px] font-medium">
                    Đánh Dấu Tất Cả Đã Đọc
                </button>
            </form>
        </div>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md divide-y divide-[#E2E8F0]">
        @forelse ($notifications as $notification)
            <div class="p-3 flex items-start justify-between gap-3 {{ $notification->read_at === null ? 'bg-[#2563EB]/[0.03]' : '' }}">
                <div class="min-w-0">
                    <div class="text-[13.5px] font-medium text-[#0F172A]">
                        {{ $notification->data['title'] ?? $notification->type }}
                    </div>
                    <div class="text-[12.5px] text-[#64748B] mt-0.5">
                        {{ $notification->data['message'] ?? '' }}
                    </div>
                </div>
                <div class="text-[12px] text-[#64748B] tabular-nums shrink-0">
                    {{ AppFormatter::datetime($notification->created_at) }}
                </div>
            </div>
        @empty
            <div class="px-4 py-10 text-center text-[13px] text-[#64748B]">
                Hiện chưa có thông báo nào.
            </div>
        @endforelse
    </div>
</x-layouts.crm>
