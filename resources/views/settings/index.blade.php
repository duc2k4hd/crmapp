<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Cài Đặt Hệ Thống']]">
    <div class="mb-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">Cài Đặt Hệ Thống</h1>
        <p class="text-[12.5px] text-[#64748B]">Quản lý tập trung thông tin doanh nghiệp, quy tắc bán hàng, sinh mã chứng từ và giao diện.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-4">
        {{-- Menu nhóm cài đặt --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-2 h-fit space-y-0.5">
            @foreach ($groups as $groupKey => $groupLabel)
                <a
                    href="{{ route('settings.index', ['group' => $groupKey]) }}"
                    class="block px-3 py-2 rounded text-[13px] font-medium {{ $activeGroup === $groupKey ? 'bg-[#2563EB]/10 text-[#2563EB]' : 'text-[#0F172A] hover:bg-[#F8FAFC]' }}"
                >
                    {{ $groupLabel }}
                </a>
            @endforeach
        </div>

        {{-- Nội dung nhóm cài đặt --}}
        <div class="lg:col-span-3 bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[15px] font-semibold text-[#0F172A] mb-3 pb-2 border-b border-[#E2E8F0]">
                {{ $groups[$activeGroup] }}
            </h2>

            @if ($activeGroup === 'sequences')
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-[13px] border-collapse">
                        <thead class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[#64748B]">
                            <tr class="h-9">
                                <th class="px-3">Phân hệ</th>
                                <th class="px-3">Prefix</th>
                                <th class="px-3">Kèm năm</th>
                                <th class="px-3">Độ dài số</th>
                                <th class="px-3">Số hiện tại</th>
                                <th class="px-3">Mã tiếp theo</th>
                                <th class="px-3 text-right">Lưu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            @foreach ($sequences as $item)
                                @php($seq = $item['model'])
                                <tr class="h-11">
                                    <form method="POST" action="{{ route('settings.sequences.update', $seq) }}">
                                        @csrf
                                        @method('PUT')
                                        <td class="px-3 font-medium">{{ $seq->scope_key }}</td>
                                        <td class="px-3">
                                            <input type="text" name="prefix" value="{{ $seq->prefix }}" class="w-24 h-7 px-2 border border-[#E2E8F0] rounded uppercase text-[12.5px]">
                                        </td>
                                        <td class="px-3">
                                            <input type="checkbox" name="include_year" value="1" @checked($seq->include_year) class="rounded border-[#E2E8F0]">
                                        </td>
                                        <td class="px-3">
                                            <input type="number" name="padding" value="{{ $seq->padding }}" min="3" max="10" class="w-16 h-7 px-2 border border-[#E2E8F0] rounded tabular-nums text-[12.5px]">
                                        </td>
                                        <td class="px-3 tabular-nums text-[#64748B]">{{ $seq->current_number }}</td>
                                        <td class="px-3 font-mono text-[12.5px] text-[#2563EB]">{{ $item['preview'] }}</td>
                                        <td class="px-3 text-right">
                                            <button type="submit" class="h-7 px-2.5 rounded bg-[#2563EB] text-white text-[12px] font-medium">
                                                Lưu
                                            </button>
                                        </td>
                                    </form>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <form method="POST" action="{{ route('settings.update', ['group' => $activeGroup]) }}" class="space-y-3.5 max-w-2xl">
                    @csrf
                    @method('PUT')

                    @if ($activeGroup === 'company')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Tên doanh nghiệp *</label>
                                <input type="text" name="name" value="{{ old('name', $values['name'] ?? '') }}" required class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                            </div>
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Tên viết tắt</label>
                                <input type="text" name="short_name" value="{{ old('short_name', $values['short_name'] ?? '') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                            </div>
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Mã số thuế</label>
                                <input type="text" name="tax_code" value="{{ old('tax_code', $values['tax_code'] ?? '') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                            </div>
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Người đại diện</label>
                                <input type="text" name="representative" value="{{ old('representative', $values['representative'] ?? '') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                            </div>
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Hotline</label>
                                <input type="text" name="hotline" value="{{ old('hotline', $values['hotline'] ?? '') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                            </div>
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Email</label>
                                <input type="email" name="email" value="{{ old('email', $values['email'] ?? '') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[12.5px] font-medium mb-1">Website</label>
                            <input type="url" name="website" value="{{ old('website', $values['website'] ?? '') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                        </div>
                        <div>
                            <label class="block text-[12.5px] font-medium mb-1">Địa chỉ</label>
                            <input type="text" name="address" value="{{ old('address', $values['address'] ?? '') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                        </div>
                    @elseif ($activeGroup === 'sales')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Tiền tệ mặc định</label>
                                <select name="default_currency" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                                    <option value="VND" @selected(($values['default_currency'] ?? 'VND') === 'VND')>VND (₫)</option>
                                    <option value="USD" @selected(($values['default_currency'] ?? 'VND') === 'USD')>USD</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Thuế suất tham chiếu mặc định (%)</label>
                                <input type="number" step="0.01" name="default_tax_rate" value="{{ old('default_tax_rate', $values['default_tax_rate'] ?? '10') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Thời hạn hiệu lực báo giá (ngày)</label>
                                <input type="number" name="quotation_valid_days" value="{{ old('quotation_valid_days', $values['quotation_valid_days'] ?? '15') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Hạn mức công nợ mặc định</label>
                                <input type="number" name="default_credit_limit" value="{{ old('default_credit_limit', $values['default_credit_limit'] ?? '0') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Cơ sở ghi nhận doanh số</label>
                                <select name="sales_recognition_basis" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                                    <option value="pre_tax" @selected(($values['sales_recognition_basis'] ?? 'pre_tax') === 'pre_tax')>Trước thuế (sau chiết khấu)</option>
                                    <option value="post_tax" @selected(($values['sales_recognition_basis'] ?? 'pre_tax') === 'post_tax')>Sau thuế</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Nguồn ghi nhận khoản phải thu</label>
                                <select name="receivable_recognition_mode" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                                    <option value="on_confirmed_order" @selected(($values['receivable_recognition_mode'] ?? 'on_confirmed_order') === 'on_confirmed_order')>Khi xác nhận đơn hàng</option>
                                    <option value="on_issued_invoice" @selected(($values['receivable_recognition_mode'] ?? 'on_confirmed_order') === 'on_issued_invoice')>Khi phát hành hóa đơn</option>
                                </select>
                            </div>
                        </div>
                        <label class="flex items-center gap-2 text-[13px] pt-1">
                            <input type="checkbox" name="require_approved_quotation_for_order" value="1" @checked(!empty($values['require_approved_quotation_for_order'])) class="rounded border-[#E2E8F0]">
                            <span>Bắt buộc Báo giá phải được phê duyệt trước khi sinh Đơn hàng</span>
                        </label>
                    @elseif ($activeGroup === 'crm')
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Múi giờ nghiệp vụ</label>
                                <input type="text" name="business_timezone" value="{{ old('business_timezone', $values['business_timezone'] ?? 'Asia/Ho_Chi_Minh') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px]">
                            </div>
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Định dạng ngày</label>
                                <select name="date_format" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                                    <option value="d/m/Y" @selected(($values['date_format'] ?? 'd/m/Y') === 'd/m/Y')>dd/MM/yyyy</option>
                                    <option value="Y-m-d" @selected(($values['date_format'] ?? 'd/m/Y') === 'Y-m-d')>yyyy-MM-dd</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Ngày đầu tuần</label>
                                <select name="week_starts_on" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                                    <option value="monday" @selected(($values['week_starts_on'] ?? 'monday') === 'monday')>Thứ Hai</option>
                                    <option value="sunday" @selected(($values['week_starts_on'] ?? 'monday') === 'sunday')>Chủ Nhật</option>
                                </select>
                            </div>
                        </div>
                    @elseif ($activeGroup === 'system')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Lưu trữ Audit Log (ngày)</label>
                                <input type="number" name="audit_retention_days" value="{{ old('audit_retention_days', $values['audit_retention_days'] ?? '365') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[12.5px] font-medium mb-1">Lưu trữ Backup (ngày)</label>
                                <input type="number" name="backup_retention_days" value="{{ old('backup_retention_days', $values['backup_retention_days'] ?? '30') }}" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] tabular-nums">
                            </div>
                        </div>
                    @elseif ($activeGroup === 'ui')
                        <div class="space-y-2.5">
                            <label class="flex items-center gap-2 text-[13px]">
                                <input type="checkbox" name="compact_mode" value="1" @checked(!empty($values['compact_mode'])) class="rounded border-[#E2E8F0]">
                                <span>Bật chế độ mật độ cao (Compact Mode)</span>
                            </label>
                            <label class="flex items-center gap-2 text-[13px]">
                                <input type="checkbox" name="sidebar_collapsed" value="1" @checked(!empty($values['sidebar_collapsed'])) class="rounded border-[#E2E8F0]">
                                <span>Thu gọn Sidebar mặc định khi mở trang</span>
                            </label>
                            <div class="max-w-xs">
                                <label class="block text-[12.5px] font-medium mb-1">Trang mặc định sau đăng nhập</label>
                                <select name="default_page" class="w-full h-8 px-2.5 border border-[#E2E8F0] rounded text-[13px] bg-white">
                                    <option value="dashboard" @selected(($values['default_page'] ?? 'dashboard') === 'dashboard')>Tổng Quan Kinh Doanh</option>
                                    <option value="audit-logs" @selected(($values['default_page'] ?? 'dashboard') === 'audit-logs')>Nhật Ký Hệ Thống</option>
                                    <option value="settings" @selected(($values['default_page'] ?? 'dashboard') === 'settings')>Cài Đặt Hệ Thống</option>
                                    <option value="security" @selected(($values['default_page'] ?? 'dashboard') === 'security')>Bảo Mật &amp; 2FA</option>
                                </select>
                            </div>
                        </div>
                    @endif

                    <div class="pt-2">
                        <button type="submit" class="h-8 px-4 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium">
                            Lưu Cấu Hình
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-layouts.crm>
