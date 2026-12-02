@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Chăm Sóc Khách Hàng'], ['label' => 'Hỗ Trợ / Ticket']]">
    <div class="mb-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">Hỗ Trợ Khách Hàng (Ticket &amp; SLA)</h1>
        <p class="text-[12.5px] text-[#64748B]">Tự động tính hạn phản hồi đầu tiên &amp; hạn xử lý SLA theo mức độ ưu tiên</p>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <h2 class="text-[14px] font-semibold mb-3">Tiếp Nhận Ticket Mới</h2>
        <form method="POST" action="{{ route('support-tickets.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-2 text-[12.5px]">
            @csrf
            <select name="customer_id" required class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <option value="">-- Chọn khách hàng --</option>
                @foreach ($customers as $c)
                    <option value="{{ $c->id }}">{{ $c->code }} — {{ $c->name }}</option>
                @endforeach
            </select>
            <input type="text" name="subject" required placeholder="Tiêu đề yêu cầu hỗ trợ / khiếu nại..." class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded">
            <select name="priority" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <option value="medium">Trung bình (4h/24h)</option>
                <option value="high">Cao (2h/8h)</option>
                <option value="urgent">Khẩn cấp (1h/4h)</option>
                <option value="low">Thấp (8h/48h)</option>
            </select>
            <button type="submit" class="h-8 rounded bg-[#2563EB] text-white font-medium">+ Tạo Ticket</button>
        </form>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md overflow-hidden">
        <table class="w-full text-[13px] border-collapse">
            <thead class="bg-[#F8FAFC] text-[#64748B] border-b border-[#E2E8F0]">
                <tr>
                    <th class="px-3 py-2 text-left">Mã Ticket</th>
                    <th class="px-3 py-2 text-left">Tiêu Đề &amp; Khách Hàng</th>
                    <th class="px-3 py-2 text-left">Ưu Tiên</th>
                    <th class="px-3 py-2 text-left">Hạn Xử Lý SLA</th>
                    <th class="px-3 py-2 text-left">Trạng Thái</th>
                    <th class="px-3 py-2 text-right">Thao Tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                @forelse ($tickets as $t)
                    <tr class="hover:bg-[#F8FAFC]">
                        <td class="px-3 py-2 font-mono font-medium">
                            <a href="{{ route('support-tickets.show', $t) }}" class="text-[#2563EB] hover:underline">{{ $t->code }}</a>
                        </td>
                        <td class="px-3 py-2">
                            <a href="{{ route('support-tickets.show', $t) }}" class="font-medium hover:text-[#2563EB]">{{ $t->subject }}</a>
                            <div class="text-[12px] text-[#64748B]">{{ $t->customer?->name }}</div>
                        </td>
                        <td class="px-3 py-2 uppercase text-[11.5px] font-medium">{{ $t->priority }}</td>
                        <td class="px-3 py-2 tabular-nums text-[12px]">{{ AppFormatter::datetime($t->resolution_due_at) }}</td>
                        <td class="px-3 py-2">
                            <span class="px-2 py-0.5 text-[11.5px] rounded border border-[#E2E8F0] bg-[#F8FAFC]">{{ $t->status }}</span>
                            @if ($t->reopen_count > 0)
                                <span class="text-[11px] text-[#D97706] ml-1">(Mở lại {{ $t->reopen_count }})</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right"><a href="{{ route('support-tickets.show', $t) }}" class="text-[#2563EB] hover:underline">Xử lý</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-[#64748B]">Chưa có ticket hỗ trợ nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.crm>
