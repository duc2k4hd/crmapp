<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Bàn làm việc & CRM Core
            ['module' => 'Bàn Làm Việc', 'code' => 'dashboard.view', 'name' => 'Xem Tổng quan kinh doanh'],
            ['module' => 'Bàn Làm Việc', 'code' => 'activities.manage', 'name' => 'Quản lý Công việc & Lịch làm việc'],
            ['module' => 'Khách Hàng (CRM)', 'code' => 'lead_pools.manage', 'name' => 'Nhận & quản lý Ao cơ hội'],
            ['module' => 'Khách Hàng (CRM)', 'code' => 'leads.manage', 'name' => 'Quản lý & chuyển đổi Tiềm năng'],
            ['module' => 'Khách Hàng (CRM)', 'code' => 'customers.view', 'name' => 'Xem hồ sơ Khách hàng & Liên hệ'],
            ['module' => 'Khách Hàng (CRM)', 'code' => 'customers.manage', 'name' => 'Tạo, sửa & gộp Khách hàng / Liên hệ'],

            // Bán hàng
            ['module' => 'Bán Hàng', 'code' => 'opportunities.manage', 'name' => 'Quản lý Cơ hội & Kanban'],
            ['module' => 'Bán Hàng', 'code' => 'quotations.manage', 'name' => 'Lập & gửi Báo giá'],
            ['module' => 'Bán Hàng', 'code' => 'quotations.approve', 'name' => 'Phê duyệt Báo giá (kể cả dưới giá sàn)'],
            ['module' => 'Bán Hàng', 'code' => 'orders.view', 'name' => 'Xem Đơn hàng & Hợp đồng'],
            ['module' => 'Bán Hàng', 'code' => 'orders.manage', 'name' => 'Tạo, sửa & xác nhận Đơn hàng / Hợp đồng'],
            ['module' => 'Bán Hàng', 'code' => 'sales_recognition.request', 'name' => 'Đề nghị ghi nhận doanh số'],
            ['module' => 'Bán Hàng', 'code' => 'sales_recognition.approve', 'name' => 'Duyệt & hủy bút toán Ghi nhận doanh số'],

            // Hàng hóa & Kho
            ['module' => 'Hàng Hóa & Kho', 'code' => 'products.view', 'name' => 'Xem Hàng hóa, Chính sách giá & Khuyến mại'],
            ['module' => 'Hàng Hóa & Kho', 'code' => 'products.manage', 'name' => 'Tạo, sửa Hàng hóa, Chính sách giá & Khuyến mại'],
            ['module' => 'Hàng Hóa & Kho', 'code' => 'inventory.manage', 'name' => 'Quản lý Kho, Tồn kho, Giao hàng & Yêu cầu mua'],

            // Tài chính & Công nợ
            ['module' => 'Tài Chính', 'code' => 'finance.view', 'name' => 'Xem Hóa đơn, Thanh toán, Công nợ & Trả hàng'],
            ['module' => 'Tài Chính', 'code' => 'finance.manage', 'name' => 'Xuất hóa đơn, xác minh thu tiền, điều chỉnh công nợ & chốt trả hàng'],

            // CSKH & Marketing
            ['module' => 'Chăm Sóc & Marketing', 'code' => 'care.manage', 'name' => 'Quản lý Thẻ chăm sóc, Tư vấn, Ticket SLA & Bảo hành'],
            ['module' => 'Chăm Sóc & Marketing', 'code' => 'marketing.manage', 'name' => 'Quản lý Chiến dịch Marketing & Phân bổ ROI'],

            // Báo cáo & KPI
            ['module' => 'Báo Cáo & KPI', 'code' => 'reports.view', 'name' => 'Xem Báo cáo kinh doanh'],
            ['module' => 'Báo Cáo & KPI', 'code' => 'targets.manage', 'name' => 'Thiết lập & quản lý Mục tiêu KPI'],

            // Bảo mật dữ liệu & Quản trị hệ thống (Chặt chẽ)
            ['module' => 'Bảo Mật Dữ Liệu (DLP)', 'code' => 'data.export', 'name' => 'Xuất dữ liệu hàng loạt (CSV / Excel)'],
            ['module' => 'Bảo Mật Dữ Liệu (DLP)', 'code' => 'data.import', 'name' => 'Nhập dữ liệu hàng loạt từ CSV'],
            ['module' => 'Quản Trị Hệ Thống', 'code' => 'admin.users', 'name' => 'Quản lý Nhân sự, Phòng ban & Khóa tài khoản'],
            ['module' => 'Quản Trị Hệ Thống', 'code' => 'admin.roles', 'name' => 'Quản lý Vai trò & Ma trận phân quyền'],
            ['module' => 'Quản Trị Hệ Thống', 'code' => 'admin.pipelines', 'name' => 'Cấu hình Quy trình bán hàng (Pipeline)'],
            ['module' => 'Quản Trị Hệ Thống', 'code' => 'admin.automation', 'name' => 'Cấu hình Tự động hóa, Duyệt đa cấp & Trường tùy chỉnh'],
            ['module' => 'Quản Trị Hệ Thống', 'code' => 'admin.integrations', 'name' => 'Quản lý Webhook, Dự án & Đối tác tích hợp'],
            ['module' => 'Quản Trị Hệ Thống', 'code' => 'admin.audit', 'name' => 'Xem Nhật ký hệ thống (Audit Log)'],
            ['module' => 'Quản Trị Hệ Thống', 'code' => 'admin.settings', 'name' => 'Thay đổi Cài đặt hệ thống & Mã chứng từ'],
        ];

        $permissionMap = [];
        foreach ($permissions as $item) {
            $perm = Permission::query()->updateOrCreate(
                ['code' => $item['code']],
                ['module' => $item['module'], 'name' => $item['name']]
            );
            $permissionMap[$perm->code] = $perm->id;
        }

        $roles = [
            [
                'code' => 'super_admin',
                'name' => 'Toàn Quyền (Super Admin)',
                'description' => 'Chủ sở hữu hệ thống với toàn bộ quyền hạn, quản lý nhân sự, phân quyền và cài đặt cốt lõi.',
                'data_scope' => Role::SCOPE_ALL,
                'is_super_admin' => true,
                'is_system' => true,
                'can_export_data' => true,
                'mask_contact_info' => false,
                'permissions' => array_keys($permissionMap),
            ],
            [
                'code' => 'sales_manager',
                'name' => 'Trưởng Phòng Kinh Doanh',
                'description' => 'Quản lý dữ liệu bán hàng trong phòng ban, duyệt báo giá, theo dõi báo cáo & KPI đội nhóm. Không vào được Quản trị hệ thống và không xuất hàng loạt CSV.',
                'data_scope' => Role::SCOPE_DEPARTMENT,
                'is_super_admin' => false,
                'is_system' => true,
                'can_export_data' => false,
                'mask_contact_info' => false,
                'permissions' => [
                    'dashboard.view',
                    'activities.manage',
                    'lead_pools.manage',
                    'leads.manage',
                    'customers.view',
                    'customers.manage',
                    'opportunities.manage',
                    'quotations.manage',
                    'quotations.approve',
                    'orders.view',
                    'orders.manage',
                    'sales_recognition.request',
                    'products.view',
                    'care.manage',
                    'marketing.manage',
                    'reports.view',
                    'targets.manage',
                ],
            ],
            [
                'code' => 'sales_rep',
                'name' => 'Nhân Viên Kinh Doanh',
                'description' => 'Chỉ thao tác khách hàng, tiềm năng, báo giá và đơn hàng của chính mình. Che một phần SĐT/Email trên danh sách, chặn xuất CSV và chặn khu vực Tài chính/Quản trị.',
                'data_scope' => Role::SCOPE_OWN,
                'is_super_admin' => false,
                'is_system' => true,
                'can_export_data' => false,
                'mask_contact_info' => true,
                'permissions' => [
                    'dashboard.view',
                    'activities.manage',
                    'lead_pools.manage',
                    'leads.manage',
                    'customers.view',
                    'customers.manage',
                    'opportunities.manage',
                    'quotations.manage',
                    'orders.view',
                    'orders.manage',
                    'sales_recognition.request',
                    'products.view',
                    'care.manage',
                ],
            ],
            [
                'code' => 'accountant',
                'name' => 'Kế Toán / Tài Chính',
                'description' => 'Duyệt ghi nhận doanh số, xuất hóa đơn, xác minh thanh toán, quản lý công nợ, chốt tài chính trả hàng và xem báo cáo.',
                'data_scope' => Role::SCOPE_ALL,
                'is_super_admin' => false,
                'is_system' => true,
                'can_export_data' => true,
                'mask_contact_info' => false,
                'permissions' => [
                    'dashboard.view',
                    'customers.view',
                    'orders.view',
                    'sales_recognition.approve',
                    'products.view',
                    'finance.view',
                    'finance.manage',
                    'reports.view',
                    'data.export',
                ],
            ],
            [
                'code' => 'warehouse',
                'name' => 'Kho & Giao Vận',
                'description' => 'Quản lý tồn kho, nhập kho, giao hàng nhiều đợt, yêu cầu mua hàng và nhận kiểm hàng trả lại.',
                'data_scope' => Role::SCOPE_ALL,
                'is_super_admin' => false,
                'is_system' => true,
                'can_export_data' => false,
                'mask_contact_info' => true,
                'permissions' => [
                    'dashboard.view',
                    'orders.view',
                    'products.view',
                    'inventory.manage',
                ],
            ],
            [
                'code' => 'cskh',
                'name' => 'Chăm Sóc Khách Hàng',
                'description' => 'Quản lý thẻ chăm sóc, phiếu tư vấn, ticket SLA, bảo hành theo Serial và tra cứu khách hàng/đơn hàng.',
                'data_scope' => Role::SCOPE_ALL,
                'is_super_admin' => false,
                'is_system' => true,
                'can_export_data' => false,
                'mask_contact_info' => false,
                'permissions' => [
                    'dashboard.view',
                    'activities.manage',
                    'customers.view',
                    'orders.view',
                    'products.view',
                    'care.manage',
                ],
            ],
        ];

        foreach ($roles as $roleData) {
            $permCodes = $roleData['permissions'];
            unset($roleData['permissions']);

            $role = Role::query()->updateOrCreate(
                ['code' => $roleData['code']],
                $roleData
            );

            $permIds = array_values(array_intersect_key($permissionMap, array_flip($permCodes)));
            $role->permissions()->sync($permIds);
            Role::flushPermissionCache($role->id);
        }

        $superAdminRole = Role::query()->where('code', 'super_admin')->first();
        if ($superAdminRole !== null) {
            User::query()
                ->whereNull('role_id')
                ->where('role', 'Admin')
                ->update(['role_id' => $superAdminRole->id]);
        }
    }
}
