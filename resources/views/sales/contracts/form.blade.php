@php
    $isEdit = $contract->exists;
    $formAction = $isEdit ? route('contracts.update', $contract) : route('contracts.store');
@endphp

<x-layouts.crm
    :pageTitle="$pageTitle"
    :breadcrumb="[
        ['label' => 'Hợp Đồng', 'url' => route('contracts.index')],
        ['label' => $isEdit ? 'Sửa '.$contract->code : 'Tạo Hợp Đồng Mới'],
    ]"
>
    <form method="POST" action="{{ $formAction }}" class="space-y-4">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-[20px] font-semibold text-[#0F172A]">{{ $isEdit ? "Chỉnh Sửa Hợp Đồng {$contract->code}" : 'Tạo Hợp Đồng Mới' }}</h1>
            <div class="flex items-center gap-2">
                <a href="{{ $isEdit ? route('contracts.show', $contract) : route('contracts.index') }}" class="h-8 px-3 rounded border border-[#E2E8F0] bg-white text-[13px] inline-flex items-center">Hủy</a>
                <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] text-white text-[13px] font-medium">Lưu Hợp Đồng</button>
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-md p-4 grid grid-cols-1 md:grid-cols-3 gap-3 text-[13px]">
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Số hợp đồng <span class="text-[#DC2626]">*</span></label>
                <input type="text" name="contract_number" required value="{{ old('contract_number', $contract->contract_number) }}" placeholder="VD: 01/2026/HĐMB-CRM" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded">
            </div>
            <div class="md:col-span-2">
                <label class="block text-[12px] text-[#64748B] mb-1">Tên hợp đồng <span class="text-[#DC2626]">*</span></label>
                <input type="text" name="title" required value="{{ old('title', $contract->title) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded">
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Khách hàng <span class="text-[#DC2626]">*</span></label>
                <select name="customer_id" required class="w-full h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="">-- Chọn khách hàng --</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}" @selected((string) old('customer_id', $contract->customer_id) === (string) $c->id)>{{ $c->code }} — {{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Loại hợp đồng</label>
                <select name="contract_type" class="w-full h-8 px-2 border border-[#E2E8F0] rounded bg-white">
                    <option value="one_time" @selected(old('contract_type', $contract->contract_type) === 'one_time')>Một lần</option>
                    <option value="long_term" @selected(old('contract_type', $contract->contract_type) === 'long_term')>Dài hạn</option>
                    <option value="framework" @selected(old('contract_type', $contract->contract_type) === 'framework')>Hợp đồng khung</option>
                    <option value="installment" @selected(old('contract_type', $contract->contract_type) === 'installment')>Theo đợt giao</option>
                </select>
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Giá trị hợp đồng</label>
                <div class="flex gap-1">
                    <input type="number" step="0.01" min="0" name="total_value" value="{{ old('total_value', (float) ($contract->total_value ?? 0)) }}" class="flex-1 h-8 px-2 border border-[#E2E8F0] rounded tabular-nums">
                    <select name="currency_code" class="h-8 px-1.5 border border-[#E2E8F0] rounded bg-white">
                        <option value="VND" @selected(old('currency_code', $contract->currency_code ?? 'VND') === 'VND')>VND</option>
                        <option value="USD" @selected(old('currency_code', $contract->currency_code) === 'USD')>USD</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Ngày ký</label>
                <input type="date" name="signed_date" value="{{ old('signed_date', optional($contract->signed_date)->toDateString()) }}" class="w-full h-8 px-2 border border-[#E2E8F0] rounded">
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Ngày hiệu lực</label>
                <input type="date" name="effective_date" value="{{ old('effective_date', optional($contract->effective_date)->toDateString()) }}" class="w-full h-8 px-2 border border-[#E2E8F0] rounded">
            </div>
            <div>
                <label class="block text-[12px] text-[#64748B] mb-1">Ngày hết hiệu lực</label>
                <input type="date" name="expiry_date" value="{{ old('expiry_date', optional($contract->expiry_date)->toDateString()) }}" class="w-full h-8 px-2 border border-[#E2E8F0] rounded">
            </div>
            <div class="md:col-span-3 grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Điều khoản thanh toán</label>
                    <textarea name="payment_terms" rows="2" class="w-full p-2 border border-[#E2E8F0] rounded">{{ old('payment_terms', $contract->payment_terms) }}</textarea>
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Ghi chú</label>
                    <textarea name="note" rows="2" class="w-full p-2 border border-[#E2E8F0] rounded">{{ old('note', $contract->note) }}</textarea>
                </div>
            </div>
        </div>
    </form>
</x-layouts.crm>
