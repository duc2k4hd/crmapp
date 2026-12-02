<?php

namespace Tests\Feature;

use App\Domains\Integration\Services\SafeCsvExportService;
use App\Domains\Integration\Services\WebhookDispatcherService;
use App\Models\Customer;
use App\Models\ImportBatch;
use App\Models\Partner;
use App\Models\SalesProject;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use Database\Seeders\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntegrationExportAndProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_formula_injection_protection_import_dedup_webhook_hmac_and_health(): void
    {
        $this->seed(FoundationSeeder::class);
        $admin = User::query()->where('email', 'admin@crmapp.id.vn')->firstOrFail();

        // 1. Chống CSV Formula Injection
        $exporter = app(SafeCsvExportService::class);
        $this->assertSame("'=CMD|' /C calc'!A0", $exporter->sanitizeCell("=CMD|' /C calc'!A0"));
        $this->assertSame("'+1+1", $exporter->sanitizeCell('+1+1'));
        $this->assertSame("'@SUM(A1:A2)", $exporter->sanitizeCell('@SUM(A1:A2)'));

        // Tạo KH có tên chứa công thức độc hại -> Export CSV phải vô hiệu hóa
        Customer::query()->create([
            'code' => 'KH-INJ-001',
            'entity_kind' => 'organization',
            'name' => '=HYPERLINK("http://evil.example")',
            'status' => 'active',
            'owner_id' => $admin->id,
            'created_by' => $admin->id,
        ]);

        $exportResp = $this->actingAs($admin)->get(route('integrations.export.customers'));
        $exportResp->assertOk();
        $this->assertStringContainsString("'=HYPERLINK", $exportResp->getContent());

        // 2. Import CSV khách hàng lọc trùng
        $csv = "name,phone,email,tax_code\n"
            ."Công Ty Mới 1,0901112222,moi1@test.vn,0310000001\n"
            ."Công Ty Trùng SĐT,0901112222,khac@test.vn,0310000002\n";

        $this->actingAs($admin)->post(route('integrations.import.customers'), [
            'csv_text' => $csv,
        ])->assertRedirect();

        $batch = ImportBatch::query()->firstOrFail();
        $this->assertSame(2, $batch->total_rows);
        $this->assertSame(1, $batch->imported_rows);
        $this->assertSame(1, $batch->skipped_rows);

        // 3. Webhook ký HMAC-SHA256 & idempotency
        $this->actingAs($admin)->post(route('integrations.webhooks.store'), [
            'name' => 'ERP Sync',
            'target_url' => 'https://erp.example.com/hook',
            'event' => 'order.confirmed',
        ])->assertRedirect();

        $endpoint = WebhookEndpoint::query()->firstOrFail();
        $dispatcher = app(WebhookDispatcherService::class);
        $payload = ['order_code' => 'DH-2026-0001', 'grand_total' => '9900000.00'];

        $deliveries1 = $dispatcher->enqueue('order.confirmed', $payload, 'nonce-1');
        $deliveries2 = $dispatcher->enqueue('order.confirmed', $payload, 'nonce-1');
        $this->assertSame(1, WebhookDelivery::query()->count());
        $this->assertSame($deliveries1[0]->id, $deliveries2[0]->id);

        $rawJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->assertTrue($dispatcher->verifySignature($rawJson, (string) $endpoint->secret_encrypted, $deliveries1[0]->signature_hmac));
        $this->assertFalse($dispatcher->verifySignature($rawJson, 'wrong-secret', $deliveries1[0]->signature_hmac));

        // 4. Extended CRM (Dự án bán hàng & Đối tác/NCC)
        $cust = Customer::query()->firstOrFail();
        $this->actingAs($admin)->post(route('integrations.projects.store'), [
            'name' => 'Dự án nhà máy thông minh',
            'customer_id' => $cust->id,
            'estimated_budget' => 500000000,
        ])->assertRedirect();
        $this->assertSame(1, SalesProject::query()->count());

        $this->actingAs($admin)->post(route('integrations.partners.store'), [
            'partner_type' => 'supplier',
            'name' => 'Nhà Cung Cấp Linh Kiện A',
            'phone' => '02838112233',
        ])->assertRedirect();
        $this->assertSame(1, Partner::query()->count());

        $this->actingAs($admin)->get(route('integrations.index'))->assertOk()->assertSee('ERP Sync');

        // 5. Production Health Check endpoint
        $this->get(route('health'))
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('database', 'connected');
    }
}
