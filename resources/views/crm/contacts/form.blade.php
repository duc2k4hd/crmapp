<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Liên Hệ', 'url' => route('contacts.index')], ['label' => 'Thêm mới']]">
    <div class="max-w-2xl bg-white border border-[#E2E8F0] rounded-md p-4">
        <h1 class="text-[18px] font-semibold text-[#0F172A] mb-4">Thêm Liên Hệ Mới</h1>

        <form method="POST" action="{{ route('contacts.store') }}" class="space-y-3.5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Họ và tên *</label>
                    <input type="text" name="full_name" value="{{ old('full_name') }}" required class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Khách hàng liên kết</label>
                    <select name="customer_id" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        <option value="">Chọn khách hàng...</option>
                        @foreach ($customers as $cust)
                            <option value="{{ $cust->id }}" @selected((int) old('customer_id', $preselectedCustomerId) === $cust->id)>{{ $cust->code }} — {{ $cust->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Chức danh</label>
                    <input type="text" name="job_title" value="{{ old('job_title') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Điện thoại</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Email công việc</label>
                    <input type="email" name="work_email" value="{{ old('work_email') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Vai trò quyết định</label>
                    <input type="text" name="decision_role" value="{{ old('decision_role') }}" placeholder="VD: Người quyết định, Kế toán..." class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>
            </div>

            <div class="flex flex-wrap gap-4 text-[13px] pt-1">
                <label class="flex items-center gap-1.5"><input type="checkbox" name="is_representative" value="1"> Người đại diện</label>
                <label class="flex items-center gap-1.5"><input type="checkbox" name="is_invoice_recipient" value="1"> Nhận hóa đơn</label>
                <label class="flex items-center gap-1.5"><input type="checkbox" name="is_delivery_recipient" value="1"> Nhận hàng</label>
            </div>

            <div class="flex items-center gap-2 pt-2">
                <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] text-white text-[13px] font-medium">Tạo Liên Hệ</button>
                <a href="{{ route('contacts.index') }}" class="h-8 px-3 rounded border border-[#E2E8F0] text-[13px] inline-flex items-center">Hủy</a>
            </div>
        </form>
    </div>
</x-layouts.crm>
