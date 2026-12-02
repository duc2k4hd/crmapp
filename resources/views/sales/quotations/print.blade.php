@php
    use App\Support\AppFormatter;

    $isPublicShare = $isPublicShare ?? false;
    $companyName = $company['company_name'] ?? config('crm.name');
    $companyAddress = $company['company_address'] ?? '';
    $companyPhone = $company['company_phone'] ?? '';
    $companyEmail = $company['company_email'] ?? '';
    $companyTaxCode = $company['company_tax_code'] ?? '';
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $pageTitle ?? "Báo Giá {$quotation->code}" }}</title>
    @vite(['resources/css/app.css'], 'assets/build')
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
            .print-sheet { box-shadow: none !important; border: none !important; margin: 0 !important; padding: 0 !important; max-width: 100% !important; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-[#F8FAFC] text-[#0F172A] p-4 sm:p-6">
    <div class="no-print max-w-[210mm] mx-auto mb-3 flex items-center justify-between gap-2">
        <div class="text-[12.5px] text-[#64748B]">
            {{ $isPublicShare ? 'Bản xem trực tuyến báo giá dành cho khách hàng' : 'Xem trước bản in A4' }}
        </div>
        <div class="flex items-center gap-2">
            @unless ($isPublicShare)
                <a href="{{ route('quotations.show', $quotation) }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white text-[13px] inline-flex items-center">Quay lại</a>
            @endunless
            <button type="button" onclick="window.print()" class="h-8 px-4 rounded bg-[#2563EB] text-white text-[13px] font-medium">
                In / Lưu PDF
            </button>
        </div>
    </div>

    <div class="print-sheet max-w-[210mm] mx-auto bg-white border border-[#E2E8F0] rounded p-6 sm:p-8 shadow-sm text-[13px] leading-relaxed">
        {{-- Thông tin doanh nghiệp --}}
        <div class="flex items-start justify-between gap-4 pb-4 border-b border-[#E2E8F0]">
            <div>
                <div class="text-[17px] font-bold text-[#0F172A] uppercase">{{ $companyName }}</div>
                @if ($companyTaxCode)
                    <div class="text-[12px] text-[#64748B]">MST: {{ $companyTaxCode }}</div>
                @endif
                @if ($companyAddress)
                    <div class="text-[12px] text-[#64748B]">Địa chỉ: {{ $companyAddress }}</div>
                @endif
                @if ($companyPhone || $companyEmail)
                    <div class="text-[12px] text-[#64748B]">
                        {{ $companyPhone ? "ĐT: {$companyPhone}" : '' }} {{ $companyEmail ? "· Email: {$companyEmail}" : '' }}
                    </div>
                @endif
            </div>
            <div class="text-right shrink-0">
                <div class="text-[20px] font-bold text-[#2563EB] uppercase">Báo Giá</div>
                <div class="font-mono text-[12.5px] font-semibold">{{ $quotation->code }} (v{{ $quotation->revision_number }})</div>
                <div class="text-[12px] text-[#64748B]">Ngày: {{ AppFormatter::date($quotation->quotation_date) }}</div>
                <div class="text-[12px] text-[#64748B]">Hiệu lực đến: {{ AppFormatter::date($quotation->valid_until) }}</div>
            </div>
        </div>

        {{-- Thông tin khách hàng --}}
        <div class="py-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-[12.5px]">
            <div>
                <div class="text-[#64748B] text-[11.5px] uppercase font-semibold">Kính gửi Quý khách hàng</div>
                <div class="font-semibold text-[14px] text-[#0F172A]">{{ $quotation->customer_name_snapshot ?: ($quotation->customer?->name ?? '—') }}</div>
                @if ($quotation->customer_tax_code_snapshot)
                    <div>MST: {{ $quotation->customer_tax_code_snapshot }}</div>
                @endif
                @if ($quotation->billing_address_snapshot)
                    <div>Địa chỉ: {{ $quotation->billing_address_snapshot }}</div>
                @endif
            </div>
            <div class="sm:text-right">
                <div class="text-[#64748B] text-[11.5px] uppercase font-semibold">Nội dung báo giá</div>
                <div class="font-medium text-[#0F172A]">{{ $quotation->title }}</div>
                <div>Người phụ trách: {{ $quotation->owner?->name ?? '—' }}</div>
            </div>
        </div>

        {{-- Bảng hàng hóa --}}
        <table class="w-full border-collapse border border-[#E2E8F0] text-[12px] mt-2">
            <thead class="bg-[#F8FAFC] text-[#0F172A]">
                <tr>
                    <th class="border border-[#E2E8F0] px-2 py-2 text-center w-9">STT</th>
                    <th class="border border-[#E2E8F0] px-2 py-2 text-left">Hàng hóa / Dịch vụ</th>
                    <th class="border border-[#E2E8F0] px-2 py-2 text-center w-14">ĐVT</th>
                    <th class="border border-[#E2E8F0] px-2 py-2 text-right w-16">SL</th>
                    <th class="border border-[#E2E8F0] px-2 py-2 text-right w-28">Đơn giá</th>
                    <th class="border border-[#E2E8F0] px-2 py-2 text-right w-24">Chiết khấu</th>
                    <th class="border border-[#E2E8F0] px-2 py-2 text-right w-16">VAT</th>
                    <th class="border border-[#E2E8F0] px-2 py-2 text-right w-28">Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($quotation->currentLines as $idx => $line)
                    <tr>
                        <td class="border border-[#E2E8F0] px-2 py-1.5 text-center tabular-nums">{{ $idx + 1 }}</td>
                        <td class="border border-[#E2E8F0] px-2 py-1.5">
                            <div class="font-medium">{{ $line->product_name_snapshot }} {{ $line->is_gift ? '(Hàng tặng)' : '' }}</div>
                            @if ($line->product_sku_snapshot || $line->note)
                                <div class="text-[11px] text-[#64748B]">{{ $line->product_sku_snapshot }} {{ $line->note ? "· {$line->note}" : '' }}</div>
                            @endif
                        </td>
                        <td class="border border-[#E2E8F0] px-2 py-1.5 text-center">{{ $line->unit_name_snapshot }}</td>
                        <td class="border border-[#E2E8F0] px-2 py-1.5 text-right tabular-nums">{{ rtrim(rtrim(number_format((float) $line->quantity, 4, '.', ''), '0'), '.') }}</td>
                        <td class="border border-[#E2E8F0] px-2 py-1.5 text-right tabular-nums">{{ AppFormatter::money($line->unit_price, $quotation->currency_code) }}</td>
                        <td class="border border-[#E2E8F0] px-2 py-1.5 text-right tabular-nums">{{ AppFormatter::money($line->line_discount_amount, $quotation->currency_code) }}</td>
                        <td class="border border-[#E2E8F0] px-2 py-1.5 text-right tabular-nums">{{ $line->tax_type === 'taxable' ? number_format((float) $line->tax_rate, 0).'%' : '—' }}</td>
                        <td class="border border-[#E2E8F0] px-2 py-1.5 text-right tabular-nums font-semibold">{{ AppFormatter::money($line->line_total, $quotation->currency_code) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Tổng cộng --}}
        <div class="mt-4 flex justify-end">
            <div class="w-full sm:w-80 space-y-1 text-[12.5px]">
                <div class="flex justify-between">
                    <span class="text-[#64748B]">Tổng tiền hàng:</span>
                    <span class="tabular-nums">{{ AppFormatter::money($quotation->subtotal, $quotation->currency_code) }}</span>
                </div>
                @if (bccomp((string) $quotation->discount_total, '0', 2) > 0)
                    <div class="flex justify-between">
                        <span class="text-[#64748B]">Tổng chiết khấu:</span>
                        <span class="tabular-nums">-{{ AppFormatter::money($quotation->discount_total, $quotation->currency_code) }}</span>
                    </div>
                @endif
                <div class="flex justify-between">
                    <span class="text-[#64748B]">Tiền trước thuế:</span>
                    <span class="tabular-nums">{{ AppFormatter::money($quotation->pre_tax_total, $quotation->currency_code) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#64748B]">Thuế GTGT:</span>
                    <span class="tabular-nums">{{ AppFormatter::money($quotation->tax_total, $quotation->currency_code) }}</span>
                </div>
                @if (bccomp((string) $quotation->shipping_fee, '0', 2) > 0)
                    <div class="flex justify-between">
                        <span class="text-[#64748B]">Phí giao hàng:</span>
                        <span class="tabular-nums">{{ AppFormatter::money($quotation->shipping_fee, $quotation->currency_code) }}</span>
                    </div>
                @endif
                <div class="pt-1.5 border-t border-[#0F172A] flex justify-between text-[14px] font-bold">
                    <span>Tổng thanh toán:</span>
                    <span class="tabular-nums">{{ AppFormatter::money($quotation->grand_total, $quotation->currency_code) }}</span>
                </div>
            </div>
        </div>

        {{-- Điều khoản --}}
        @if ($quotation->payment_terms || $quotation->delivery_terms || $quotation->customer_note)
            <div class="mt-5 pt-3 border-t border-[#E2E8F0] space-y-1 text-[12px]">
                <div class="font-semibold text-[#0F172A]">Điều khoản &amp; Ghi chú:</div>
                @if ($quotation->payment_terms)
                    <div>- Thanh toán: {{ $quotation->payment_terms }}</div>
                @endif
                @if ($quotation->delivery_terms)
                    <div>- Giao hàng: {{ $quotation->delivery_terms }}</div>
                @endif
                @if ($quotation->customer_note)
                    <div>- Ghi chú: {{ $quotation->customer_note }}</div>
                @endif
            </div>
        @endif

        {{-- Chữ ký --}}
        <div class="mt-10 grid grid-cols-2 gap-8 text-center text-[12.5px]">
            <div>
                <div class="font-semibold uppercase">Đại diện khách hàng</div>
                <div class="text-[11.5px] text-[#64748B]">(Ký, ghi rõ họ tên)</div>
            </div>
            <div>
                <div class="font-semibold uppercase">Đại diện {{ $companyName }}</div>
                <div class="text-[11.5px] text-[#64748B]">(Ký, ghi rõ họ tên)</div>
            </div>
        </div>
    </div>
</body>
</html>
