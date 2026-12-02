<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Quotation;
use App\Models\User;
use Database\Seeders\CrmCoreSeeder;
use Database\Seeders\FoundationSeeder;
use Database\Seeders\ProductPricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Customer $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            FoundationSeeder::class,
            CrmCoreSeeder::class,
            ProductPricingSeeder::class,
        ]);

        $this->admin = User::query()->where('email', 'admin@crmapp.id.vn')->firstOrFail();

        $this->customer = Customer::query()->create([
            'code' => 'KH-QT-001',
            'entity_kind' => 'organization',
            'name' => 'Công Ty TNHH Báo Giá Test',
            'tax_code' => '0312345678',
            'status' => 'active',
            'owner_id' => $this->admin->id,
            'created_by' => $this->admin->id,
        ]);

        $unit = ProductUnit::query()->firstOrFail();

        $this->product = Product::query()->create([
            'code' => 'SP-E2E-001',
            'sku' => 'SP-E2E-001',
            'name' => 'Cảm Biến Nhiệt Độ Công Nghiệp',
            'product_type' => 'goods',
            'base_unit_id' => $unit->id,
            'sale_price' => '1000000.00',
            'floor_price' => '800000.00',
            'reference_cost_price' => '600000.00',
            'tax_type' => 'taxable',
            'tax_rate' => '10.0000',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_create_quotation_calculates_exact_pricing_on_server_and_preserves_snapshot(): void
    {
        $response = $this->actingAs($this->admin)->post(route('quotations.store'), [
            'title' => 'Báo giá cảm biến Q4',
            'customer_id' => $this->customer->id,
            'quotation_date' => '2026-12-02',
            'valid_until' => '2026-12-17',
            'currency_code' => 'VND',
            'exchange_rate' => 1,
            'tax_inclusive' => false,
            'order_discount_type' => 'fixed',
            'order_discount_value' => 0,
            'shipping_fee' => 0,
            'grand_total' => 1, // Giả mạo từ client - server phải bỏ qua
            'internal_note' => 'Ghi chú nội bộ bí mật',
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'product_sku_snapshot' => $this->product->sku,
                    'product_name_snapshot' => $this->product->name,
                    'unit_id' => $this->product->base_unit_id,
                    'unit_name_snapshot' => 'Cái',
                    'quantity' => 10,
                    'unit_price' => 1000000,
                    'discount_type' => 'percent',
                    'discount_value' => 10,
                    'tax_type' => 'taxable',
                    'tax_rate' => 10,
                    'is_gift' => false,
                ],
            ],
        ]);

        $quotation = Quotation::query()->firstOrFail();
        $response->assertRedirect(route('quotations.show', $quotation));

        // E2E Bước 2: 10 x 1.000.000 = 10.000.000 - CK 10% (1.000.000) = 9.000.000 + VAT 10% (900.000) = 9.900.000
        $this->assertSame('10000000.00', (string) $quotation->subtotal);
        $this->assertSame('1000000.00', (string) $quotation->line_discount_total);
        $this->assertSame('9000000.00', (string) $quotation->pre_tax_total);
        $this->assertSame('900000.00', (string) $quotation->tax_total);
        $this->assertSame('9900000.00', (string) $quotation->grand_total);
        $this->assertSame(1, $quotation->revision_number);
        $this->assertFalse($quotation->has_below_floor_price);

        // Đổi tên và giá sản phẩm gốc không làm thay đổi snapshot báo giá đã lưu
        $this->product->update([
            'name' => 'Tên Đã Thay Đổi',
            'sale_price' => '2500000.00',
        ]);

        $quotation->refresh()->load('currentLines');
        $this->assertSame('Cảm Biến Nhiệt Độ Công Nghiệp', $quotation->currentLines->first()->product_name_snapshot);
        $this->assertSame('1000000.00', (string) $quotation->currentLines->first()->unit_price);

        // Kiểm tra Tab Báo Giá trên Customer 360 & trang danh sách
        $this->actingAs($this->admin)->get(route('quotations.index'))->assertOk()->assertSee($quotation->code);
        $this->actingAs($this->admin)->get(route('customers.show', ['customer' => $this->customer, 'tab' => 'quotations']))
            ->assertOk()
            ->assertSee($quotation->code);
    }

    public function test_approval_workflow_and_floor_price_guard_and_revision_diff(): void
    {
        // Tạo báo giá có đơn giá dưới giá sàn (700.000 < 800.000)
        $this->actingAs($this->admin)->post(route('quotations.store'), [
            'title' => 'Báo giá dưới giá sàn',
            'customer_id' => $this->customer->id,
            'quotation_date' => '2026-12-02',
            'valid_until' => '2026-12-17',
            'currency_code' => 'VND',
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'product_sku_snapshot' => $this->product->sku,
                    'product_name_snapshot' => $this->product->name,
                    'unit_name_snapshot' => 'Cái',
                    'quantity' => 5,
                    'unit_price' => 700000,
                    'discount_type' => 'percent',
                    'discount_value' => 0,
                    'tax_type' => 'taxable',
                    'tax_rate' => 10,
                ],
            ],
        ])->assertRedirect();

        $quotation = Quotation::query()->firstOrFail();
        $this->assertTrue($quotation->has_below_floor_price);

        // Chưa duyệt -> không cho đánh dấu gửi khách
        $this->actingAs($this->admin)
            ->post(route('quotations.send', $quotation))
            ->assertSessionHasErrors('approval_status');

        // Gửi duyệt -> Phê duyệt -> Gửi khách thành công
        $this->actingAs($this->admin)->post(route('quotations.submit-approval', $quotation))->assertRedirect();
        $this->assertSame('pending', $quotation->fresh()->approval_status);

        $this->actingAs($this->admin)->post(route('quotations.approve', $quotation))->assertRedirect();
        $this->assertSame('approved', $quotation->fresh()->approval_status);

        $this->actingAs($this->admin)->post(route('quotations.send', $quotation))->assertRedirect();
        $this->assertSame('sent', $quotation->fresh()->lifecycle_status);

        $rev1Id = $quotation->fresh()->current_revision_id;

        // Sửa báo giá đã gửi -> tự sinh Revision v2 và reset approval_status về not_submitted
        $this->actingAs($this->admin)->put(route('quotations.update', $quotation), [
            'title' => 'Báo giá dưới giá sàn (Điều chỉnh)',
            'customer_id' => $this->customer->id,
            'quotation_date' => '2026-12-02',
            'valid_until' => '2026-12-20',
            'currency_code' => 'VND',
            'revision_reason' => 'Tăng số lượng lên 8 cái',
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'product_sku_snapshot' => $this->product->sku,
                    'product_name_snapshot' => $this->product->name,
                    'unit_name_snapshot' => 'Cái',
                    'quantity' => 8,
                    'unit_price' => 900000,
                    'discount_type' => 'percent',
                    'discount_value' => 0,
                    'tax_type' => 'taxable',
                    'tax_rate' => 10,
                ],
            ],
        ])->assertRedirect();

        $quotation->refresh();
        $this->assertSame(2, $quotation->revision_number);
        $this->assertSame('not_submitted', $quotation->approval_status);
        $this->assertFalse($quotation->has_below_floor_price);

        // So sánh Revision 1 và Revision 2
        $rev2Id = $quotation->current_revision_id;
        $this->actingAs($this->admin)
            ->get(route('quotations.show', ['quotation' => $quotation, 'compare_from' => $rev1Id, 'compare_to' => $rev2Id]))
            ->assertOk()
            ->assertSee('So sánh v1');

        // Phê duyệt v2 -> Gửi -> Khách chấp nhận
        $this->actingAs($this->admin)->post(route('quotations.approve', $quotation))->assertRedirect();
        $this->actingAs($this->admin)->post(route('quotations.send', $quotation))->assertRedirect();
        $this->actingAs($this->admin)->post(route('quotations.accept', $quotation))->assertRedirect();
        $this->assertSame('accepted', $quotation->fresh()->lifecycle_status);
    }

    public function test_public_share_link_and_print_view_and_revocation(): void
    {
        $this->actingAs($this->admin)->post(route('quotations.store'), [
            'title' => 'Báo giá gửi link công khai',
            'customer_id' => $this->customer->id,
            'quotation_date' => '2026-12-02',
            'valid_until' => '2026-12-17',
            'currency_code' => 'VND',
            'internal_note' => 'NOI_BO_KHONG_DUOC_LO',
            'customer_note' => 'Cảm ơn Quý khách',
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'product_sku_snapshot' => $this->product->sku,
                    'product_name_snapshot' => $this->product->name,
                    'unit_name_snapshot' => 'Cái',
                    'quantity' => 2,
                    'unit_price' => 1000000,
                    'discount_type' => 'percent',
                    'discount_value' => 0,
                    'tax_type' => 'taxable',
                    'tax_rate' => 10,
                ],
            ],
        ])->assertRedirect();

        $quotation = Quotation::query()->firstOrFail();

        // Xem bản in nội bộ
        $this->actingAs($this->admin)->get(route('quotations.print', $quotation))
            ->assertOk()
            ->assertSee($quotation->code);

        // Tạo link chia sẻ
        $shareResp = $this->actingAs($this->admin)->post(route('quotations.share-link.create', $quotation));
        $shareResp->assertRedirect();
        $shareUrl = session('generated_share_url');
        $this->assertNotEmpty($shareUrl);

        // Khách không đăng nhập vẫn xem được bản in, nhưng KHÔNG thấy ghi chú nội bộ
        auth()->logout();
        $this->get($shareUrl)
            ->assertOk()
            ->assertSee($quotation->code)
            ->assertSee('Cảm ơn Quý khách')
            ->assertDontSee('NOI_BO_KHONG_DUOC_LO');

        // Thu hồi link -> trả 404
        $this->actingAs($this->admin)->delete(route('quotations.share-link.revoke', $quotation))->assertRedirect();
        auth()->logout();
        $this->get($shareUrl)->assertNotFound();
    }
}
