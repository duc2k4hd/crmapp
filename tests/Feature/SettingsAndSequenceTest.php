<?php

namespace Tests\Feature;

use App\Domains\System\Services\NumberSequenceGenerator;
use App\Models\NumberSequence;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsAndSequenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_number_sequence_generator_creates_sequential_codes_without_duplicates(): void
    {
        $this->seed(FoundationSeeder::class);

        $generator = app(NumberSequenceGenerator::class);

        $this->assertSame('KH-000001', $generator->next('customer'));
        $this->assertSame('KH-000002', $generator->next('customer'));

        $year = now(config('crm.business_timezone'))->format('Y');
        $this->assertSame("BG-{$year}-000001", $generator->next('quotation'));
        $this->assertSame("BG-{$year}-000002", $generator->next('quotation'));
    }

    public function test_admin_can_update_settings_and_sequence_prefix(): void
    {
        $this->seed(FoundationSeeder::class);
        $admin = User::query()->firstOrFail();

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->get('/settings/company')
            ->assertOk()
            ->assertSee('Thông Tin Doanh Nghiệp');

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->put('/settings/company', [
                'name' => 'Công Ty TNHH CRM App',
                'short_name' => 'CRMAPP',
                'tax_code' => '0109999999',
                'email' => 'info@crmapp.id.vn',
            ])
            ->assertRedirect();

        $nameSetting = Setting::query()->where('group', 'company')->where('key', 'name')->firstOrFail();
        $this->assertSame('Công Ty TNHH CRM App', $nameSetting->value);
        $this->assertSame(2, $nameSetting->version);

        $customerSeq = NumberSequence::query()->where('scope_key', 'customer')->firstOrFail();
        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->put("/settings/sequences/{$customerSeq->id}", [
                'prefix' => 'CUS',
                'padding' => 5,
                'include_year' => false,
            ])
            ->assertRedirect();

        $this->assertSame('CUS-00001', app(NumberSequenceGenerator::class)->next('customer'));
    }
}
