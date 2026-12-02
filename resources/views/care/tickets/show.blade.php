@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Hỗ Trợ / Ticket', 'url' => route('support-tickets.index')], ['label' => $ticket->code]]">
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-[20px] font-semibold">{{ $ticket->subject }}</h1>
                    <span class="px-2 py-0.5 text-[12px] font-mono rounded bg-[#F8FAFC] border border-[#E2E8F0]">{{ $ticket->code }}</span>
                    <span class="px-2 py-0.5 text-[12px] rounded bg-[#2563EB]/10 text-[#2563EB] font-medium">{{ $ticket->status }}</span>
                </div>
                <div class="text-[12.5px] text-[#64748B] mt-1">
                    Khách hàng: {{ $ticket->customer->name }} · Ưu tiên: {{ strtoupper($ticket->priority) }}
                    · Hạn phản hồi: {{ AppFormatter::datetime($ticket->first_response_due_at) }}
                    · Hạn xử lý: {{ AppFormatter::datetime($ticket->resolution_due_at) }}
                </div>
            </div>
        </div>

        @if (! in_array($ticket->status, ['resolved', 'closed'], true))
            <form method="POST" action="{{ route('support-tickets.resolve', $ticket) }}" class="pt-3 border-t border-[#E2E8F0] flex flex-wrap gap-2">
                @csrf
                <input type="text" name="resolution_summary" required placeholder="Nhập tóm tắt giải pháp xử lý để đánh dấu Đã giải quyết..." class="flex-1 min-w-[240px] h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                <button type="submit" class="h-8 px-4 rounded bg-[#16A34A] text-white text-[13px] font-medium">Đánh Dấu Đã Giải Quyết</button>
            </form>
        @else
            <div class="p-2.5 rounded bg-[#16A34A]/10 text-[#16A34A] text-[13px] mb-3">
                Kết quả xử lý: {{ $ticket->resolution_summary }} ({{ AppFormatter::datetime($ticket->resolved_at) }})
            </div>
            <form method="POST" action="{{ route('support-tickets.reopen', $ticket) }}" class="flex flex-wrap gap-2">
                @csrf
                <input type="text" name="reason" required placeholder="Lý do mở lại ticket..." class="h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] w-72">
                <button type="submit" class="h-8 px-3 rounded border border-[#D97706] text-[#D97706] text-[13px] font-medium">Mở Lại Ticket</button>
            </form>
        @endif
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
        <h2 class="text-[14px] font-semibold mb-3">Trao Đổi &amp; Ghi Chú Nội Bộ</h2>
        <form method="POST" action="{{ route('support-tickets.reply', $ticket) }}" class="space-y-2 mb-4">
            @csrf
            <textarea name="body" rows="2" required placeholder="Nhập phản hồi khách hàng hoặc ghi chú nội bộ..." class="w-full p-2 border border-[#E2E8F0] rounded text-[13px]"></textarea>
            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-1.5 text-[12.5px]">
                    <input type="checkbox" name="is_internal_note" value="1">
                    <span>Ghi chú nội bộ (ẩn với khách hàng)</span>
                </label>
                <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] text-white text-[13px] font-medium">Gửi Phản Hồi</button>
            </div>
        </form>

        <div class="space-y-2.5 text-[13px]">
            @forelse ($ticket->messages as $msg)
                <div class="p-3 rounded border {{ $msg->is_internal_note ? 'border-[#D97706]/30 bg-[#D97706]/5' : 'border-[#E2E8F0] bg-[#F8FAFC]' }}">
                    <div class="flex justify-between text-[11.5px] text-[#64748B] mb-1">
                        <span class="font-medium text-[#0F172A]">{{ $msg->sender?->name ?? 'Hệ thống' }} {{ $msg->is_internal_note ? '(Nội bộ)' : '(Phản hồi khách)' }}</span>
                        <span>{{ AppFormatter::datetime($msg->created_at) }}</span>
                    </div>
                    <div>{{ $msg->body }}</div>
                </div>
            @empty
                <div class="py-4 text-center text-[#64748B]">Chưa có phản hồi nào.</div>
            @endforelse
        </div>
    </div>
</x-layouts.crm>
