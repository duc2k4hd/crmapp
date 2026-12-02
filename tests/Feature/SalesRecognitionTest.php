<?php

namespace Tests\Feature;

use App\Domains\SalesRecognition\Services\SalesAllocationSplitter;
use App\Domains\SalesRecognition\Services\SalesRecognitionService;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\SalesRecognitionEntry;
use App\Models\SalesRecognitionReversal;
use App\Models\User;
use Database\Seeders\CrmCoreSeeder;
use Database\Seeders\FoundationSeeder;
use Database\Seeders\ProductPricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SalesRecognitionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $salesRep;

    private Customer $customer;

    private Product $salesProduct;

    private Product $nonSalesService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            FoundationSeeder::class,
            CrmCoreSeeder::class,
            ProductPricingSeeder::class,
        ]);

        $this->admin = User::query()->where('email', 'admin@crmapp.id.vn')->firstOrFail();

        $this->salesRep = User::query()->create([
            'name' => 'Nhân Viên Kinh Doanh 2',
            'email' => 'sales2@crmapp.id.vn',
            'password' => bcrypt('Password@123'),
            'role' => 'sales',
            'is_active' => true,
        ]);

        $this->customer = Customer::query()->create([
            'code' => 'KH-SR-001',
            'entity_kind' => 'organization',
            'name' => 'Công Ty TNHH Doanh Số Test',
            'status' => 'active',
            'owner_id' => $this->admin->id,
            'created_by' => $this->admin->id,
        ]);

        $unit = ProductUnit::query()->firstOrFail();

        $this->salesProduct = Product::query()->create([
            'code' => 'SP-SR-001',
            'sku' => 'SP-SR-001',
            'name' => 'Thiết Bị Tính Doanh Số',
            'product_type' => 'goods',
            'base_unit_id' => $unit->id,
            'sale_price' => '1000000.00',
            'floor_price' => '800000.00',
            'tax_type' => 'taxable',
            'tax_rate' => '10.0000',
            'is_sales_recognized' => true,
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        $this->nonSalesService = Product::query()->create([
            'code' => 'DV-SR-002',
            'sku' => 'DV-SR-002',
            'name' => 'Phí Lắp Đặt Nội Bộ (Không Tính DS)',
            'product_type' => 'service',
            'base_unit_id' => $unit->id,
            'sale_price' => '500000.00',
            'floor_price' => '0.00',
            'tax_type' => 'taxable',
            'tax_rate' => '10.0000',
            'is_sales_recognized' => false,
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_sales_allocation_splitter_handles_odd_amount_with_largest_remainder_exactness(): void
    {
        $splitter = app(SalesAllocationSplitter::class);

        $split = $splitter->split('10000001.00', [
            ['user_id' => 1, 'share_percent' => '33.33'],
            ['user_id' => 2, 'share_percent' => '33.33'],
            ['user_id' => 3, 'share_percent' => '33.34'],
        ], 0);

        $sum = '0.00';
        foreach ($split as $row) {
            $sum = bcadd($sum, $row['allocated_amount'], 2);
        }

        $this->assertSame('10000001.00', $sum);

        $this->expectException(ValidationException::class);
        $splitter->split('1000000.00', [
            ['user_id' => 1, 'share_percent' => '60'],
            ['user_id' => 2, 'share_percent' => '30'],
        ], 0);
    }

    public function test_full_sales_recognition_lifecycle_exclusion_idempotency_and_reversal(): void
    {
        // Tạo đơn hàng gồm 1 dòng tính DS (9.000.000 trước thuế), 1 dòng không tính DS (500.000), 1 hàng tặng
        $this->actingAs($this->admin)->post(route('orders.store'), [
            'title' => 'Đơn hàng ghi nhận doanh số',
            'customer_id' => $this->customer->id,
            'order_date' => '2026-12-02',
            'currency_code' => 'VND',
            'lines' => [
                [
                    'product_id' => $this->salesProduct->id,
                    'product_name_snapshot' => $this->salesProduct->name,
                    'ordered_qty' => 10,
                    'unit_price' => 1000000,
                    'discount_type' => 'percent',
                    'discount_value' => 10,
                    'tax_type' => 'taxable',
                    'tax_rate' => 10,
                ],
                [
                    'product_id' => $this->nonSalesService->id,
                    'product_name_snapshot' => $this->nonSalesService->name,
                    'ordered_qty' => 1,
                    'unit_price' => 500000,
                    'discount_type' => 'percent',
                    'discount_value' => 0,
                    'tax_type' => 'taxable',
                    'tax_rate' => 10,
                ],
                [
                    'product_id' => $this->salesProduct->id,
                    'product_name_snapshot' => 'Quà tặng kèm',
                    'ordered_qty' => 1,
                    'unit_price' => 1000000,
                    'is_gift' => true,
                    'tax_type' => 'taxable',
                    'tax_rate' => 10,
                ],
            ],
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->actingAs($this->admin)->post(route('orders.confirm', $order))->assertRedirect();

        // Đề nghị ghi DS -> Từ chối -> Đề nghị lại với chia 60/40
        $this->actingAs($this->admin)->post(route('orders.sales-recognition.request', $order))->assertRedirect();
        $this->assertSame('requested', $order->fresh()->sales_status);

        $this->actingAs($this->admin)->post(route('orders.sales-recognition.reject', $order), [
            'reason' => 'Cần chia lại tỷ lệ 2 nhân sự',
        ])->assertRedirect();
        $this->assertSame('rejected', $order->fresh()->sales_status);

        $this->actingAs($this->admin)->post(route('orders.sales-recognition.request', $order), [
            'allocations' => [
                ['user_id' => $this->admin->id, 'role_in_deal' => 'owner', 'share_percent' => 60],
                ['user_id' => $this->salesRep->id, 'role_in_deal' => 'support', 'share_percent' => 40],
            ],
        ])->assertRedirect();

        // Duyệt & Ghi nhận với idempotency_key
        $idemKey = 'idem-order-'.$order->id.'-001';
        $this->actingAs($this->admin)->post(route('orders.sales-recognition.approve', $order), [
            'recognition_date' => '2026-12-02',
            'idempotency_key' => $idemKey,
        ])->assertRedirect();

        // Gọi lặp cùng idempotency_key không tạo entry thứ 2
        $this->actingAs($this->admin)->post(route('orders.sales-recognition.approve', $order), [
            'recognition_date' => '2026-12-02',
            'idempotency_key' => $idemKey,
        ])->assertRedirect();

        $this->assertSame(1, SalesRecognitionEntry::query()->count());
        $entry = SalesRecognitionEntry::query()->with('allocations')->firstOrFail();
        $this->assertSame('9000000.00', (string) $entry->recognized_amount);
        $this->assertCount(2, $entry->allocations);
        $this->assertSame('5400000.00', (string) $entry->allocations->firstWhere('user_id', $this->admin->id)->allocated_amount);
        $this->assertSame('3600000.00', (string) $entry->allocations->firstWhere('user_id', $this->salesRep->id)->allocated_amount);
        $this->assertSame('recorded', $order->fresh()->sales_status);

        // Kiểm tra Customer 360 KPI & Sổ cái Doanh số
        $this->actingAs($this->admin)->get(route('customers.show', $this->customer))
            ->assertOk()
            ->assertSee('9.000.000');

        $this->actingAs($this->admin)->get(route('sales-recognitions.index'))
            ->assertOk()
            ->assertSee($entry->entry_no);

        // Hủy doanh số -> sinh Reversal, giữ nguyên Entry cũ, KHÔNG hủy Đơn hàng
        $this->actingAs($this->admin)->post(route('orders.sales-recognition.cancel', $order), [
            'reason' => 'Khách điều chỉnh kỳ ghi nhận',
        ])->assertRedirect();

        $this->assertSame(1, SalesRecognitionEntry::query()->count());
        $this->assertSame(1, SalesRecognitionReversal::query()->count());
        $this->assertSame('cancelled', $order->fresh()->sales_status);
        $this->assertSame('confirmed', $order->fresh()->order_status);
        $this->assertSame('0.00', app(SalesRecognitionService::class)->netSalesForOrder($order->id));
    }
}
