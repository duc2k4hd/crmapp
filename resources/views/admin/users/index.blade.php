<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Quản Trị Hệ Thống'], ['label' => 'Nhân Sự & Phòng Ban']]">
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-[18px] font-semibold text-[#0F172A]">Quản Lý Nhân Sự &amp; Phòng Ban</h1>
                <p class="text-[12.5px] text-[#64748B]">Chỉ tài khoản Toàn Quyền được cấp tài khoản mới, gán vai trò, đổi mật khẩu hoặc khóa truy cập nhân sự tức thì.</p>
            </div>
            <a href="{{ route('admin.roles.index') }}" class="px-3 py-1.5 rounded border border-[#2563EB] text-[#2563EB] hover:bg-[#2563EB]/5 text-[13px] font-medium">
                Cấu Hình Vai Trò &amp; Ma Trận Quyền →
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            {{-- Form tạo nhân viên --}}
            <div class="lg:col-span-2 bg-white border border-[#E2E8F0] rounded-md p-4">
                <h2 class="text-[14px] font-semibold text-[#0F172A] mb-3">Cấp Tài Khoản Nhân Sự Mới</h2>
                <form method="POST" action="{{ route('admin.users.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[13px]">
                    @csrf
                    <div>
                        <label class="block text-[12px] font-medium text-[#475569] mb-1">Họ và tên *</label>
                        <input type="text" name="name" required class="w-full h-9 px-2.5 rounded border border-[#E2E8F0]" placeholder="Nguyễn Văn A">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#475569] mb-1">Email đăng nhập *</label>
                        <input type="email" name="email" required class="w-full h-9 px-2.5 rounded border border-[#E2E8F0]" placeholder="sales1@crmapp.id.vn">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#475569] mb-1">Số điện thoại</label>
                        <input type="text" name="phone" class="w-full h-9 px-2.5 rounded border border-[#E2E8F0]" placeholder="0901234567">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#475569] mb-1">Mật khẩu tạm (≥ 8 ký tự, chữ &amp; số) *</label>
                        <input type="text" name="password" required class="w-full h-9 px-2.5 rounded border border-[#E2E8F0]" placeholder="Sales@2026">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#475569] mb-1">Phòng ban</label>
                        <select name="department_id" class="w-full h-9 px-2.5 rounded border border-[#E2E8F0]">
                            <option value="">-- Chọn phòng ban --</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->code }} — {{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#475569] mb-1">Vai trò phân quyền *</label>
                        <select name="role_id" required class="w-full h-9 px-2.5 rounded border border-[#E2E8F0]">
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}">
                                    {{ $role->name }} ({{ $role->data_scope === 'all' ? 'Toàn công ty' : ($role->data_scope === 'department' ? 'Phòng ban' : 'Chỉ của tôi') }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2 flex items-center justify-between pt-1">
                        <label class="inline-flex items-center gap-2 text-[12.5px] text-[#334155]">
                            <input type="checkbox" name="must_change_password" value="1" checked class="rounded border-[#CBD5E1]">
                            <span>Bắt buộc nhân viên đổi mật khẩu ngay lần đăng nhập đầu tiên</span>
                        </label>
                        <button type="submit" class="px-4 py-1.5 rounded bg-[#2563EB] text-white font-medium hover:bg-[#1D4ED8]">
                            + Cấp Tài Khoản
                        </button>
                    </div>
                </form>
            </div>

            {{-- Form tạo phòng ban --}}
            <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
                <h2 class="text-[14px] font-semibold text-[#0F172A] mb-3">Tạo Phòng Ban Mới</h2>
                <form method="POST" action="{{ route('admin.departments.store') }}" class="space-y-3 text-[13px]">
                    @csrf
                    <div>
                        <label class="block text-[12px] font-medium text-[#475569] mb-1">Mã phòng ban *</label>
                        <input type="text" name="code" required class="w-full h-9 px-2.5 rounded border border-[#E2E8F0]" placeholder="PKD-HN">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#475569] mb-1">Tên phòng ban *</label>
                        <input type="text" name="name" required class="w-full h-9 px-2.5 rounded border border-[#E2E8F0]" placeholder="Phòng Kinh Doanh Miền Bắc">
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#475569] mb-1">Trực thuộc phòng ban</label>
                        <select name="parent_id" class="w-full h-9 px-2.5 rounded border border-[#E2E8F0]">
                            <option value="">-- Cấp cao nhất --</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="w-full py-1.5 rounded border border-[#0F172A] text-[#0F172A] font-medium hover:bg-[#F8FAFC]">
                        + Thêm Phòng Ban
                    </button>
                </form>
            </div>
        </div>

        {{-- Danh sách nhân sự --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md overflow-hidden">
            <div class="px-4 py-3 border-b border-[#E2E8F0] flex items-center justify-between">
                <h2 class="text-[14px] font-semibold text-[#0F172A]">Danh Sách Tài Khoản Đội Nhóm ({{ $users->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-[13px] text-left">
                    <thead class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[#475569] text-[12px]">
                        <tr>
                            <th class="px-3 py-2">Nhân Sự</th>
                            <th class="px-3 py-2">Phòng Ban &amp; Vai Trò</th>
                            <th class="px-3 py-2">Chính Sách DLP</th>
                            <th class="px-3 py-2">Trạng Thái &amp; 2FA</th>
                            <th class="px-3 py-2">Thao Tác Quản Trị</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @foreach ($users as $member)
                            <tr class="{{ $member->is_active ? '' : 'bg-[#FEF2F2]/60' }}">
                                <td class="px-3 py-2.5 align-top">
                                    <div class="font-medium text-[#0F172A]">{{ $member->name }}</div>
                                    <div class="text-[11.5px] text-[#64748B]">{{ $member->code }} · {{ $member->email }}</div>
                                    @if ($member->last_login_at)
                                        <div class="text-[11px] text-[#94A3B8]">Đăng nhập cuối: {{ \App\Support\AppFormatter::datetime($member->last_login_at) }} ({{ $member->last_login_ip }})</div>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 align-top">
                                    <form method="POST" action="{{ route('admin.users.update', $member) }}" class="flex flex-wrap items-center gap-1.5">
                                        @csrf
                                        @method('PUT')
                                        <select name="department_id" class="h-8 px-2 rounded border border-[#E2E8F0] text-[12px]">
                                            <option value="">-- Không phòng --</option>
                                            @foreach ($departments as $dept)
                                                <option value="{{ $dept->id }}" @selected($member->department_id === $dept->id)>{{ $dept->name }}</option>
                                            @endforeach
                                        </select>
                                        <select name="role_id" class="h-8 px-2 rounded border border-[#E2E8F0] text-[12px]">
                                            @foreach ($roles as $role)
                                                <option value="{{ $role->id }}" @selected($member->role_id === $role->id)>{{ $role->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="h-8 px-2.5 rounded border border-[#2563EB] text-[#2563EB] hover:bg-[#2563EB]/5 text-[12px]">
                                            Lưu
                                        </button>
                                    </form>
                                </td>
                                <td class="px-3 py-2.5 align-top text-[12px] space-y-1">
                                    @php $scope = $member->dataScope(); @endphp
                                    <div>
                                        <span class="px-1.5 py-0.5 rounded {{ $scope === 'all' ? 'bg-[#2563EB]/10 text-[#2563EB]' : ($scope === 'department' ? 'bg-[#D97706]/10 text-[#D97706]' : 'bg-[#0F172A]/10 text-[#0F172A]') }}">
                                            Phạm vi: {{ $scope === 'all' ? 'Toàn công ty' : ($scope === 'department' ? 'Phòng ban' : 'Chỉ của tôi') }}
                                        </span>
                                    </div>
                                    <div class="text-[11.5px] text-[#64748B]">
                                        Xuất CSV: <strong class="{{ $member->canExportData() ? 'text-[#16A34A]' : 'text-[#DC2626]' }}">{{ $member->canExportData() ? 'Được phép' : 'Bị chặn' }}</strong>
                                        · Che SĐT: <strong>{{ $member->shouldMaskContactInfo() ? 'Bật' : 'Tắt' }}</strong>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 align-top text-[12px] space-y-1">
                                    @if ($member->is_active)
                                        <span class="inline-block px-1.5 py-0.5 rounded bg-[#16A34A]/10 text-[#16A34A] font-medium">Đang hoạt động</span>
                                    @else
                                        <span class="inline-block px-1.5 py-0.5 rounded bg-[#DC2626]/10 text-[#DC2626] font-medium">Đã khóa</span>
                                        @if ($member->locked_reason)
                                            <div class="text-[11px] text-[#DC2626]">{{ $member->locked_reason }}</div>
                                        @endif
                                    @endif
                                    <div class="text-[11.5px] text-[#64748B]">
                                        2FA: {{ $member->hasTwoFactorEnabled() ? 'Đã bật' : 'Chưa bật' }}
                                        @if ($member->must_change_password)
                                            · <span class="text-[#D97706]">Chờ đổi mật khẩu</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 align-top space-y-1.5">
                                    @if (! $member->isSuperAdmin())
                                        <form method="POST" action="{{ route('admin.users.toggle-active', $member) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded text-[12px] font-medium {{ $member->is_active ? 'bg-[#DC2626]/10 text-[#DC2626] hover:bg-[#DC2626]/20' : 'bg-[#16A34A]/10 text-[#16A34A] hover:bg-[#16A34A]/20' }}">
                                                {{ $member->is_active ? 'Khóa & Đá Phiên' : 'Mở Khóa' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.users.reset-password', $member) }}" class="flex items-center gap-1 pt-1">
                                            @csrf
                                            <input type="text" name="new_password" required placeholder="Mật khẩu mới..." class="h-7 w-28 px-2 rounded border border-[#E2E8F0] text-[11.5px]">
                                            <button type="submit" class="h-7 px-2 rounded border border-[#E2E8F0] hover:bg-[#F8FAFC] text-[11.5px]">
                                                Đặt lại MK
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[11.5px] text-[#64748B] italic">Tài khoản Toàn Quyền được bảo vệ</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.crm>
