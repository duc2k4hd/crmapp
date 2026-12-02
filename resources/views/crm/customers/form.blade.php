@php
    $isEdit = $customer->exists;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Khách Hàng', 'url' => route('customers.index')], ['label' => $isEdit ? $customer->code : 'Thêm mới']]">
    <div class="max-w-3xl bg-white border border-[#E2E8F0] rounded-md p-4">
        <h1 class="text-[18px] font-semibold text-[#0F172A] mb-4">
            {{ $isEdit ? "Chỉnh Sửa Khách Hàng {$customer->code}" : 'Thêm Khách Hàng Mới' }}
        </h1>

        @if (session('duplicate_warnings'))
            <div class="mb-4 p-3 rounded border border-[#D97706]/40 bg-[#D97706]/10 text-[13px]">
                <div class="font-semibold text-[#D97706] mb-1">Khách hàng có thông tin trùng khớp:</div>
                <ul class="space-y-1">
                    @foreach (session('duplicate_warnings') as $dup)
                        <li>
                            <a href="{{ $dup['url'] }}" class="text-[#2563EB] hover:underline font-medium">{{ $dup['code'] }} — {{ $dup['name'] }}</a>
                            (Trùng: {{ implode(', ', $dup['reasons']) }})
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $isEdit ? route('customers.update', $customer) : route('customers.store') }}" class="space-y-3.5">
            @csrf
            @if ($isEdit)
                @method('PUT')
                <input type="hidden" name="version" value="{{ $customer->version }}">
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Tên khách hàng *</label>
                    <input type="text" name="name" value="{{ old('name', $customer->name) }}" required class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Loại khách hàng</label>
                    <select name="entity_kind" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        <option value="organization" @selected(old('entity_kind', $customer->entity_kind) === 'organization')>Khách hàng doanh nghiệp</option>
                        <option value="individual" @selected(old('entity_kind', $customer->entity_kind) === 'individual')>Khách hàng cá nhân</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Mã số thuế</label>
                    <input type="text" name="tax_code" value="{{ old('tax_code', $customer->tax_code) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Người đại diện</label>
                    <input type="text" name="representative_name" value="{{ old('representative_name', $customer->representative_name) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Điện thoại</label>
                    <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email', $customer->email) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Nhóm khách hàng</label>
                    <select name="customer_group_id" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        <option value="">Chọn nhóm...</option>
                        @foreach ($groups as $grp)
                            <option value="{{ $grp->id }}" @selected((int) old('customer_group_id', $customer->customer_group_id) === $grp->id)>{{ $grp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Trạng thái</label>
                    <select name="status" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        @foreach (['new' => 'Khách mới', 'active' => 'Đang giao dịch', 'needs_care' => 'Cần chăm sóc', 'inactive' => 'Ngừng giao dịch', 'blacklisted' => 'Hạn chế'] as $k => $v)
                            <option value="{{ $k }}" @selected(old('status', $customer->status) === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Hạn mức công nợ (₫)</label>
                    <input type="number" name="credit_limit" value="{{ old('credit_limit', $customer->credit_limit ?? 0) }}" min="0" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] tabular-nums">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Số ngày được nợ</label>
                    <input type="number" name="debt_days" value="{{ old('debt_days', $customer->debt_days ?? 0) }}" min="0" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] tabular-nums">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Điều khoản thanh toán</label>
                    <input type="text" name="payment_terms" value="{{ old('payment_terms', $customer->payment_terms) }}" placeholder="VD: 30 ngày" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Ngành nghề</label>
                    <input type="text" name="industry" value="{{ old('industry', $customer->industry) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
            </div>

            @if (! $isEdit)
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded">
                    <div class="sm:col-span-2">
                        <label class="block text-[12.5px] font-medium mb-1">Địa chỉ trụ sở chính</label>
                        <input type="text" name="address_line" value="{{ old('address_line') }}" placeholder="Số nhà, đường..." class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                    </div>
                    <div>
                        <label class="block text-[12.5px] font-medium mb-1">Tỉnh / Thành phố</label>
                        <input type="text" name="province" value="{{ old('province') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                    </div>
                </div>
            @endif

            @if (session('duplicate_warnings'))
                <label class="flex items-center gap-2 text-[13px] text-[#D97706] font-medium">
                    <input type="checkbox" name="confirm_duplicate" value="1" class="rounded border-[#E2E8F0]">
                    <span>Tôi xác nhận vẫn tạo mới khách hàng này dù có cảnh báo trùng</span>
                </label>
            @endif

            <div class="flex items-center gap-2 pt-2">
                <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium">
                    {{ $isEdit ? 'Lưu Cập Nhật' : 'Tạo Khách Hàng' }}
                </button>
                <a href="{{ $isEdit ? route('customers.show', $customer) : route('customers.index') }}" class="h-8 px-3 rounded border border-[#E2E8F0] text-[13px] inline-flex items-center">
                    Hủy
                </a>
            </div>
        </form>
    </div>
</x-layouts.crm>
