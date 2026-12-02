@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Tài Chính'], ['label' => 'Thanh Toán & Thực Thu']]">
    <div class="mb-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">Thanh Toán &amp; Thực Thu</h1>
        <p class="text-[12.5px] text-[#64748B]">Chỉ phiếu thu đã xác minh (verified) mới được tính vào Thực thu và phân bổ trừ Công nợ</p>
    </div>

    {{-- Form tạo phiếu thu nhanh --}}
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <h2 class="text-[14px] font-semibold mb-3">Ghi Nhận Phiếu Thu Mới</h2>
        <form method="POST" action="{{ route('payments.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-2 text-[12.5px]">
            @csrf
            <select name="customer_id" required class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <option value="">-- Chọn khách hàng --</option>
                @foreach ($customers as $c)
                    <option value="{{ $c->id }}">{{ $c->code }} — {{ $c->name }}</option>
                @endforeach
            </select>
            <input type="number" step="0.01" min="1" name="amount" required placeholder="Số tiền thu (₫)" class="h-8 px-2 border border-[#E2E8F0] rounded tabular-nums">
            <input type="date" name="payment_date" required value="{{ now(config('crm.business_timezone'))->toDateString() }}" class="h-8 px-2 border border-[#E2E8F0] rounded">
            <select name="payment_method" class="h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                <option value="bank_transfer">Chuyển khoản</option>
                <option value="cash">Tiền mặt</option>
                <option value="card">Thẻ</option>
                <option value="offset">Bù trừ</option>
            </select>
            <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white font-medium">+ Lưu Phiếu Thu</button>
            <input type="text" name="bank_reference" placeholder="Mã giao dịch ngân hàng (UNC)..." class="sm:col-span-2 h-8 px-2 border border-[#E2E8F0] rounded">
            <input type="text" name="notes" placeholder="Ghi chú nội dung thanh toán..." class="sm:col-span-3 h-8 px-2 border border-[#E2E8F0] rounded">
            <label class="inline-flex items-center gap-1.5 text-[12px]">
                <input type="checkbox" name="verify_now" value="1">
                <span>Xác minh ngay</span>
            </label>
        </form>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-md overflow-hidden">
        <table class="w-full text-[13px] border-collapse">
            <thead class="bg-[#F8FAFC] text-[#64748B] border-b border-[#E2E8F0]">
                <tr>
                    <th class="px-3 py-2 text-left">Mã Phiếu Thu</th>
                    <th class="px-3 py-2 text-left">Khách Hàng</th>
                    <th class="px-3 py-2 text-left">Ngày Thu</th>
                    <th class="px-3 py-2 text-right">Số Tiền</th>
                    <th class="px-3 py-2 text-right">Đã Phân Bổ</th>
                    <th class="px-3 py-2 text-right">Chưa Phân Bổ</th>
                    <th class="px-3 py-2 text-left">Trạng Thái</th>
                    <th class="px-3 py-2 text-right">Thao Tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                @forelse ($payments as $p)
                    <tr class="hover:bg-[#F8FAFC]">
                        <td class="px-3 py-2 font-mono font-medium">
                            <a href="{{ route('payments.show', $p) }}" class="text-[#2563EB] hover:underline">{{ $p->code }}</a>
                        </td>
                        <td class="px-3 py-2">{{ $p->customer?->name }}</td>
                        <td class="px-3 py-2 tabular-nums">{{ AppFormatter::date($p->payment_date) }}</td>
                        <td class="px-3 py-2 text-right tabular-nums font-semibold">{{ AppFormatter::money($p->amount, $p->currency_code) }}</td>
                        <td class="px-3 py-2 text-right tabular-nums text-[#16A34A]">{{ AppFormatter::money($p->allocated_amount, $p->currency_code) }}</td>
                        <td class="px-3 py-2 text-right tabular-nums text-[#D97706]">{{ AppFormatter::money($p->unallocated_amount, $p->currency_code) }}</td>
                        <td class="px-3 py-2">
                            <span class="px-2 py-0.5 text-[11.5px] rounded border border-[#E2E8F0] bg-[#F8FAFC]">{{ $p->status }}</span>
                        </td>
                        <td class="px-3 py-2 text-right">
                            <a href="{{ route('payments.show', $p) }}" class="text-[#2563EB] hover:underline">Phân bổ / Chi tiết</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-[#64748B]">Chưa có phiếu thu nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $payments->links() }}</div>
</x-layouts.crm>
