@php
    use App\Support\AppFormatter;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Tài Chính'], ['label' => 'Hóa Đơn']]">
    <div class="mb-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">Quản Lý Đề Nghị &amp; Hóa Đơn</h1>
        <p class="text-[12.5px] text-[#64748B]">Tách biệt chứng từ nội bộ và hóa đơn điện tử hợp pháp · Chặn đơn hàng chưa đề nghị/ghi doanh số</p>
    </div>

    <div class="space-y-3">
        @forelse ($invoices as $inv)
            <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <div>
                        <span class="font-mono font-semibold text-[#2563EB]">{{ $inv->code }}</span>
                        @if ($inv->invoice_number)
                            <span class="ml-2 font-mono text-[12.5px] font-medium">Số HĐ: {{ $inv->invoice_series ? "{$inv->invoice_series}-" : '' }}{{ $inv->invoice_number }}</span>
                        @endif
                        <span class="ml-2 px-2 py-0.5 text-[11.5px] rounded border border-[#E2E8F0] bg-[#F8FAFC]">{{ $inv->status }}</span>
                        <div class="text-[12.5px] text-[#64748B] mt-0.5">
                            Khách hàng: {{ $inv->legal_name_snapshot }} {{ $inv->tax_code_snapshot ? "(MST: {$inv->tax_code_snapshot})" : '' }}
                            · Ngày: {{ AppFormatter::date($inv->invoice_date) }}
                            · Đơn nguồn:
                            @foreach ($inv->orderAllocations as $al)
                                <a href="{{ route('orders.show', $al->order) }}" class="text-[#2563EB] hover:underline">{{ $al->order?->code }}</a>
                            @endforeach
                        </div>
                    </div>
                    <div class="text-right tabular-nums">
                        <div class="text-[15px] font-semibold">{{ AppFormatter::money($inv->grand_total, $inv->currency_code) }}</div>
                        <div class="text-[11.5px] text-[#64748B]">Trước thuế: {{ AppFormatter::money($inv->subtotal, $inv->currency_code) }} · VAT: {{ AppFormatter::money($inv->tax_total, $inv->currency_code) }}</div>
                    </div>
                </div>

                @if (in_array($inv->status, ['draft', 'requested'], true))
                    <form method="POST" action="{{ route('invoices.issue', $inv) }}" class="pt-2 border-t border-[#E2E8F0] flex flex-wrap items-center gap-2 text-[12.5px]">
                        @csrf
                        <input type="text" name="invoice_series" placeholder="Ký hiệu (VD: 1C26TAA)" class="h-8 px-2 border border-[#E2E8F0] rounded w-36">
                        <input type="text" name="invoice_number" required placeholder="Số hóa đơn..." class="h-8 px-2 border border-[#E2E8F0] rounded w-36">
                        <input type="text" name="lookup_code" placeholder="Mã tra cứu (tùy chọn)" class="h-8 px-2 border border-[#E2E8F0] rounded w-40">
                        <button type="submit" class="h-8 px-3 rounded bg-[#16A34A] text-white font-medium">Xác Nhận Phát Hành</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="bg-white border border-[#E2E8F0] rounded-md p-8 text-center text-[13px] text-[#64748B]">
                Chưa có đề nghị xuất hóa đơn hoặc hóa đơn nào.
            </div>
        @endforelse
    </div>
    <div class="mt-3">{{ $invoices->links() }}</div>
</x-layouts.crm>
