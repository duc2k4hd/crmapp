<?php

namespace Tests\Feature;

use App\Domains\CrmCore\Actions\ClaimLeadPoolAction;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadConversion;
use App\Models\LeadPool;
use App\Models\User;
use Database\Seeders\CrmCoreSeeder;
use Database\Seeders\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LeadPoolAndConversionTest extends TestCase
{
    use RefreshDatabase;

    public function test_lead_pool_ingest_is_idempotent_and_claim_converts_to_lead_once(): void
    {
        $this->seed([FoundationSeeder::class, CrmCoreSeeder::class]);
        $admin = User::query()->firstOrFail();

        $payload = [
            'full_name' => 'Nguyễn Văn An',
            'company_name' => 'Công Ty TNHH An Phát',
            'phone' => '+84 901 234 567',
            'email' => 'an@anphat.vn',
            'need_description' => 'Cần tư vấn phần mềm CRM cho 30 nhân sự kinh doanh',
            'idempotency_key' => 'webform-2026-0001',
        ];

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->postJson('/api/v1/lead-pools/ingest', $payload)
            ->assertCreated()
            ->assertJsonPath('idempotent', false);

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->postJson('/api/v1/lead-pools/ingest', $payload)
            ->assertOk()
            ->assertJsonPath('idempotent', true);

        $this->assertSame(1, LeadPool::query()->count());

        $pool = LeadPool::query()->firstOrFail();
        $pool->update(['notes' => 'Khách yêu cầu gọi lại trước 15h']);

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post("/lead-pools/{$pool->id}/claim")
            ->assertRedirect();

        $pool->refresh();
        $this->assertSame('converted', $pool->status);

        $lead = Lead::query()->firstOrFail();
        $this->assertSame($pool->id, $lead->source_lead_pool_id);
        $this->assertGreaterThan(0, $lead->score);
        $this->assertTrue($lead->noteEntries()->where('content', 'like', '%gọi lại trước 15h%')->exists());

        // Chống nhận xử lý lần 2
        $this->expectException(ValidationException::class);
        app(ClaimLeadPoolAction::class)->claimToLead($pool, $admin);
    }

    public function test_lead_conversion_creates_customer_contact_and_prevents_duplicate_conversion(): void
    {
        $this->seed([FoundationSeeder::class, CrmCoreSeeder::class]);
        $admin = User::query()->firstOrFail();

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post('/leads', [
                'full_name' => 'Trần Minh Đức',
                'entity_type' => 'organization',
                'company_name' => 'Công Ty CP Minh Long',
                'job_title' => 'Giám Đốc',
                'phone' => '0988777666',
                'email' => 'duc@minhlong.vn',
                'address' => '120 Nguyễn Trãi, Hà Nội',
                'need' => 'Triển khai quản lý báo giá và đơn hàng tập trung',
                'expected_budget' => 120000000,
                'status' => 'qualified',
            ])
            ->assertRedirect();

        $lead = Lead::query()->firstOrFail();
        $this->assertSame('hot', $lead->rating);
        $this->assertGreaterThanOrEqual(70, $lead->score);

        // Lưu ghi chú trước khi chuyển đổi
        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post("/leads/{$lead->id}/notes", ['content' => 'Đã demo sản phẩm đạt yêu cầu'])
            ->assertRedirect();

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post("/leads/{$lead->id}/convert", [
                'conversion_mode' => 'new_customer',
                'customer_name' => 'Công Ty CP Minh Long',
                'entity_kind' => 'organization',
                'tax_code' => '0108889999',
                'create_contact' => '1',
                'contact_full_name' => 'Trần Minh Đức',
            ])
            ->assertRedirect();

        $lead->refresh();
        $this->assertSame('converted', $lead->status);
        $this->assertNotNull($lead->converted_at);

        $customer = Customer::query()->firstOrFail();
        $this->assertSame($lead->id, $customer->source_lead_id);
        $this->assertSame('0108889999', $customer->tax_code);
        $this->assertTrue($customer->addresses()->where('address_line', '120 Nguyễn Trãi, Hà Nội')->exists());
        $this->assertTrue($customer->noteEntries()->where('content', 'like', '%Đã demo sản phẩm%')->exists());

        $contact = Contact::query()->firstOrFail();
        $this->assertSame('Trần Minh Đức', $contact->full_name);
        $this->assertTrue($customer->contacts()->where('contacts.id', $contact->id)->exists());
        $this->assertSame(1, LeadConversion::query()->count());

        // Chống chuyển đổi lặp lại
        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post("/leads/{$lead->id}/convert", [
                'conversion_mode' => 'new_customer',
                'customer_name' => 'Trùng Lặp',
            ])
            ->assertSessionHasErrors('lead');

        $this->assertSame(1, Customer::query()->count());
    }
}
