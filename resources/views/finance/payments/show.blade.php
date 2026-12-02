@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm
    :pageTitle="$pageTitle"
    :breadcrumb="[
        ['label' => 'Thanh Toán', 'url' => route('payments.index')],
        ['label' => $payment->code],
    ]"
>
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-[20px] font-semibold">Phiếu Thu {{ $payment->code }}</h1>
                    <span class="px-2 py-0.5 text-[12px] rounded bg-[#2563EB]/10 text-[#2563EB] font-medium">{{ $payment->status }}</span>
                </div>
                <div class="text-[12.5px] text-[#64748B] mt-1">
                    Khách hàng: <a href="{{ route('customers.show', $payment->customer) }}" class="text-[#2563EB] hover:underline font-medium">{{ $payment->customer->name }}</a>
                    · Ngày thu: {{ AppFormatter::date($payment->payment_date) }}
                    · Phương thức: {{ $payment->payment_method }}
                    @if ($payment->bank_reference)
                        · Ref: <span class="font-mono">{{ $payment->bank_reference }}</span>
                    @endif
                </div>
            </div>
            @if (in_array($payment->status, ['draft', 'pending_verification'], true))
                <form method="POST" action="{{ route('payments.verify', $payment) }}">
                    @csrf
                    <button type="submit" class="h-8 px-4 rounded bg-[#16A34A] text-white text-[13px] font-medium">Xác Minh Thực Thu</button>
                </form>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[12px] text-[#64748B]">Tổng số tiền phiếu thu</div>
                <div class="text-[18px] font-semibold tabular-nums">{{ AppFormatter::money($payment->amount, $payment->currency_code) }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[12px] text-[#64748B]">Đã phân bổ vào công nợ</div>
                <div class="text-[18px] font-semibold text-[#16A34A] tabular-nums">{{ AppFormatter::money($payment->allocated_amount, $payment->currency_code) }}</div>
            </div>
            <div class="border border-[#E2E8F0] rounded p-3 bg-[#F8FAFC]">
                <div class="text-[12px] text-[#64748B]">Chưa phân bổ (Trả trước / Dư)</div>
                <div class="text-[18px] font-semibold text-[#D97706] tabular-nums">{{ AppFormatter::money($payment->unallocated_amount, $payment->currency_code) }}</div>
            </div>
        </div>
    </div>

    {{-- Form phân bổ vào các khoản phải thu mở --}}
    @if ($payment->status === 'verified' && bccomp((string) $payment->unallocated_amount, '0', 2) > 0)
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
            <h2 class="text-[14px] font-semibold mb-3">Phân Bổ Thanh Toán Vào Các Khoản Phải Thu Đang Mở</h2>
            @if ($openReceivables->isEmpty())
                <div class="text-[13px] text-[#64748B]">Khách hàng hiện không có khoản phải thu nào đang mở. Số tiền chưa phân bổ sẽ được giữ làm tiền trả trước.</div>
            @else
                <form method="POST" action="{{ route('payments.allocate', $payment) }}" class="space-y-3">
                    @csrf
                    <table class="w-full text-[13px] border-collapse border border-[#E2E8F0]">
                        <thead class="bg-[#F8FAFC] text-[#64748B]">
                            <tr>
                                <th class="px-3 py-2 text-left border-b border-[#E2E8F0]">Mã Công Nợ</th>
                                <th class="px-3 py-2 text-left border-b border-[#E2E8F0]">Ngày Hạn</th>
                                <th class="px-3 py-2 text-right border-b border-[#E2E8F0]">Còn Phải Thu</th>
                                <th class="px-3 py-2 text-right border-b border-[#E2E8F0] w-44">Số Tiền Phân Bổ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            @foreach ($openReceivables as $rec)
                                <tr>
                                    <td class="px-3 py-2 font-mono">{{ $rec->code }}</td>
                                    <td class="px-3 py-2 tabular-nums">{{ AppFormatter::date($rec->due_date) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums font-medium">{{ AppFormatter::money($rec->remaining_balance, $rec->currency_code) }}</td>
                                    <td class="px-3 py-2 text-right">
                                        <input type="number" step="0.01" min="0" max="{{ (float) $rec->remaining_balance }}" name="allocations[{{ $rec->id }}]" value="0" class="w-36 h-8 px-2 border border-[#E2E8F0] rounded text-right tabular-nums">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="flex justify-end">
                        <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] text-white text-[13px] font-medium">Xác Nhận Phân Bổ</button>
                    </div>
                </form>
            @endif
        </div>
    @endif

    {{-- Lịch sử đã phân bổ --}}
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
        <h2 class="text-[14px] font-semibold mb-3">Lịch Sử Phân Bổ ({{ $payment->allocations->count() }})</h2>
        <div class="divide-y divide-[#E2E8F0] text-[13px]">
            @forelse ($payment->allocations as $al)
                <div class="py-2 flex justify-between">
                    <span>Khoản phải thu <strong class="font-mono">{{ $al->receivable?->code }}</strong></span>
                    <span class="tabular-nums font-semibold text-[#16A34A]">{{ AppFormatter::money($al->allocated_amount, $payment->currency_code) }}</span>
                </div>
            @empty
                <div class="py-4 text-center text-[#64748B]">Chưa phân bổ cho khoản phải thu nào.</div>
            @endforelse
        </div>
    </div>
</x-layouts.crm>
