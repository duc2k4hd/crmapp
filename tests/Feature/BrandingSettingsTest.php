<?php

namespace Tests\Feature;

use App\Domains\System\Services\AppSettingsService;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BrandingSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_branding_settings_and_upload_favicon(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'Admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('settings.index', ['group' => 'branding']))
            ->assertOk()
            ->assertSee('Biểu Tượng Trình Duyệt (Favicon)');

        $fakePng = UploadedFile::fake()->create('custom-icon.png', 12, 'image/png');

        $response = $this->actingAs($admin)->put(route('settings.update', ['group' => 'branding']), [
            'app_name' => 'CRM Pro Team',
            'site_title' => 'CRM Pro Team | Quản Trị Bán Hàng',
            'login_subtitle' => 'Cổng làm việc nội bộ đội nhóm',
            'primary_color' => '#1D4ED8',
            'print_footer_note' => 'Cảm ơn Quý khách!',
            'system_announcement' => 'Chốt doanh số tháng vào 17h00 hôm nay.',
            'favicon_file' => $fakePng,
        ]);

        $response->assertRedirect();

        $branding = app(AppSettingsService::class)->getGroup('branding');
        $this->assertSame('CRM Pro Team', $branding['app_name']);
        $this->assertStringStartsWith('assets/branding/favicon-', (string) $branding['favicon_path']);

        $uploadedAbsolute = public_path((string) $branding['favicon_path']);
        $this->assertFileExists($uploadedAbsolute);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('CRM Pro Team')
            ->assertSee('Chốt doanh số tháng vào 17h00 hôm nay.')
            ->assertSee($branding['favicon_path']);

        // Dọn tệp giả lập sau khi test hoàn tất
        @unlink($uploadedAbsolute);
    }
}
