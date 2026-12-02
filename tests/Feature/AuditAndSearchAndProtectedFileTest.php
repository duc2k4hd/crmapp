<?php

namespace Tests\Feature;

use App\Domains\System\Services\AuditLoggerService;
use App\Models\User;
use Database\Seeders\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditAndSearchAndProtectedFileTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_logger_redacts_sensitive_fields(): void
    {
        $admin = User::factory()->create();
        $logger = app(AuditLoggerService::class);

        $log = $logger->log(
            action: 'settings.test',
            entity: $admin,
            newValues: [
                'company_name' => 'CRM App',
                'password' => 'PlainSecret123',
                'nested' => [
                    'smtp_password' => 'SmtpPass',
                    'api_key' => 'Key-XYZ',
                ],
            ],
            actor: $admin,
        );

        $this->assertSame('CRM App', $log->new_values['company_name']);
        $this->assertSame('[REDACTED]', $log->new_values['password']);
        $this->assertSame('[REDACTED]', $log->new_values['nested']['smtp_password']);
        $this->assertSame('[REDACTED]', $log->new_values['nested']['api_key']);
    }

    public function test_global_search_supports_vietnamese_ascii_and_renders_pages(): void
    {
        $this->seed(FoundationSeeder::class);
        $admin = User::query()->firstOrFail();

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->getJson('/api/v1/search?q=cai dat')
            ->assertOk()
            ->assertJsonPath('groups.Phân Hệ & Chức Năng.0.title', 'Cài Đặt Hệ Thống');

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->get('/audit-logs')
            ->assertOk()
            ->assertSee('Nhật Ký Hệ Thống (Audit Log)');

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->get('/notifications')
            ->assertOk()
            ->assertSee('Trung Tâm Thông Báo');

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->get('/security')
            ->assertOk()
            ->assertSee('Bảo Mật Tài Khoản');
    }

    public function test_protected_file_controller_prevents_path_traversal_and_serves_authenticated_files(): void
    {
        Storage::fake('protected');
        Storage::disk('protected')->put('customers/ho-so.txt', 'Tai lieu noi bo');

        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->get('/files/protected/../../.env')
            ->assertNotFound();

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->get('/files/protected/customers/ho-so.txt')
            ->assertOk();
    }
}
