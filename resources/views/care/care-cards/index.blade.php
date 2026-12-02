@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Chăm Sóc Khách Hàng'], ['label' => 'Thẻ Chăm Sóc & Tư Vấn']]">
    <div class="mb-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">Thẻ Chăm Sóc Khách Hàng &amp; Phiếu Tư Vấn</h1>
        <p class="text-[12.5px] text-[#64748B]">Chăm sóc sau mua, định kỳ, khách VIP và theo dõi nhu cầu tư vấn kỹ thuật chuyên sâu</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        {{-- Thẻ Chăm Sóc --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">Thẻ Chăm Sóc ({{ $careCards->total() }})</h2>
            <form method="POST" action="{{ route('care-cards.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded mb-3 text-[12.5px]">
                @csrf
                <select name="customer_id" required class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="">-- Khách hàng --</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->code }} — {{ $c->name }}</option>
                    @endforeach
                </select>
                <select name="care_type" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="post_purchase">Chăm sóc sau mua</option>
                    <option value="periodic">Định kỳ</option>
                    <option value="vip">Khách VIP</option>
                    <option value="inactive">Lâu chưa mua</option>
                    <option value="warranty_expiring">Sắp hết bảo hành</option>
                </select>
                <input type="text" name="objective" required placeholder="Mục tiêu chăm sóc..." class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <input type="date" name="next_care_date" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <button type="submit" class="h-8 rounded bg-[#2563EB] text-white font-medium">+ Tạo Thẻ Chăm Sóc</button>
            </form>

            <div class="divide-y divide-[#E2E8F0] text-[13px]">
                @forelse ($careCards as $card)
                    <div class="py-2.5 space-y-1">
                        <div class="flex justify-between gap-2">
                            <span class="font-medium">{{ $card->code }} — {{ $card->objective }}</span>
                            <span class="px-1.5 py-0.5 text-[11px] rounded border border-[#E2E8F0] bg-[#F8FAFC]">{{ $card->status }}</span>
                        </div>
                        <div class="text-[12px] text-[#64748B]">
                            KH: {{ $card->customer?->name }} · Loại: {{ $card->care_type }}
                            @if ($card->next_care_date) · Hẹn: {{ AppFormatter::date($card->next_care_date) }} @endif
                        </div>
                        @if ($card->status !== 'completed')
                            <form method="POST" action="{{ route('care-cards.complete', $card) }}" class="flex gap-1.5 pt-1">
                                @csrf
                                <input type="text" name="outcome" required placeholder="Kết quả chăm sóc..." class="flex-1 h-7 px-2 border border-[#E2E8F0] rounded text-[12px]">
                                <button type="submit" class="h-7 px-2.5 rounded bg-[#16A34A] text-white text-[12px]">Hoàn tất</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="py-6 text-center text-[#64748B]">Chưa có thẻ chăm sóc nào.</div>
                @endforelse
            </div>
        </div>

        {{-- Phiếu Tư Vấn --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold mb-3">Phiếu Tư Vấn Kỹ Thuật ({{ $consultations->count() }})</h2>
            <form method="POST" action="{{ route('consultation-cards.store') }}" class="grid grid-cols-1 gap-2 p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded mb-3 text-[12.5px]">
                @csrf
                <select name="customer_id" required class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="">-- Khách hàng --</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->code }} — {{ $c->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="subject" required placeholder="Chủ đề tư vấn giải pháp / cấu hình..." class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <textarea name="requirements" rows="2" placeholder="Yêu cầu chi tiết của khách hàng..." class="p-2 border border-[#E2E8F0] rounded bg-white"></textarea>
                <button type="submit" class="h-8 rounded bg-[#2563EB] text-white font-medium">+ Tạo Phiếu Tư Vấn</button>
            </form>

            <div class="divide-y divide-[#E2E8F0] text-[13px]">
                @forelse ($consultations as $con)
                    <div class="py-2.5">
                        <div class="font-medium">{{ $con->code }} — {{ $con->subject }}</div>
                        <div class="text-[12px] text-[#64748B]">KH: {{ $con->customer?->name }} · Trạng thái: {{ $con->status }}</div>
                    </div>
                @empty
                    <div class="py-6 text-center text-[#64748B]">Chưa có phiếu tư vấn nào.</div>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.crm>
