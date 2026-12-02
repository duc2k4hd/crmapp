<?php

namespace Tests\Feature;

use App\Domains\CrmCore\Actions\MergeCustomersAction;
use App\Models\AuditLog;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerMerge;
use App\Models\Note;
use App\Models\User;
use Database\Seeders\CrmCoreSeeder;
use Database\Seeders\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAndContactAndMergeTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_creation_detects_duplicates_and_supports_360_view(): void
    {
        $this->seed([FoundationSeeder::class, CrmCoreSeeder::class]);
        $admin = User::query()->firstOrFail();

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post('/customers', [
                'name' => 'Công Ty TNHH Thành Đạt',
                'entity_kind' => 'organization',
                'tax_code' => '0312345678',
                'phone' => '0909111222',
                'email' => 'contact@thanhdat.vn',
                'status' => 'active',
                'credit_limit' => 50000000,
                'debt_days' => 30,
                'address_line' => '15 Lê Lợi, Q1',
                'province' => 'TP.HCM',
            ])
            ->assertRedirect();

        $customer = Customer::query()->firstOrFail();

        // Thử tạo khách hàng mới trùng MST -> cảnh báo trùng
        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post('/customers', [
                'name' => 'Thành Đạt Chi Nhánh',
                'entity_kind' => 'organization',
                'tax_code' => '0312345678',
                'status' => 'new',
                'credit_limit' => 0,
                'debt_days' => 0,
            ])
            ->assertSessionHasErrors('duplicate');

        // Thêm địa chỉ giao hàng & xem Customer 360
        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post("/customers/{$customer->id}/addresses", [
                'address_type' => 'shipping',
                'address_line' => 'Kho số 2, Bình Dương',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->get("/customers/{$customer->id}")
            ->assertOk()
            ->assertSee('Công Ty TNHH Thành Đạt')
            ->assertSee('0312345678');

        // Global search tiếng Việt không dấu tìm thấy khách hàng
        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->getJson('/api/v1/search?q=thanh dat')
            ->assertOk()
            ->assertJsonPath('groups.Khách Hàng.0.title', 'Công Ty TNHH Thành Đạt');
    }

    public function test_optimistic_locking_prevents_stale_customer_update(): void
    {
        $this->seed([FoundationSeeder::class, CrmCoreSeeder::class]);
        $admin = User::query()->firstOrFail();

        $customer = Customer::query()->create([
            'code' => 'KH-000010',
            'name' => 'Công Ty Đại Nam',
            'entity_kind' => 'organization',
            'status' => 'active',
            'credit_limit' => 0,
            'debt_days' => 0,
            'version' => 2,
        ]);

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->put("/customers/{$customer->id}", [
                'name' => 'Công Ty Đại Nam Mới',
                'entity_kind' => 'organization',
                'status' => 'active',
                'credit_limit' => 0,
                'debt_days' => 0,
                'version' => 1,
            ])
            ->assertSessionHasErrors('version');
    }

    public function test_merge_customers_preserves_addresses_contacts_notes_and_history(): void
    {
        $this->seed([FoundationSeeder::class, CrmCoreSeeder::class]);
        $admin = User::query()->firstOrFail();

        $master = Customer::query()->create([
            'code' => 'KH-000001',
            'name' => 'Công Ty TNHH An Phát',
            'entity_kind' => 'organization',
            'tax_code' => '0101112223',
            'status' => 'active',
            'credit_limit' => 0,
            'debt_days' => 0,
        ]);

        $secondary = Customer::query()->create([
            'code' => 'KH-000002',
            'name' => 'An Phát Corp',
            'entity_kind' => 'organization',
            'phone' => '0912345678',
            'status' => 'new',
            'credit_limit' => 0,
            'debt_days' => 0,
        ]);

        CustomerAddress::query()->create([
            'customer_id' => $secondary->id,
            'address_type' => 'shipping',
            'address_line' => 'Kho phụ Long Biên',
        ]);

        $contact = Contact::query()->create([
            'code' => 'LH-000001',
            'full_name' => 'Lê Thị Hoa',
            'status' => 'active',
        ]);
        $secondary->contacts()->attach($contact->id, ['employment_status' => 'active']);

        Note::query()->create([
            'notable_type' => Customer::class,
            'notable_id' => $secondary->id,
            'content' => 'Ghi chú lịch sử ở hồ sơ phụ',
            'created_by' => $admin->id,
        ]);

        app(MergeCustomersAction::class)->execute(
            $master,
            [$secondary->id],
            ['name' => 'Công Ty TNHH An Phát', 'phone' => '0912345678'],
            $admin,
            'Gộp 2 hồ sơ trùng',
        );

        $master->refresh();
        $secondary->refresh();

        $this->assertSame('0912345678', $master->phone);
        $this->assertSame($master->id, $secondary->merged_into_id);
        $this->assertSame('inactive', $secondary->status);
        $this->assertTrue($master->addresses()->where('address_line', 'Kho phụ Long Biên')->exists());
        $this->assertTrue($master->contacts()->where('contacts.id', $contact->id)->exists());
        $this->assertTrue($master->noteEntries()->where('content', 'Ghi chú lịch sử ở hồ sơ phụ')->exists());

        $this->assertDatabaseHas(CustomerMerge::class, [
            'master_id' => $master->id,
            'entity_type' => 'customer',
        ]);
        $this->assertDatabaseHas(AuditLog::class, [
            'action' => 'customer.merged',
            'entity_id' => $master->id,
        ]);

        // Đánh dấu liên hệ nghỉ việc không xóa liên hệ
        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post("/contacts/{$contact->id}/customers/{$master->id}/resign")
            ->assertRedirect();

        $this->assertDatabaseHas('customer_contacts', [
            'customer_id' => $master->id,
            'contact_id' => $contact->id,
            'employment_status' => 'resigned',
        ]);
    }
}
