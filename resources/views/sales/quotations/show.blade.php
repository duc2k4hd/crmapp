@php
    use App\Support\AppFormatter;

    $lifecycleMap = [
        'draft' => 'Nháp',
        'sent' => 'Đã gửi khách',
        'negotiating' => 'Đang đàm phán',
        'accepted' => 'Khách chấp nhận',
        'rejected_by_customer' => 'Khách từ chối',
        'converted' => 'Đã chuyển đơn hàng',
        'expired' => 'Hết hiệu lực',
        'cancelled' => 'Đã hủy',
    ];

    $approvalMap = [
        'not_submitted' => 'Chưa trình duyệt',
        'pending' => 'Chờ phê duyệt',
        'approved' => 'Đã phê duyệt',
        'rejected' => 'Từ chối phê duyệt',
        'withdrawn' => 'Đã thu hồi',
    ];
@endphp

<x-layouts.crm
    :pageTitle="$pageTitle"
    :breadcrumb="[
        ['label' => 'Báo Giá', 'url' => route('quotations.index')],
        ['label' => $quotation->code],
    ]"
>
    {{-- Header & Action Bar --}}
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-[20px] font-semibold text-[#0F172A]">{{ $quotation->title }}</h1>
                    <span class="px-2 py-0.5 text-[12px] font-mono rounded bg-[#F8FAFC] border border-[#E2E8F0]">{{ $quotation->code }} · v{{ $quotation->revision_number }}</span>
                    <span class="px-2 py-0.5 text-[11.5px] rounded bg-[#2563EB]/10 text-[#2563EB] font-medium">
                        {{ $lifecycleMap[$quotation->lifecycle_status] ?? $quotation->lifecycle_status }}
                    </span>
                    <span class="px-2 py-0.5 text-[11.5px] rounded border border-[#E2E8F0] bg-[#F8FAFC] text-[#0F172A]">
                        Duyệt: {{ $approvalMap[$quotation->approval_status] ?? $quotation->approval_status }}
                    </span>
                    @if ($quotation->has_below_floor_price)
                        <span class="px-2 py-0.5 text-[11.5px] rounded bg-[#DC2626]/10 text-[#DC2626] font-medium">
                            Cảnh báo dưới giá sàn
                        </span>
                    @endif
                </div>
                <div class="text-[12.5px] text-[#64748B] mt-1">
                    Khách hàng:
                    @if ($quotation->customer)
                        <a href="{{ route('customers.show', $quotation->customer) }}" class="text-[#2563EB] hover:underline font-medium">{{ $quotation->customer_name_snapshot ?: $quotation->customer->name }}</a>
                    @else
                        <span>{{ $quotation->customer_name_snapshot }}</span>
                    @endif
                    @if ($quotation->opportunity)
                        · Cơ hội: <a href="{{ route('opportunities.show', $quotation->opportunity) }}" class="text-[#2563EB] hover:underline">{{ $quotation->opportunity->code }}</a>
                    @endif
                    · Ngày báo giá: {{ AppFormatter::date($quotation->quotation_date) }}
                    · Hiệu lực đến: {{ AppFormatter::date($quotation->valid_until) }}
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('quotations.edit', $quotation) }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[13px] inline-flex items-center">
                    Chỉnh Sửa
                </a>
                <a href="{{ route('quotations.print', $quotation) }}" target="_blank" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[13px] inline-flex items-center">
                    In / Xuất PDF
                </a>
                @if (! in_array($quotation->lifecycle_status, ['cancelled', 'expired', 'rejected_by_customer'], true))
                    <a href="{{ route('quotations.convert-order.create', $quotation) }}" class="h-8 px-3 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium inline-flex items-center">
                        Chuyển Thành Đơn Hàng
                    </a>
                @endif

                @if (in_array($quotation->approval_status, ['not_submitted', 'rejected', 'withdrawn'], true))
                    <form method="POST" action="{{ route('quotations.submit-approval', $quotation) }}">
                        @csrf
                        <button type="submit" class="h-8 px-3 rounded border border-[#D97706] text-[#D97706] hover:bg-[#D97706]/10 text-[13px] font-medium">
                            Gửi Phê Duyệt
                        </button>
                    </form>
                @endif

                @if (in_array($quotation->approval_status, ['pending', 'not_submitted'], true))
                    <form method="POST" action="{{ route('quotations.approve', $quotation) }}">
                        @csrf
                        <button type="submit" class="h-8 px-3 rounded bg-[#16A34A] text-white text-[13px] font-medium">
                            Phê Duyệt
                        </button>
                    </form>
                @endif

                @if ($quotation->lifecycle_status === 'draft')
                    <form method="POST" action="{{ route('quotations.send', $quotation) }}">
                        @csrf
                        <button type="submit" class="h-8 px-3 rounded bg-[#2563EB] text-white text-[13px] font-medium">
                            Đánh Dấu Đã Gửi Khách
                        </button>
                    </form>
                @endif

                @if (in_array($quotation->lifecycle_status, ['sent', 'negotiating'], true))
                    <form method="POST" action="{{ route('quotations.accept', $quotation) }}">
                        @csrf
                        <button type="submit" class="h-8 px-3 rounded bg-[#16A34A] text-white text-[13px] font-medium">
                            Khách Chấp Nhận
                        </button>
                    </form>
                    <form method="POST" action="{{ route('quotations.reject-customer', $quotation) }}">
                        @csrf
                        <button type="submit" class="h-8 px-3 rounded border border-[#DC2626] text-[#DC2626] hover:bg-[#DC2626]/10 text-[13px]">
                            Khách Từ Chối
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Từ chối phê duyệt (nếu đang chờ duyệt) --}}
        @if ($quotation->approval_status === 'pending')
            <form method="POST" action="{{ route('quotations.reject-approval', $quotation) }}" class="flex flex-wrap items-center gap-2 pt-3 border-t border-[#E2E8F0]">
                @csrf
                <input type="text" name="reason" required placeholder="Nhập lý do từ chối phê duyệt..." class="h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] w-72">
                <button type="submit" class="h-8 px-3 rounded border border-[#DC2626] text-[#DC2626] hover:bg-[#DC2626]/10 text-[12.5px] font-medium">
                    Từ Chối Duyệt
                </button>
            </form>
        @endif

        {{-- Liên kết chia sẻ bảo mật --}}
        <div class="mt-3 pt-3 border-t border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2 text-[12.5px]">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[#64748B] font-medium">Liên kết xem báo giá cho khách:</span>
                @if ($shareUrl)
                    <input type="text" readonly value="{{ $shareUrl }}" onclick="this.select()" class="h-7 px-2 border border-[#2563EB]/40 rounded bg-[#2563EB]/5 text-[#2563EB] font-mono text-[12px] w-80">
                    <a href="{{ $shareUrl }}" target="_blank" class="text-[#2563EB] hover:underline">Mở liên kết</a>
                @elseif ($quotation->share_token_hash)
                    <span class="text-[#16A34A]">Đang hoạt động (hết hạn {{ AppFormatter::datetime($quotation->share_expires_at) }})</span>
                @else
                    <span class="text-[#64748B]">Chưa tạo liên kết</span>
                @endif
            </div>
            <div class="flex items-center gap-2">
                <form method="POST" action="{{ route('quotations.share-link.create', $quotation) }}">
                    @csrf
                    <button type="submit" class="h-7 px-2.5 rounded border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[12px]">
                        {{ $quotation->share_token_hash ? 'Tạo Lại Link Mới' : 'Tạo Link Chia Sẻ' }}
                    </button>
                </form>
                @if ($quotation->share_token_hash)
                    <form method="POST" action="{{ route('quotations.share-link.revoke', $quotation) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="h-7 px-2.5 rounded border border-[#DC2626]/40 text-[#DC2626] hover:bg-[#DC2626]/10 text-[12px]">
                            Thu Hồi Link
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Chi tiết dòng hàng hóa --}}
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4 mb-4">
        <h2 class="text-[14px] font-semibold text-[#0F172A] mb-3">Chi Tiết Hàng Hóa (Phiên bản v{{ $quotation->revision_number }})</h2>
        <div class="overflow-x-auto border border-[#E2E8F0] rounded">
            <table class="w-full text-[13px] border-collapse">
                <thead class="bg-[#F8FAFC] text-[#64748B] border-b border-[#E2E8F0]">
                    <tr>
                        <th class="px-3 py-2 text-left w-10">#</th>
                        <th class="px-3 py-2 text-left">Hàng hóa / Dịch vụ</th>
                        <th class="px-3 py-2 text-left">ĐVT</th>
                        <th class="px-3 py-2 text-right">SL</th>
                        <th class="px-3 py-2 text-right">Đơn giá</th>
                        <th class="px-3 py-2 text-right">Chiết khấu</th>
                        <th class="px-3 py-2 text-right">Thuế VAT</th>
                        <th class="px-3 py-2 text-right">Thành tiền</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @foreach ($quotation->currentLines as $index => $line)
                        <tr>
                            <td class="px-3 py-2 text-[#64748B] tabular-nums">{{ $index + 1 }}</td>
                            <td class="px-3 py-2">
                                <div class="font-medium text-[#0F172A]">
                                    {{ $line->product_name_snapshot }}
                                    @if ($line->is_gift)
                                        <span class="ml-1 px-1.5 py-0.5 text-[11px] rounded bg-[#16A34A]/10 text-[#16A34A]">Hàng tặng</span>
                                    @endif
                                    @if ($line->below_floor_price)
                                        <span class="ml-1 px-1.5 py-0.5 text-[11px] rounded bg-[#DC2626]/10 text-[#DC2626]">Dưới giá sàn</span>
                                    @endif
                                </div>
                                <div class="text-[11.5px] text-[#64748B]">
                                    @if ($line->product_sku_snapshot)
                                        <span class="font-mono">{{ $line->product_sku_snapshot }}</span>
                                    @endif
                                    @if ($line->note)
                                        · {{ $line->note }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-2">{{ $line->unit_name_snapshot ?: '—' }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ rtrim(rtrim(number_format((float) $line->quantity, 4, '.', ''), '0'), '.') }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ AppFormatter::money($line->unit_price, $quotation->currency_code) }}</td>
                            <td class="px-3 py-2 text-right tabular-nums text-[#DC2626]">
                                {{ AppFormatter::money($line->line_discount, $quotation->currency_code) }}
                            </td>
                            <td class="px-3 py-2 text-right tabular-nums">
                                @if ($line->tax_type === 'taxable')
                                    {{ number_format((float) $line->tax_rate, 0) }}% ({{ AppFormatter::money($line->line_tax, $quotation->currency_code) }})
                                @else
                                    {{ $line->tax_type === 'exempt' ? 'Miễn thuế' : 'KCT' }}
                                @endif
                            </td>
                            <td class="px-3 py-2 text-right tabular-nums font-semibold">
                                {{ AppFormatter::money($line->line_total, $quotation->currency_code) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4 grid grid-cols-1 lg:grid-cols-12 gap-4">
            <div class="lg:col-span-7 space-y-2 text-[13px]">
                @if ($quotation->payment_terms)
                    <div><span class="font-medium text-[#64748B]">Thanh toán:</span> {{ $quotation->payment_terms }}</div>
                @endif
                @if ($quotation->delivery_terms)
                    <div><span class="font-medium text-[#64748B]">Giao hàng:</span> {{ $quotation->delivery_terms }}</div>
                @endif
                @if ($quotation->customer_note)
                    <div><span class="font-medium text-[#64748B]">Ghi chú khách hàng:</span> {{ $quotation->customer_note }}</div>
                @endif
                @if ($quotation->internal_note)
                    <div class="p-2 rounded bg-[#F8FAFC] border border-[#E2E8F0]"><span class="font-medium text-[#64748B]">Ghi chú nội bộ:</span> {{ $quotation->internal_note }}</div>
                @endif
            </div>

            <div class="lg:col-span-5 bg-[#F8FAFC] border border-[#E2E8F0] rounded p-3.5 space-y-1.5 text-[13px]">
                <div class="flex justify-between">
                    <span class="text-[#64748B]">Tổng tiền hàng</span>
                    <span class="tabular-nums">{{ AppFormatter::money($quotation->subtotal, $quotation->currency_code) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#64748B]">Chiết khấu dòng</span>
                    <span class="tabular-nums text-[#DC2626]">-{{ AppFormatter::money($quotation->line_discount_total, $quotation->currency_code) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#64748B]">Chiết khấu toàn đơn</span>
                    <span class="tabular-nums text-[#DC2626]">-{{ AppFormatter::money($quotation->order_discount_total, $quotation->currency_code) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#64748B]">Tiền trước thuế</span>
                    <span class="tabular-nums">{{ AppFormatter::money($quotation->pre_tax_total, $quotation->currency_code) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#64748B]">Thuế GTGT</span>
                    <span class="tabular-nums">{{ AppFormatter::money($quotation->tax_total, $quotation->currency_code) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#64748B]">Phí giao hàng</span>
                    <span class="tabular-nums">{{ AppFormatter::money($quotation->shipping_fee, $quotation->currency_code) }}</span>
                </div>
                <div class="pt-2 border-t border-[#E2E8F0] flex justify-between text-[15px] font-semibold">
                    <span>Tổng cộng thanh toán</span>
                    <span class="tabular-nums text-[#2563EB]">{{ AppFormatter::money($quotation->grand_total, $quotation->currency_code) }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Lịch sử phiên bản & So sánh 2 Revision --}}
    <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h2 class="text-[14px] font-semibold text-[#0F172A]">Lịch Sử Phiên Bản ({{ $quotation->revisions->count() }})</h2>
            @if ($quotation->revisions->count() >= 2)
                <form method="GET" action="{{ route('quotations.show', $quotation) }}" class="flex flex-wrap items-center gap-2 text-[12.5px]">
                    <select name="compare_from" class="h-7 px-2 border border-[#E2E8F0] rounded bg-white">
                        @foreach ($quotation->revisions as $rev)
                            <option value="{{ $rev->id }}" @selected((int) request('compare_from') === $rev->id)>Từ v{{ $rev->revision_number }}</option>
                        @endforeach
                    </select>
                    <span class="text-[#64748B]">so với</span>
                    <select name="compare_to" class="h-7 px-2 border border-[#E2E8F0] rounded bg-white">
                        @foreach ($quotation->revisions as $rev)
                            <option value="{{ $rev->id }}" @selected((int) request('compare_to') === $rev->id)>v{{ $rev->revision_number }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="h-7 px-2.5 rounded bg-[#2563EB] text-white font-medium">So Sánh</button>
                </form>
            @endif
        </div>

        @if ($diff)
            <div class="mb-4 p-3 rounded border border-[#2563EB]/30 bg-[#2563EB]/5 text-[12.5px] space-y-2">
                <div class="font-semibold text-[#0F172A]">
                    So sánh v{{ $diff['from_revision'] }} &rarr; v{{ $diff['to_revision'] }} ·
                    Chênh lệch tổng tiền:
                    <span class="tabular-nums {{ bccomp($diff['grand_total_delta'], '0', 2) >= 0 ? 'text-[#16A34A]' : 'text-[#DC2626]' }}">
                        {{ AppFormatter::money($diff['grand_total_delta'], $quotation->currency_code) }}
                    </span>
                </div>
                @foreach ($diff['added_lines'] as $item)
                    <div class="text-[#16A34A]">+ Thêm: {{ $item['name'] }} (SL {{ $item['quantity'] }}, Thành tiền {{ AppFormatter::money($item['line_total']) }})</div>
                @endforeach
                @foreach ($diff['removed_lines'] as $item)
                    <div class="text-[#DC2626]">- Xóa: {{ $item['name'] }} (SL {{ $item['quantity'] }}, Thành tiền {{ AppFormatter::money($item['line_total']) }})</div>
                @endforeach
                @foreach ($diff['changed_lines'] as $item)
                    <div class="text-[#D97706]">
                        ~ Sửa: {{ $item['name'] }} · SL {{ $item['from_quantity'] }} &rarr; {{ $item['to_quantity'] }},
                        Đơn giá {{ AppFormatter::money($item['from_unit_price']) }} &rarr; {{ AppFormatter::money($item['to_unit_price']) }},
                        Thành tiền {{ AppFormatter::money($item['from_total']) }} &rarr; {{ AppFormatter::money($item['to_total']) }}
                    </div>
                @endforeach
            </div>
        @endif

        <div class="divide-y divide-[#E2E8F0] text-[13px]">
            @foreach ($quotation->revisions as $rev)
                <div class="py-2 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-mono font-semibold">v{{ $rev->revision_number }}</span>
                        @if ($rev->id === $quotation->current_revision_id)
                            <span class="ml-1 px-1.5 py-0.5 text-[11px] rounded bg-[#2563EB]/10 text-[#2563EB]">Hiện hành</span>
                        @endif
                        <span class="ml-2 text-[#64748B]">{{ $rev->change_reason ?: 'Lưu phiên bản' }}</span>
                    </div>
                    <div class="text-right text-[12px] text-[#64748B] tabular-nums">
                        <span class="font-semibold text-[#0F172A] mr-2">{{ AppFormatter::money($rev->grand_total, $quotation->currency_code) }}</span>
                        {{ $rev->creator?->name ?? 'Hệ thống' }} · {{ AppFormatter::datetime($rev->created_at) }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.crm>
