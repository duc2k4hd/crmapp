@php
    use App\Support\AppFormatter;

    $companyName = $company['company_name'] ?? config('crm.name');
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $pageTitle }}</title>
    @vite(['resources/css/app.css'], 'assets/build')
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        @media print { .no-print { display: none !important; } thead { display: table-header-group; } tr { break-inside: avoid; } }
    </style>
</head>
<body class="bg-[#F8FAFC] text-[#0F172A] p-6">
    <div class="no-print max-w-[210mm] mx-auto mb-3 flex justify-end gap-2">
        <a href="{{ route('orders.show', $order) }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white text-[13px] inline-flex items-center">Quay lại</a>
        <button type="button" onclick="window.print()" class="h-8 px-4 rounded bg-[#2563EB] text-white text-[13px] font-medium">In / Lưu PDF</button>
    </div>
    <div class="max-w-[210mm] mx-auto bg-white border border-[#E2E8F0] rounded p-8 text-[13px]">
        <div class="flex justify-between pb-4 border-b border-[#E2E8F0]">
            <div>
                <div class="text-[17px] font-bold uppercase">{{ $companyName }}</div>
                <div class="text-[12px] text-[#64748B]">Khách hàng: {{ $order->customer_name_snapshot }}</div>
            </div>
            <div class="text-right">
                <div class="text-[19px] font-bold text-[#2563EB] uppercase">Đơn Đặt Hàng</div>
                <div class="font-mono font-semibold">{{ $order->code }}</div>
                <div class="text-[12px] text-[#64748B]">Ngày đặt: {{ AppFormatter::date($order->order_date) }}</div>
            </div>
        </div>
        <table class="w-full border-collapse border border-[#E2E8F0] text-[12px] mt-4">
            <thead class="bg-[#F8FAFC]">
                <tr>
                    <th class="border border-[#E2E8F0] px-2 py-1.5 text-center">STT</th>
                    <th class="border border-[#E2E8F0] px-2 py-1.5 text-left">Hàng hóa</th>
                    <th class="border border-[#E2E8F0] px-2 py-1.5 text-right">SL</th>
                    <th class="border border-[#E2E8F0] px-2 py-1.5 text-right">Đơn giá</th>
                    <th class="border border-[#E2E8F0] px-2 py-1.5 text-right">Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->lines as $idx => $line)
                    <tr>
                        <td class="border border-[#E2E8F0] px-2 py-1.5 text-center">{{ $idx + 1 }}</td>
                        <td class="border border-[#E2E8F0] px-2 py-1.5">{{ $line->product_name_snapshot }}</td>
                        <td class="border border-[#E2E8F0] px-2 py-1.5 text-right tabular-nums">{{ rtrim(rtrim(number_format((float) $line->ordered_qty, 4, '.', ''), '0'), '.') }}</td>
                        <td class="border border-[#E2E8F0] px-2 py-1.5 text-right tabular-nums">{{ AppFormatter::money($line->unit_price, $order->currency_code) }}</td>
                        <td class="border border-[#E2E8F0] px-2 py-1.5 text-right tabular-nums font-semibold">{{ AppFormatter::money($line->line_total, $order->currency_code) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4 text-right font-bold text-[14px]">
            Tổng thanh toán: {{ AppFormatter::money($order->grand_total, $order->currency_code) }}
        </div>
    </div>
</body>
</html>
