@php
    $isEdit = $lead->exists;
@endphp

<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Tiềm Năng', 'url' => route('leads.index')], ['label' => $isEdit ? $lead->code : 'Thêm mới']]">
    <div class="max-w-3xl bg-white border border-[#E2E8F0] rounded-md p-4">
        <h1 class="text-[18px] font-semibold text-[#0F172A] mb-4">
            {{ $isEdit ? "Chỉnh Sửa Tiềm Năng {$lead->code}" : 'Thêm Tiềm Năng Mới' }}
        </h1>

        <form method="POST" action="{{ $isEdit ? route('leads.update', $lead) : route('leads.store') }}" class="space-y-3.5">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Họ và tên *</label>
                    <input type="text" name="full_name" value="{{ old('full_name', $lead->full_name) }}" required class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Loại đối tượng</label>
                    <select name="entity_type" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        <option value="individual" @selected(old('entity_type', $lead->entity_type) === 'individual')>Cá nhân</option>
                        <option value="organization" @selected(old('entity_type', $lead->entity_type) === 'organization')>Doanh nghiệp / Tổ chức</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Công ty / Tổ chức</label>
                    <input type="text" name="company_name" value="{{ old('company_name', $lead->company_name) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Chức danh</label>
                    <input type="text" name="job_title" value="{{ old('job_title', $lead->job_title) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Điện thoại</label>
                    <input type="text" name="phone" value="{{ old('phone', $lead->phone) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email', $lead->email) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Nguồn tiềm năng</label>
                    <select name="source_id" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        <option value="">Chọn nguồn...</option>
                        @foreach ($sources as $src)
                            <option value="{{ $src->id }}" @selected((int) old('source_id', $lead->source_id) === $src->id)>{{ $src->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Ngân sách dự kiến (₫)</label>
                    <input type="number" name="expected_budget" value="{{ old('expected_budget', $lead->expected_budget) }}" min="0" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] tabular-nums">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Trạng thái chăm sóc</label>
                    <select name="status" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        @foreach (['uncontacted' => 'Chưa Tiếp Cận', 'contacting' => 'Đang Liên Hệ', 'contacted' => 'Đã Liên Hệ', 'qualified_need' => 'Có Nhu Cầu', 'consulting' => 'Đang Tư Vấn', 'qualified' => 'Đủ Điều Kiện', 'no_need' => 'Chưa Có Nhu Cầu', 'unqualified' => 'Không Phù Hợp'] as $k => $v)
                            <option value="{{ $k }}" @selected(old('status', $lead->status) === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Địa chỉ</label>
                    <input type="text" name="address" value="{{ old('address', $lead->address) }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
            </div>

            <div>
                <label class="block text-[12.5px] font-medium mb-1">Nhu cầu chi tiết</label>
                <textarea name="need" rows="3" class="w-full p-2.5 border border-[#E2E8F0] rounded text-[13px]">{{ old('need', $lead->need) }}</textarea>
            </div>

            <div>
                <label class="block text-[12.5px] font-medium mb-1">Ghi chú</label>
                <textarea name="notes" rows="2" class="w-full p-2.5 border border-[#E2E8F0] rounded text-[13px]">{{ old('notes', $lead->notes) }}</textarea>
            </div>

            <div class="flex items-center gap-2 pt-2">
                <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium">
                    {{ $isEdit ? 'Lưu Cập Nhật' : 'Tạo Tiềm Năng' }}
                </button>
                <a href="{{ $isEdit ? route('leads.show', $lead) : route('leads.index') }}" class="h-8 px-3 rounded border border-[#E2E8F0] text-[13px] inline-flex items-center">
                    Hủy
                </a>
            </div>
        </form>
    </div>
</x-layouts.crm>
