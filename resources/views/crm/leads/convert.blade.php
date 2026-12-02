<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Tiềm Năng', 'url' => route('leads.index')], ['label' => $lead->code, 'url' => route('leads.show', $lead)], ['label' => 'Chuyển Đổi']]">
    <div class="max-w-3xl bg-white border border-[#E2E8F0] rounded-md p-4" x-data="{ mode: '{{ $customerDuplicates['definite'] !== [] ? 'existing_customer' : 'new_customer' }}' }">
        <h1 class="text-[18px] font-semibold text-[#0F172A] mb-1">Chuyển Đổi Tiềm Năng {{ $lead->code }}</h1>
        <p class="text-[12.5px] text-[#64748B] mb-4">
            Thao tác chạy trong database transaction: giữ nguyên Tiềm năng nguồn, chuyển ghi chú &amp; tags sang Khách hàng.
        </p>

        @if ($customerDuplicates['definite'] !== [] || $customerDuplicates['suspected'] !== [])
            <div class="mb-4 p-3 rounded border border-[#D97706]/40 bg-[#D97706]/10 text-[13px]">
                <div class="font-semibold text-[#D97706] mb-1">Phát hiện Khách hàng có thể trùng khớp trong hệ thống:</div>
                <ul class="space-y-1">
                    @foreach ($customerDuplicates['definite'] as $dup)
                        <li>
                            <strong>{{ $dup['code'] }} — {{ $dup['name'] }}</strong>
                            (Trùng {{ implode(', ', $dup['reasons']) }})
                        </li>
                    @endforeach
                    @foreach ($customerDuplicates['suspected'] as $dup)
                        <li>{{ $dup['code'] }} — {{ $dup['name'] }} ({{ implode(', ', $dup['reasons']) }})</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('leads.convert', $lead) }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="p-3 border rounded cursor-pointer flex items-start gap-2" :class="mode === 'new_customer' ? 'border-[#2563EB] bg-[#2563EB]/5' : 'border-[#E2E8F0]'">
                    <input type="radio" name="conversion_mode" value="new_customer" x-model="mode" class="mt-0.5">
                    <div>
                        <div class="font-semibold text-[13px]">Tạo Khách Hàng Mới</div>
                        <div class="text-[12px] text-[#64748B]">Sinh mã KH mới và chuyển dữ liệu từ Tiềm năng.</div>
                    </div>
                </label>

                <label class="p-3 border rounded cursor-pointer flex items-start gap-2" :class="mode === 'existing_customer' ? 'border-[#2563EB] bg-[#2563EB]/5' : 'border-[#E2E8F0]'">
                    <input type="radio" name="conversion_mode" value="existing_customer" x-model="mode" class="mt-0.5">
                    <div>
                        <div class="font-semibold text-[13px]">Gắn Vào Khách Hàng Đã Tồn Tại</div>
                        <div class="text-[12px] text-[#64748B]">Tránh tạo trùng hồ sơ khách hàng cũ.</div>
                    </div>
                </label>
            </div>

            <div x-show="mode === 'new_customer'" class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded">
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Tên Khách Hàng *</label>
                    <input type="text" name="customer_name" value="{{ old('customer_name', $lead->company_name ?: $lead->full_name) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Loại Khách Hàng</label>
                    <select name="entity_kind" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        <option value="organization" @selected($lead->entity_type === 'organization' || !empty($lead->company_name))>Doanh nghiệp / Tổ chức</option>
                        <option value="individual" @selected($lead->entity_type === 'individual' && empty($lead->company_name))>Cá nhân</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Mã số thuế (nếu là DN)</label>
                    <input type="text" name="tax_code" value="{{ old('tax_code') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                </div>
            </div>

            <div x-show="mode === 'existing_customer'" x-cloak class="p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded">
                <label class="block text-[12.5px] font-medium mb-1">Chọn Khách Hàng Đích *</label>
                <select name="existing_customer_id" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                    <option value="">-- Chọn khách hàng --</option>
                    @foreach ($existingCustomers as $cust)
                        <option value="{{ $cust->id }}">{{ $cust->code }} — {{ $cust->name }} ({{ $cust->phone ?? $cust->tax_code ?? '—' }})</option>
                    @endforeach
                </select>
            </div>

            <div class="p-3 border border-[#E2E8F0] rounded space-y-2">
                <label class="flex items-center gap-2 text-[13px] font-medium">
                    <input type="checkbox" name="create_contact" value="1" checked class="rounded border-[#E2E8F0]">
                    <span>Tạo Liên hệ mới từ thông tin {{ $lead->full_name }}</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[12px] text-[#64748B] mb-1">Họ tên liên hệ</label>
                        <input type="text" name="contact_full_name" value="{{ $lead->full_name }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                    </div>
                    @if ($matchingContacts !== [])
                        <div>
                            <label class="block text-[12px] text-[#64748B] mb-1">Hoặc chọn liên hệ trùng đã có</label>
                            <select name="existing_contact_id" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                                <option value="">Tạo liên hệ mới</option>
                                @foreach ($matchingContacts as $mc)
                                    <option value="{{ $mc['id'] }}">{{ $mc['code'] }} — {{ $mc['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
            </div>

            <div class="p-3 border border-[#E2E8F0] rounded space-y-2">
                <label class="flex items-center gap-2 text-[13px] font-medium">
                    <input type="checkbox" name="create_opportunity" value="1" class="rounded border-[#E2E8F0]">
                    <span>Tạo Cơ Hội Bán Hàng ngay khi chuyển đổi</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[12px] text-[#64748B] mb-1">Tên cơ hội</label>
                        <input type="text" name="opportunity_name" value="Cơ hội - {{ $lead->company_name ?: $lead->full_name }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[12px] text-[#64748B] mb-1">Giá trị dự kiến (₫)</label>
                        <input type="number" name="opportunity_value" value="{{ $lead->expected_budget ?? 0 }}" min="0" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] tabular-nums">
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 pt-2">
                <button type="submit" class="h-9 px-4 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium">
                    Xác Nhận Chuyển Đổi
                </button>
                <a href="{{ route('leads.show', $lead) }}" class="h-9 px-3 rounded border border-[#E2E8F0] text-[13px] inline-flex items-center">
                    Quay Lại
                </a>
            </div>
        </form>
    </div>
</x-layouts.crm>
