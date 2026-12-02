<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityRelation;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadConversion;
use App\Models\Opportunity;
use App\Models\OpportunityStageHistory;
use App\Models\SalesPipeline;
use App\Models\User;
use Database\Seeders\CrmCoreSeeder;
use Database\Seeders\FoundationSeeder;
use Database\Seeders\SalesPipelineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpportunityAndActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_lead_conversion_can_also_create_opportunity_in_same_transaction(): void
    {
        $this->seed([FoundationSeeder::class, CrmCoreSeeder::class, SalesPipelineSeeder::class]);
        $admin = User::query()->firstOrFail();

        $lead = Lead::query()->create([
            'code' => 'TN-000099',
            'full_name' => 'Phạm Quốc Huy',
            'company_name' => 'Công Ty TNHH Quốc Huy',
            'entity_type' => 'organization',
            'phone' => '0903555666',
            'expected_budget' => 100000000,
            'status' => 'qualified',
        ]);

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post("/leads/{$lead->id}/convert", [
                'conversion_mode' => 'new_customer',
                'customer_name' => 'Công Ty TNHH Quốc Huy',
                'entity_kind' => 'organization',
                'create_contact' => '1',
                'create_opportunity' => '1',
                'opportunity_name' => 'Cơ hội cung cấp thiết bị Q4',
                'opportunity_value' => 100000000,
            ])
            ->assertRedirect();

        $conversion = LeadConversion::query()->where('lead_id', $lead->id)->firstOrFail();
        $this->assertNotNull($conversion->target_opportunity_id);

        $opportunity = Opportunity::query()->findOrFail($conversion->target_opportunity_id);
        $this->assertSame('100000000.00', (string) $opportunity->official_value);
        $this->assertSame('10000000.00', (string) $opportunity->weighted_value); // Stage 1 default 10%
    }

    public function test_opportunity_stage_transitions_validate_requirements_and_track_history(): void
    {
        $this->seed([FoundationSeeder::class, CrmCoreSeeder::class, SalesPipelineSeeder::class]);
        $admin = User::query()->firstOrFail();

        $customer = Customer::query()->create([
            'code' => 'KH-000050',
            'name' => 'Công Ty CP Đại Việt',
            'entity_kind' => 'organization',
            'status' => 'active',
            'credit_limit' => 0,
            'debt_days' => 0,
        ]);

        $pipeline = SalesPipeline::query()->firstOrFail();
        $stage1 = $pipeline->stages()->where('sort_order', 1)->firstOrFail();
        $stage4 = $pipeline->stages()->where('sort_order', 4)->firstOrFail(); // Gửi Báo Giá 60%
        $lostStage = $pipeline->stages()->where('forecast_category', 'lost')->firstOrFail();

        // Cấu hình trường bắt buộc trên giai đoạn 4 để kiểm thử validation
        $stage4->update(['required_fields' => ['need_summary']]);

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post('/opportunities', [
                'name' => 'Gói bảo trì 2026',
                'customer_id' => $customer->id,
                'pipeline_id' => $pipeline->id,
                'stage_id' => $stage1->id,
                'official_value' => 100000000,
            ])
            ->assertRedirect();

        $opp = Opportunity::query()->firstOrFail();

        // Thiếu need_summary -> bị chặn khi chuyển sang stage 4
        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->postJson("/opportunities/{$opp->id}/move-stage", [
                'stage_id' => $stage4->id,
            ])
            ->assertUnprocessable();

        // Bổ sung need_summary -> chuyển sang stage 4 thành công (xác suất 60% -> kỳ vọng 60.000.000)
        $opp->update(['need_summary' => 'Khách cần bảo trì 50 thiết bị định kỳ']);

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->postJson("/opportunities/{$opp->id}/move-stage", [
                'stage_id' => $stage4->id,
            ])
            ->assertOk()
            ->assertJsonPath('stage_id', $stage4->id);

        $opp->refresh();
        $this->assertSame('60000000.00', (string) $opp->weighted_value);

        // Đánh dấu thua không có lý do -> bị chặn
        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post("/opportunities/{$opp->id}/move-stage", [
                'stage_id' => $lostStage->id,
            ])
            ->assertSessionHasErrors('reason');

        // Đánh dấu thua có lý do -> thành công
        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post("/opportunities/{$opp->id}/move-stage", [
                'stage_id' => $lostStage->id,
                'reason' => 'Khách chọn nhà cung cấp giá rẻ hơn',
            ])
            ->assertRedirect();

        $opp->refresh();
        $this->assertSame('lost', $opp->status);
        $this->assertNotNull($opp->closed_at);

        // Mở lại cơ hội có lý do
        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post("/opportunities/{$opp->id}/reopen", [
                'reason' => 'Khách liên hệ lại để đàm phán gói rút gọn',
            ])
            ->assertRedirect();

        $opp->refresh();
        $this->assertSame('open', $opp->status);
        $this->assertNull($opp->closed_at);
        $this->assertGreaterThanOrEqual(4, OpportunityStageHistory::query()->where('opportunity_id', $opp->id)->count());
    }

    public function test_activity_links_multiple_entities_without_duplication_and_reschedule_preserves_due_date(): void
    {
        $this->seed([FoundationSeeder::class, CrmCoreSeeder::class, SalesPipelineSeeder::class]);
        $admin = User::query()->firstOrFail();

        $customer = Customer::query()->create([
            'code' => 'KH-000051',
            'name' => 'Công Ty CP Hòa Bình',
            'entity_kind' => 'organization',
            'status' => 'active',
            'credit_limit' => 0,
            'debt_days' => 0,
        ]);

        $pipeline = SalesPipeline::query()->firstOrFail();
        $stage = $pipeline->stages()->firstOrFail();
        $opp = Opportunity::query()->create([
            'code' => 'CH-2026-000051',
            'name' => 'Cơ hội Hòa Bình',
            'customer_id' => $customer->id,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage->id,
            'official_value' => 50000000,
            'win_probability' => 10,
            'weighted_value' => 5000000,
            'status' => 'open',
        ]);

        $originalDueDate = '2026-12-10 17:00:00';

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post('/activities', [
                'type' => 'call',
                'title' => 'Gọi chốt lịch demo kỹ thuật',
                'customer_id' => $customer->id,
                'opportunity_id' => $opp->id,
                'planned_date' => '2026-12-02',
                'due_date' => $originalDueDate,
            ])
            ->assertRedirect();

        $this->assertSame(1, Activity::query()->count());
        $this->assertSame(2, ActivityRelation::query()->count());

        $activity = Activity::query()->firstOrFail();

        // Dời planned_date sang ngày 05/12 nhưng due_date gốc không bị thay đổi
        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post("/activities/{$activity->id}/reschedule", [
                'planned_date' => '2026-12-05',
            ])
            ->assertRedirect();

        $activity->refresh();
        $this->assertSame('2026-12-05', $activity->planned_date->toDateString());
        $this->assertSame($originalDueDate, $activity->due_date->format('Y-m-d H:i:s'));

        // Kiểm tra render các màn hình Phase 3
        $this->actingAs($admin)->withSession(['two_factor_passed' => true])->get('/opportunities')->assertOk();
        $this->actingAs($admin)->withSession(['two_factor_passed' => true])->get('/opportunities/kanban')->assertOk();
        $this->actingAs($admin)->withSession(['two_factor_passed' => true])->get('/settings/pipelines')->assertOk();
        $this->actingAs($admin)->withSession(['two_factor_passed' => true])->get('/tasks')->assertOk();
        $this->actingAs($admin)->withSession(['two_factor_passed' => true])->get('/calendar')->assertOk();
    }
}
