<?php

namespace Tests\Feature;

use App\Domains\Automation\Services\ApprovalEngineService;
use App\Domains\Automation\Services\CustomFieldService;
use App\Domains\Automation\Services\WorkflowEngineService;
use App\Models\ApprovalWorkflow;
use App\Models\CareCard;
use App\Models\Customer;
use App\Models\User;
use App\Models\WorkflowExecutionLog;
use Database\Seeders\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AutomationAndCustomFieldTest extends TestCase
{
    use RefreshDatabase;

    public function test_workflow_engine_loop_safety_multistep_approval_and_custom_fields(): void
    {
        $this->seed(FoundationSeeder::class);

        $admin = User::query()->where('email', 'admin@crmapp.id.vn')->firstOrFail();
        $director = User::query()->create([
            'name' => 'Giám Đốc Kinh Doanh',
            'email' => 'director@crmapp.id.vn',
            'password' => bcrypt('Password@123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $customer = Customer::query()->create([
            'code' => 'KH-AUTO-001',
            'entity_kind' => 'organization',
            'name' => 'Công Ty TNHH Tự Động Hóa',
            'status' => 'active',
            'owner_id' => $admin->id,
            'created_by' => $admin->id,
        ]);

        // 1. Tạo Workflow Rule & chạy kích hoạt 2 lần cùng eventNonce -> chống lặp chỉ chạy 1 lần
        $this->actingAs($admin)->post(route('automation.workflows.store'), [
            'name' => 'Tự động tạo thẻ chăm sóc khách VIP',
            'module' => 'order',
            'trigger_event' => 'status_changed',
            'condition_field' => 'grand_total',
            'condition_operator' => 'gte',
            'condition_value' => '5000000',
            'action_type' => 'create_care_card',
            'action_title' => 'Chăm sóc VIP sau đơn lớn',
        ])->assertRedirect();

        $wfEngine = app(WorkflowEngineService::class);
        $wfEngine->dispatch('order', 'status_changed', $customer, ['customer_id' => $customer->id, 'grand_total' => '9900000'], $admin, 'evt-001');
        $wfEngine->dispatch('order', 'status_changed', $customer, ['customer_id' => $customer->id, 'grand_total' => '9900000'], $admin, 'evt-001');

        $this->assertSame(1, WorkflowExecutionLog::query()->count());
        $this->assertSame(1, CareCard::query()->count());

        // 2. Quy trình phê duyệt đa cấp (2 cấp)
        $this->actingAs($admin)->post(route('automation.approvals.store'), [
            'name' => 'Duyệt Báo giá 2 cấp',
            'module' => 'quotation',
            'condition_min_amount' => 50000000,
            'step1_approver_id' => $admin->id,
            'step2_approver_id' => $director->id,
        ])->assertRedirect();

        $apWorkflow = ApprovalWorkflow::query()->firstOrFail();
        $apEngine = app(ApprovalEngineService::class);

        $req = $apEngine->startRequest($apWorkflow, $customer, $admin);
        $this->assertSame('pending', $req->status);
        $this->assertSame(1, $req->current_step);

        $req = $apEngine->approveStep($req, $admin, 'Đồng ý cấp 1');
        $this->assertSame('pending', $req->status);
        $this->assertSame(2, $req->current_step);

        $req = $apEngine->approveStep($req, $director, 'Phê duyệt cuối cấp 2');
        $this->assertSame('approved', $req->status);
        $this->assertNotNull($req->completed_at);

        // 3. Trường tùy chỉnh (Custom Fields): chặn trường tài chính lõi, lưu & đọc giá trị hợp lệ
        $this->actingAs($admin)->post(route('automation.custom-fields.store'), [
            'module' => 'customer',
            'field_key' => 'industry_tier',
            'label' => 'Phân hạng ngành nghề',
            'field_type' => 'text',
        ])->assertRedirect();

        $cfService = app(CustomFieldService::class);
        $cfService->saveValues('customer', $customer, ['industry_tier' => 'Tier-1 Enterprise']);
        $this->assertSame(['industry_tier' => 'Tier-1 Enterprise'], $cfService->getValues($customer));

        $this->actingAs($admin)->get(route('automation.index'))
            ->assertOk()
            ->assertSee('Tự động tạo thẻ chăm sóc khách VIP')
            ->assertSee('Duyệt Báo giá 2 cấp')
            ->assertSee('Phân hạng ngành nghề');

        $this->expectException(ValidationException::class);
        $cfService->defineField([
            'module' => 'order',
            'field_key' => 'grand_total',
            'label' => 'Cố tình ghi đè trường tài chính',
            'field_type' => 'number',
        ]);
    }
}
