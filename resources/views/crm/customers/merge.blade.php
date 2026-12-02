<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Khách Hàng', 'url' => route('customers.index')], ['label' => 'Gộp Trùng']]">
    <div class="max-w-4xl bg-white border border-[#E2E8F0] rounded-md p-4">
        <h1 class="text-[18px] font-semibold text-[#0F172A] mb-1">Gộp Dữ Liệu Trùng Khách Hàng</h1>
        <p class="text-[12.5px] text-[#64748B] mb-4">
            Chọn bản ghi chính để giữ lại; toàn bộ địa chỉ, liên hệ, ghi chú và lịch sử sẽ được chuyển về bản ghi chính (không xóa vật lý dữ liệu).
        </p>

        @if ($selected->count() < 2)
            <form method="GET" action="{{ route('customers.merge.form') }}" class="space-y-3" x-data="{ picked: [] }">
                <div class="text-[13px] font-medium">Chọn ít nhất 2 khách hàng cần gộp từ danh sách gần đây:</div>
                <div class="max-h-72 overflow-y-auto border border-[#E2E8F0] rounded divide-y divide-[#E2E8F0]">
                    @foreach ($allCustomers as $cust)
                        <label class="flex items-center justify-between px-3 py-2 text-[13px] hover:bg-[#F8FAFC] cursor-pointer">
                            <span class="flex items-center gap-2">
                                <input type="checkbox" :value="{{ $cust->id }}" x-model="picked">
                                <span class="font-mono text-[#64748B]">{{ $cust->code }}</span>
                                <span class="font-medium">{{ $cust->name }}</span>
                            </span>
                            <span class="text-[12px] text-[#64748B]">{{ $cust->tax_code ?? $cust->phone ?? $cust->email ?? '—' }}</span>
                        </label>
                    @endforeach
                </div>
                <input type="hidden" name="ids" :value="picked.join(',')">
                <button type="submit" :disabled="picked.length < 2" class="h-8 px-4 rounded bg-[#2563EB] disabled:opacity-50 text-white text-[13px] font-medium">
                    Tiếp Tục Xem Trước Gộp Trùng
                </button>
            </form>
        @else
            <form method="POST" action="{{ route('customers.merge') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-[13px] font-medium mb-1">Chọn Khách Hàng Chính (Master) *</label>
                    <select name="master_id" required class="w-full h-9 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                        @foreach ($selected as $cust)
                            <option value="{{ $cust->id }}">{{ $cust->code }} — {{ $cust->name }}</option>
                        @endforeach
                    </select>
                </div>

                @foreach ($selected->skip(1) as $sec)
                    <input type="hidden" name="secondary_ids[]" value="{{ $sec->id }}">
                @endforeach

                <div class="overflow-x-auto border border-[#E2E8F0] rounded">
                    <table class="w-full text-left text-[13px] border-collapse">
                        <thead class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[#64748B]">
                            <tr class="h-9">
                                <th class="px-3">Trường dữ liệu</th>
                                @foreach ($selected as $cust)
                                    <th class="px-3">{{ $cust->code }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            @foreach (['name' => 'Tên khách hàng', 'tax_code' => 'Mã số thuế', 'phone' => 'Điện thoại', 'email' => 'Email'] as $field => $label)
                                <tr class="h-10">
                                    <td class="px-3 font-medium">{{ $label }}</td>
                                    @foreach ($selected as $idx => $cust)
                                        <td class="px-3">
                                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                <input type="radio" name="field_choices[{{ $field }}]" value="{{ $cust->$field }}" @checked($idx === 0)>
                                                <span>{{ $cust->$field ?: '—' }}</span>
                                            </label>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Ghi chú lý do gộp</label>
                    <input type="text" name="notes" placeholder="VD: Gộp hồ sơ trùng MST" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="h-9 px-4 rounded bg-[#2563EB] text-white text-[13px] font-medium">Xác Nhận Gộp Trùng</button>
                    <a href="{{ route('customers.index') }}" class="h-9 px-3 rounded border border-[#E2E8F0] text-[13px] inline-flex items-center">Hủy</a>
                </div>
            </form>
        @endif
    </div>
</x-layouts.crm>
