@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Tiềm Năng', 'url' => route('leads.index')], ['label' => $lead->code]]">
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-[20px] font-semibold text-[#0F172A]">{{ $lead->full_name }}</h1>
                <span class="px-2 py-0.5 text-[11.5px] rounded bg-[#F8FAFC] border border-[#E2E8F0] font-mono">{{ $lead->code }}</span>
                <span class="px-2 py-0.5 text-[11.5px] rounded font-medium {{ $lead->rating === 'hot' ? 'bg-[#DC2626]/10 text-[#DC2626]' : 'bg-[#D97706]/10 text-[#D97706]' }}">
                    Điểm: {{ $lead->score }}/100 ({{ strtoupper($lead->rating) }})
                </span>
            </div>
            <div class="text-[12.5px] text-[#64748B] mt-0.5">
                {{ $lead->company_name ?? 'Cá nhân' }} · {{ $lead->phone ?? 'Chưa có SĐT' }} · {{ $lead->email ?? 'Chưa có Email' }}
            </div>
        </div>

        <div class="flex items-center gap-2">
            @if ($lead->status !== 'converted')
                <a href="{{ route('leads.edit', $lead) }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[13px] inline-flex items-center">Chỉnh Sửa</a>
                <a href="{{ route('leads.convert.form', $lead) }}" class="h-8 px-3.5 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium inline-flex items-center">
                    Chuyển Đổi Tiềm Năng
                </a>
            @elseif ($lead->conversion)
                <a href="{{ route('customers.show', $lead->conversion->target_customer_id) }}" class="h-8 px-3.5 rounded bg-[#16A34A] text-white text-[13px] font-medium inline-flex items-center">
                    Xem Khách Hàng Đã Chuyển Đổi
                </a>
            @endif
        </div>
    </div>

    @if ($duplicates['definite'] !== [])
        <div class="mb-4 p-3 rounded border border-[#D97706]/40 bg-[#D97706]/10 text-[13px] text-[#0F172A]">
            <div class="font-semibold text-[#D97706]">Cảnh báo nghi trùng tiềm năng:</div>
            <ul class="mt-1 space-y-0.5">
                @foreach ($duplicates['definite'] as $dup)
                    <li>
                        <a href="{{ $dup['url'] }}" class="text-[#2563EB] hover:underline font-medium">{{ $dup['code'] }} — {{ $dup['name'] }}</a>
                        (Trùng: {{ implode(', ', $dup['reasons']) }})
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4 space-y-3">
            <h2 class="text-[14px] font-semibold">Thông Tin &amp; Chấm Điểm</h2>
            <dl class="text-[13px] divide-y divide-[#E2E8F0]">
                <div class="py-1.5 flex justify-between"><dt class="text-[#64748B]">Trạng thái</dt><dd class="font-medium">{{ $lead->status }}</dd></div>
                <div class="py-1.5 flex justify-between"><dt class="text-[#64748B]">Nguồn</dt><dd>{{ $lead->source?->name ?? '—' }}</dd></div>
                <div class="py-1.5 flex justify-between"><dt class="text-[#64748B]">Ngân sách dự kiến</dt><dd class="tabular-nums">{{ $lead->expected_budget ? AppFormatter::money($lead->expected_budget) : '—' }}</dd></div>
                <div class="py-1.5 flex justify-between"><dt class="text-[#64748B]">Người phụ trách</dt><dd>{{ $lead->owner?->name ?? '—' }}</dd></div>
            </dl>

            @if (is_array($lead->score_breakdown))
                <div class="pt-2 border-t border-[#E2E8F0]">
                    <div class="text-[12px] font-semibold text-[#64748B] mb-1.5">Giải thích điểm Lead Scoring:</div>
                    <ul class="space-y-1 text-[12px]">
                        @foreach ($lead->score_breakdown as $item)
                            <li class="flex items-center justify-between {{ $item['matched'] ? 'text-[#16A34A]' : 'text-[#64748B]/60' }}">
                                <span>{{ $item['criterion'] }}</span>
                                <span class="tabular-nums font-medium">{{ $item['matched'] ? '+'.$item['points'] : '0' }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <div class="lg:col-span-2 bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">Nhu Cầu &amp; Lịch Sử Ghi Chú</h2>
            @if ($lead->need)
                <div class="p-3 rounded bg-[#F8FAFC] border border-[#E2E8F0] text-[13px] mb-3">{{ $lead->need }}</div>
            @endif

            <form method="POST" action="{{ route('leads.notes.store', $lead) }}" class="flex gap-2 mb-4">
                @csrf
                <input type="text" name="content" required placeholder="Nhập ghi chú cuộc gọi, tư vấn..." class="flex-1 h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[13px] font-medium">Lưu Ghi Chú</button>
            </form>

            <div class="divide-y divide-[#E2E8F0] text-[13px]">
                @forelse ($lead->noteEntries as $note)
                    <div class="py-2">
                        <div class="text-[#0F172A]">{{ $note->content }}</div>
                        <div class="text-[11.5px] text-[#64748B] mt-0.5">{{ $note->creator?->name ?? 'Hệ thống' }} · {{ AppFormatter::datetime($note->created_at) }}</div>
                    </div>
                @empty
                    <div class="py-6 text-center text-[#64748B]">Chưa có ghi chú chăm sóc.</div>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.crm>
