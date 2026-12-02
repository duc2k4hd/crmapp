<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Quản Trị Hệ Thống'], ['label' => 'Vai Trò & Phân Quyền']]">
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-[18px] font-semibold text-[#0F172A]">Vai Trò &amp; Ma Trận Phân Quyền Bảo Mật (RBAC + DLP)</h1>
                <p class="text-[12.5px] text-[#64748B]">Kiểm soát chi tiết quyền từng phân hệ, phạm vi nhìn thấy dữ liệu (Toàn công ty / Phòng ban / Chỉ của tôi), chặn xuất CSV và che SĐT/Email chống rò rỉ.</p>
            </div>
            <a href="{{ route('admin.users.index') }}" class="px-3 py-1.5 rounded border border-[#E2E8F0] bg-white text-[#0F172A] hover:bg-[#F8FAFC] text-[13px] font-medium">
                ← Quản Lý Nhân Sự
            </a>
        </div>

        {{-- Tạo vai trò mới --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold text-[#0F172A] mb-3">Tạo Vai Trò Tùy Chỉnh Mới</h2>
            <form method="POST" action="{{ route('admin.roles.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-[13px]">
                @csrf
                <div>
                    <label class="block text-[12px] font-medium text-[#475569] mb-1">Mã vai trò *</label>
                    <input type="text" name="code" required class="w-full h-9 px-2.5 rounded border border-[#E2E8F0]" placeholder="telesale">
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#475569] mb-1">Tên vai trò *</label>
                    <input type="text" name="name" required class="w-full h-9 px-2.5 rounded border border-[#E2E8F0]" placeholder="Nhân Viên Telesale">
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#475569] mb-1">Phạm vi dữ liệu *</label>
                    <select name="data_scope" class="w-full h-9 px-2.5 rounded border border-[#E2E8F0]">
                        <option value="own">Chỉ của tôi (An toàn nhất)</option>
                        <option value="department">Trong phòng ban</option>
                        <option value="all">Toàn công ty</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full h-9 rounded bg-[#2563EB] text-white font-medium hover:bg-[#1D4ED8]">
                        + Tạo Vai Trò
                    </button>
                </div>
                <div class="md:col-span-4 flex flex-wrap gap-4 text-[12.5px]">
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" name="mask_contact_info" value="1" checked class="rounded border-[#CBD5E1]">
                        <span>Che một phần SĐT &amp; Email trên danh sách (chống chụp màn hình)</span>
                    </label>
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" name="can_export_data" value="1" class="rounded border-[#CBD5E1]">
                        <span>Cho phép xuất hàng loạt CSV (chỉ bật cho vị trí tin cậy)</span>
                    </label>
                </div>
            </form>
        </div>

        {{-- Danh sách & Ma trận quyền từng vai trò --}}
        <div class="space-y-4">
            @foreach ($roles as $role)
                @php
                    $assignedIds = $role->permissions->pluck('id')->all();
                @endphp
                <div class="bg-white border border-[#E2E8F0] rounded-md overflow-hidden">
                    <div class="px-4 py-3 bg-[#F8FAFC] border-b border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-[14px] font-semibold text-[#0F172A]">{{ $role->name }}</h3>
                                <span class="text-[11.5px] px-1.5 py-0.5 rounded bg-white border border-[#E2E8F0] text-[#64748B]">{{ $role->code }}</span>
                                <span class="text-[11.5px] px-1.5 py-0.5 rounded bg-[#2563EB]/10 text-[#2563EB]">{{ $role->users_count }} nhân sự</span>
                                @if ($role->is_super_admin)
                                    <span class="text-[11.5px] px-1.5 py-0.5 rounded bg-[#DC2626]/10 text-[#DC2626] font-medium">Toàn Quyền Hệ Thống</span>
                                @endif
                            </div>
                            @if ($role->description)
                                <p class="text-[12px] text-[#64748B] mt-0.5">{{ $role->description }}</p>
                            @endif
                        </div>
                    </div>

                    @if ($role->is_super_admin)
                        <div class="p-4 text-[13px] text-[#475569]">
                            Vai trò <strong>Toàn Quyền (Super Admin)</strong> luôn có 100% quyền trên toàn bộ phân hệ, nhìn thấy toàn bộ dữ liệu công ty và không thể bị giới hạn để tránh khóa quản trị.
                        </div>
                    @else
                        <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="p-4 space-y-4 text-[13px]">
                            @csrf
                            @method('PUT')
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                <div>
                                    <label class="block text-[12px] font-medium text-[#475569] mb-1">Tên vai trò</label>
                                    <input type="text" name="name" value="{{ $role->name }}" required class="w-full h-8 px-2.5 rounded border border-[#E2E8F0]">
                                </div>
                                <div>
                                    <label class="block text-[12px] font-medium text-[#475569] mb-1">Phạm vi dữ liệu</label>
                                    <select name="data_scope" class="w-full h-8 px-2.5 rounded border border-[#E2E8F0]">
                                        <option value="own" @selected($role->data_scope === 'own')>Chỉ của tôi (own)</option>
                                        <option value="department" @selected($role->data_scope === 'department')>Trong phòng ban (department)</option>
                                        <option value="all" @selected($role->data_scope === 'all')>Toàn công ty (all)</option>
                                    </select>
                                </div>
                                <div class="md:col-span-2 flex flex-wrap items-center gap-4 pt-4 text-[12.5px]">
                                    <label class="inline-flex items-center gap-1.5">
                                        <input type="checkbox" name="can_export_data" value="1" @checked($role->can_export_data) class="rounded border-[#CBD5E1]">
                                        <span>Cho phép xuất CSV (DLP)</span>
                                    </label>
                                    <label class="inline-flex items-center gap-1.5">
                                        <input type="checkbox" name="mask_contact_info" value="1" @checked($role->mask_contact_info) class="rounded border-[#CBD5E1]">
                                        <span>Che SĐT/Email trên danh sách</span>
                                    </label>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                                @foreach ($permissionGroups as $moduleName => $perms)
                                    <div class="border border-[#E2E8F0] rounded p-2.5 bg-[#F8FAFC]/50">
                                        <div class="text-[11.5px] font-semibold uppercase text-[#475569] mb-2">{{ $moduleName }}</div>
                                        <div class="space-y-1.5">
                                            @foreach ($perms as $perm)
                                                <label class="flex items-start gap-2 text-[12.5px] text-[#0F172A] cursor-pointer">
                                                    <input
                                                        type="checkbox"
                                                        name="permission_ids[]"
                                                        value="{{ $perm->id }}"
                                                        @checked(in_array($perm->id, $assignedIds, true))
                                                        class="mt-0.5 rounded border-[#CBD5E1]"
                                                    >
                                                    <span>{{ $perm->name }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-1.5 rounded bg-[#0F172A] text-white text-[13px] font-medium hover:bg-[#1E293B]">
                                    Lưu Ma Trận Quyền Cho {{ $role->name }}
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.crm>
