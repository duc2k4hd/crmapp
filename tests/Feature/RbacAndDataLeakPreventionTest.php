<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Department;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RbacAndDataLeakPreventionTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_manages_team_and_enforces_strict_data_isolation_and_dlp(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('role', 'Admin')->firstOrFail();
        $salesRepRole = Role::query()->where('code', 'sales_rep')->firstOrFail();
        $salesManagerRole = Role::query()->where('code', 'sales_manager')->firstOrFail();
        $accountantRole = Role::query()->where('code', 'accountant')->firstOrFail();

        // 1. Toàn quyền tạo 2 phòng ban tách biệt
        $this->actingAs($superAdmin)->post(route('admin.departments.store'), [
            'code' => 'PKD-BAC',
            'name' => 'Phòng Kinh Doanh Miền Bắc',
        ])->assertRedirect();

        $this->actingAs($superAdmin)->post(route('admin.departments.store'), [
            'code' => 'PKD-NAM',
            'name' => 'Phòng Kinh Doanh Miền Nam',
        ])->assertRedirect();

        $deptBac = Department::query()->where('code', 'PKD-BAC')->firstOrFail();
        $deptNam = Department::query()->where('code', 'PKD-NAM')->firstOrFail();

        // 2. Toàn quyền cấp tài khoản nhân sự (mặc định buộc đổi mật khẩu lần đầu)
        $this->actingAs($superAdmin)->post(route('admin.users.store'), [
            'name' => 'Nhân Viên Sales A',
            'email' => 'sales.a@crmapp.id.vn',
            'department_id' => $deptBac->id,
            'role_id' => $salesRepRole->id,
            'password' => 'TempPass123',
            'must_change_password' => '1',
        ])->assertRedirect();

        $salesA = User::query()->where('email', 'sales.a@crmapp.id.vn')->firstOrFail();
        $this->assertTrue($salesA->must_change_password);

        // Sales A bị buộc chuyển sang trang đổi mật khẩu trước khi vào hệ thống
        $this->actingAs($salesA)->get(route('customers.index'))
            ->assertRedirect(route('security.index'));

        // Sales A đổi mật khẩu -> hết cờ bắt buộc
        $this->actingAs($salesA)->put(route('security.password.update'), [
            'current_password' => 'TempPass123',
            'password' => 'StrongPass999',
            'password_confirmation' => 'StrongPass999',
        ])->assertRedirect();
        $salesA->refresh();
        $this->assertFalse($salesA->must_change_password);

        // Tạo thêm Sales B (cùng phòng Bắc), Sales C (phòng Nam), Manager Bắc, Kế toán
        $salesB = User::query()->create([
            'code' => 'NV-000102',
            'name' => 'Nhân Viên Sales B',
            'email' => 'sales.b@crmapp.id.vn',
            'department_id' => $deptBac->id,
            'role_id' => $salesRepRole->id,
            'role' => $salesRepRole->name,
            'is_active' => true,
            'password' => Hash::make('SalesB12345'),
        ]);

        $salesC = User::query()->create([
            'code' => 'NV-000103',
            'name' => 'Nhân Viên Sales C',
            'email' => 'sales.c@crmapp.id.vn',
            'department_id' => $deptNam->id,
            'role_id' => $salesRepRole->id,
            'role' => $salesRepRole->name,
            'is_active' => true,
            'password' => Hash::make('SalesC12345'),
        ]);

        $managerBac = User::query()->create([
            'code' => 'NV-000104',
            'name' => 'Trưởng Phòng Bắc',
            'email' => 'manager.bac@crmapp.id.vn',
            'department_id' => $deptBac->id,
            'role_id' => $salesManagerRole->id,
            'role' => $salesManagerRole->name,
            'is_active' => true,
            'password' => Hash::make('Manager12345'),
        ]);

        $accountant = User::query()->create([
            'code' => 'NV-000105',
            'name' => 'Kế Toán Trưởng',
            'email' => 'accountant@crmapp.id.vn',
            'department_id' => $deptBac->id,
            'role_id' => $accountantRole->id,
            'role' => $accountantRole->name,
            'is_active' => true,
            'password' => Hash::make('Accountant123'),
        ]);

        // 3. Tạo khách hàng & đơn hàng riêng cho Sales A và Sales C
        $customerA = Customer::query()->create([
            'code' => 'KH-VIP-A',
            'entity_kind' => 'organization',
            'name' => 'Công Ty VIP Của Sales A',
            'phone' => '0901234567',
            'normalized_phone' => '0901234567',
            'owner_id' => $salesA->id,
            'department_id' => $deptBac->id,
            'status' => 'active',
            'search_text_ascii' => 'kh-vip-a cong ty vip cua sales a 0901234567',
        ]);

        $customerC = Customer::query()->create([
            'code' => 'KH-VIP-C',
            'entity_kind' => 'organization',
            'name' => 'Công Ty VIP Miền Nam',
            'phone' => '0987654321',
            'normalized_phone' => '0987654321',
            'owner_id' => $salesC->id,
            'department_id' => $deptNam->id,
            'status' => 'active',
            'search_text_ascii' => 'kh-vip-c cong ty vip mien nam 0987654321',
        ]);

        $orderA = Order::query()->create([
            'code' => 'DH-SECRET-A',
            'title' => 'Đơn hàng mật của Sales A',
            'customer_id' => $customerA->id,
            'customer_name_snapshot' => $customerA->name,
            'order_date' => now()->toDateString(),
            'currency_code' => 'VND',
            'exchange_rate' => 1,
            'grand_total' => 50000000,
            'owner_id' => $salesA->id,
            'department_id' => $deptBac->id,
            'created_by' => $salesA->id,
            'order_status' => 'draft',
            'approval_status' => 'not_required',
            'sales_status' => 'draft',
            'delivery_status' => 'not_delivered',
            'invoice_status' => 'not_invoiced',
            'payment_status' => 'unpaid',
            'return_status' => 'none',
            'calculation_version' => 'v1',
        ]);

        // 4. Kiểm tra chống xem chéo (IDOR) & che SĐT chống chụp màn hình
        $this->actingAs($salesA)->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Công Ty VIP Của Sales A')
            ->assertSee('090***567') // SĐT bị che trên danh sách đối với sales_rep
            ->assertDontSee('0901234567')
            ->assertDontSee('Công Ty VIP Miền Nam');

        // Sales B không thấy KH của Sales A trên danh sách & Global Search, cố gõ URL ăn 403 + AuditLog
        $this->actingAs($salesB)->get(route('customers.index'))
            ->assertOk()
            ->assertDontSee('Công Ty VIP Của Sales A');

        $this->actingAs($salesB)->getJson(route('api.v1.search', ['q' => 'KH-VIP-A']))
            ->assertOk()
            ->assertDontSee('Công Ty VIP Của Sales A');

        $this->actingAs($salesB)->get(route('customers.show', $customerA))
            ->assertForbidden();

        $this->actingAs($salesB)->get(route('orders.show', $orderA))
            ->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $salesB->id,
            'action' => 'security.idor_blocked',
        ]);

        // 5. Phạm vi Phòng ban: Trưởng phòng Bắc xem được Sales A, bị chặn Sales C (Phòng Nam) và bị chặn trang Quản trị
        $this->actingAs($managerBac)->get(route('customers.show', $customerA))->assertOk();
        $this->actingAs($managerBac)->get(route('customers.show', $customerC))->assertForbidden();
        $this->actingAs($managerBac)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($managerBac)->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($managerBac)->get(route('settings.index'))->assertForbidden();
        $this->actingAs($managerBac)->get(route('audit-logs.index'))->assertForbidden();

        // 6. Chống tung dữ liệu ra ngoài (DLP): Sales & Manager bị chặn xuất CSV 100%, Kế toán / Admin xuất được và có AuditLog
        $this->actingAs($salesA)->get(route('integrations.export.customers'))->assertForbidden();
        $this->actingAs($salesA)->get(route('integrations.export.orders'))->assertForbidden();
        $this->actingAs($managerBac)->get(route('integrations.export.customers'))->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $salesA->id,
            'action' => 'security.access_denied',
        ]);

        $this->actingAs($accountant)->get(route('integrations.export.customers'))->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $accountant->id,
            'action' => 'dlp.csv_exported',
        ]);

        // 7. Chặn nhân viên kinh doanh tự duyệt doanh số hoặc vào khu vực quản trị
        $this->actingAs($salesA)->post(route('orders.sales-recognition.approve', $orderA))->assertForbidden();
        $this->actingAs($salesA)->get(route('automation.index'))->assertForbidden();

        // 8. Toàn quyền khóa tài khoản nhân viên tức thì & không thể khóa chính Toàn quyền gốc
        $this->actingAs($superAdmin)->post(route('admin.users.toggle-active', $superAdmin))
            ->assertSessionHasErrors('user');

        $this->actingAs($superAdmin)->post(route('admin.users.toggle-active', $salesB), [
            'locked_reason' => 'Nghỉ việc',
        ])->assertRedirect();

        $salesB->refresh();
        $this->assertFalse($salesB->is_active);
        $this->assertSame('Nghỉ việc', $salesB->locked_reason);

        // Sales B bị đá văng về trang đăng nhập ngay lập tức
        $this->actingAs($salesB)->get(route('dashboard'))->assertRedirect(route('login'));

        $this->assertGreaterThan(0, AuditLog::query()->where('action', 'admin.user.locked')->count());
    }
}
