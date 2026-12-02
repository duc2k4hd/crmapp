@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Bảo Hành', 'url' => route('warranties.index')], ['label' => $warranty->code]]">
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-[20px] font-semibold">Phiếu Bảo Hành {{ $warranty->code }} · Serial: <span class="font-mono text-[#2563EB]">{{ $warranty->serial_number }}</span></h1>
                <div class="text-[12.5px] text-[#64748B] mt-1">
                    Sản phẩm: {{ $warranty->product->name }} · Khách hàng: {{ $warranty->customer->name }}
                    · Hiệu lực: {{ AppFormatter::date($warranty->delivery_date) }} &rarr; {{ AppFormatter::date($warranty->expires_at) }} ({{ $warranty->warranty_months }} tháng)
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
        <h2 class="text-[14px] font-semibold mb-3">Yêu Cầu Tiếp Nhận Bảo Hành ({{ $warranty->claims->count() }})</h2>
        <form method="POST" action="{{ route('warranties.claims.store', $warranty) }}" class="flex gap-2 mb-4">
            @csrf
            <input type="text" name="issue_description" required placeholder="Mô tả lỗi thiết bị khách gửi bảo hành..." class="flex-1 h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
            <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] text-white text-[13px] font-medium">+ Tiếp Nhận Bảo Hành</button>
        </form>

        <div class="space-y-3 text-[13px]">
            @forelse ($warranty->claims as $claim)
                <div class="p-3 rounded border border-[#E2E8F0] bg-[#F8FAFC]">
                    <div class="flex justify-between mb-1">
                        <span class="font-mono font-semibold">{{ $claim->code }}</span>
                        <span class="px-2 py-0.5 text-[11.5px] rounded bg-white border border-[#E2E8F0]">{{ $claim->status }}</span>
                    </div>
                    <div class="mb-2">Lỗi tiếp nhận: {{ $claim->issue_description }}</div>
                    @if ($claim->replacement_serial_number)
                        <div class="text-[12px] text-[#16A34A] font-medium">Đã đổi Serial: {{ $claim->old_serial_snapshot }} &rarr; {{ $claim->replacement_serial_number }}</div>
                    @endif
                    @if ($claim->status === 'received')
                        <form method="POST" action="{{ route('warranty-claims.complete', $claim) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 pt-2 border-t border-[#E2E8F0] text-[12px]">
                            @csrf
                            <select name="handling_action" class="h-7 px-2 border border-[#E2E8F0] rounded bg-white">
                                <option value="repair">Sửa chữa xong</option>
                                <option value="replace">Đổi mới (nhập Serial mới)</option>
                                <option value="reject">Từ chối bảo hành</option>
                            </select>
                            <input type="text" name="replacement_serial_number" placeholder="Serial mới (nếu đổi mới)" class="h-7 px-2 border border-[#E2E8F0] rounded bg-white font-mono">
                            <input type="text" name="rejection_reason" placeholder="Lý do từ chối / Ghi chú" class="h-7 px-2 border border-[#E2E8F0] rounded bg-white">
                            <button type="submit" class="h-7 rounded bg-[#16A34A] text-white font-medium">Hoàn Tất Xử Lý</button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="py-6 text-center text-[#64748B]">Chưa có lịch sử yêu cầu bảo hành nào.</div>
            @endforelse
        </div>
    </div>
</x-layouts.crm>
