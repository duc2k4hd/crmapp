<?php

namespace Tests\Feature;

use App\Domains\Finance\Services\ReceivableService;
use App\Domains\SalesRecognition\Services\SalesRecognitionService;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Lead;
use App\Models\LeadPool;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Quotation;
use App\Models\Receivable;
use App\Models\SalesReturn;
use App\Models\StockBalance;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\CrmCoreSeeder;
use Database\Seeders\FoundationSeeder;
use Database\Seeders\InventorySeeder;
use Database\Seeders\ProductPricingSeeder;
use Database\Seeders\SalesPipelineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndToEndCrmAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_mandatory_8_step_end_to_end_crm_lifecycle_matches_exact_financial_and_stock_ledgers(): void
    {
        $this->seed([
            FoundationSeeder::class,
            CrmCoreSeeder::class,
            SalesPipelineSeeder::class,
            ProductPricingSeeder::class,
            InventorySeeder::class,
        ]);

        $admin = User::query()->where('email', 'admin@crmapp.id.vn')->firstOrFail();
        $mainWh = Warehouse::query()->where('code', 'KHO-CHINH')->firstOrFail();
        $quarWh = Warehouse::query()->where('code', 'KHO-CACHLY')->firstOrFail();
        $unit = ProductUnit::query()->firstOrFail();

        $product = Product::query()->create([
            'code' => 'SP-E2E-MASTER',
            'sku' => 'SP-E2E-MASTER',
            'name' => 'Cảm Biến Laser Công Nghiệp E2E',
            'product_type' => 'goods',
            'base_unit_id' => $unit->id,
            'sale_price' => '1000000.00',
            'floor_price' => '800000.00',
            'purchase_price' => '600000.00',
            'tax_type' => 'taxable',
            'tax_rate' => '10.0000',
            'track_inventory' => true,
            'is_sales_recognized' => true,
            'status' => 'active',
            'created_by' => $admin->id,
        ]);

        // BƯỚC 1: Tiếp nhận Ao cơ hội -> Tiềm năng -> Chuyển đổi sang Khách hàng + Liên hệ + Cơ hội
        $this->actingAs($admin)->postJson('/api/v1/lead-pools/ingest', [
            'full_name' => 'Nguyễn Văn An',
            'company_name' => 'Công Ty TNHH An Phát E2E',
            'phone' => '0909123456',
            'email' => 'an@anphat-e2e.vn',
            'need_description' => 'Cần mua 10 cảm biến laser',
            'idempotency_key' => 'e2e-master-2026-001',
        ])->assertCreated();

        $pool = LeadPool::query()->firstOrFail();
        $this->actingAs($admin)->post(route('lead-pools.claim', $pool))->assertRedirect();
        $lead = Lead::query()->firstOrFail();

        $this->actingAs($admin)->post("/leads/{$lead->id}/convert", [
            'conversion_mode' => 'new_customer',
            'customer_name' => 'Công Ty TNHH An Phát E2E',
            'entity_kind' => 'organization',
            'tax_code' => '0319998888',
            'create_contact' => '1',
            'contact_full_name' => 'Nguyễn Văn An',
            'create_opportunity' => '1',
            'opportunity_name' => 'Cung cấp 10 cảm biến laser Q4',
            'opportunity_amount' => 9900000,
        ])->assertRedirect();

        $customer = Customer::query()->firstOrFail();
        $this->assertSame('Công Ty TNHH An Phát E2E', $customer->name);

        // BƯỚC 2: Lập Báo giá 10 SP x 1.000.000đ, CK 10%, VAT 10% = chính xác 9.900.000đ -> Duyệt -> Gửi -> Khách chấp nhận
        $this->actingAs($admin)->post(route('quotations.store'), [
            'title' => 'Báo giá 10 cảm biến laser',
            'customer_id' => $customer->id,
            'quotation_date' => '2026-12-02',
            'valid_until' => '2026-12-17',
            'currency_code' => 'VND',
            'lines' => [[
                'product_id' => $product->id,
                'product_sku_snapshot' => $product->sku,
                'product_name_snapshot' => $product->name,
                'unit_id' => $unit->id,
                'unit_name_snapshot' => $unit->name,
                'quantity' => 10,
                'unit_price' => 1000000,
                'discount_type' => 'percent',
                'discount_value' => 10,
                'tax_type' => 'taxable',
                'tax_rate' => 10,
            ]],
        ])->assertRedirect();

        $quotation = Quotation::query()->with('currentLines')->firstOrFail();
        $this->assertSame('9900000.00', (string) $quotation->grand_total);
        $this->actingAs($admin)->post(route('quotations.approve', $quotation))->assertRedirect();
        $this->actingAs($admin)->post(route('quotations.send', $quotation))->assertRedirect();
        $this->actingAs($admin)->post(route('quotations.accept', $quotation))->assertRedirect();

        // BƯỚC 3: Chuyển Báo giá thành Đơn hàng -> Xác nhận đơn hàng -> Tự động sinh Công nợ 9.900.000đ
        $qLine = $quotation->currentLines->firstOrFail();
        $this->actingAs($admin)->post(route('quotations.convert-order.store', $quotation), [
            'order_date' => '2026-12-02',
            'customer_po' => 'PO-E2E-001',
            'quantities' => [$qLine->id => 10],
        ])->assertRedirect();

        $order = Order::query()->with('lines')->firstOrFail();
        $oLine = $order->lines->firstOrFail();
        $this->assertSame('9900000.00', (string) $order->grand_total);
        $this->assertSame('converted', $quotation->fresh()->lifecycle_status);

        $this->actingAs($admin)->post(route('orders.confirm', $order))->assertRedirect();
        $receivable = Receivable::query()->where('source_id', $order->id)->firstOrFail();
        $this->assertSame('9900000.00', (string) $receivable->remaining_balance);

        // BƯỚC 4: Ghi nhận doanh số (pre_tax = 9.000.000đ)
        $this->actingAs($admin)->post(route('orders.sales-recognition.request', $order))->assertRedirect();
        $this->actingAs($admin)->post(route('orders.sales-recognition.approve', $order), [
            'recognition_date' => '2026-12-02',
        ])->assertRedirect();
        $this->assertSame('9000000.00', app(SalesRecognitionService::class)->netSalesForOrder($order->id));

        // BƯỚC 5: Nhập kho 10 SP -> Giao hàng 2 đợt (6 + 4) -> Tồn về 0, delivery_status = delivered
        $this->actingAs($admin)->post(route('inventory.receive'), [
            'warehouse_id' => $mainWh->id,
            'product_id' => $product->id,
            'quantity' => 10,
            'movement_type' => 'receipt',
        ])->assertRedirect();

        foreach ([6, 4] as $batchQty) {
            $this->actingAs($admin)->post(route('orders.deliveries.store', $order), [
                'warehouse_id' => $mainWh->id,
                'quantities' => [$oLine->id => $batchQty],
            ])->assertRedirect();
            $del = Delivery::query()->latest('id')->firstOrFail();
            $this->actingAs($admin)->post(route('deliveries.issue', $del))->assertRedirect();
            $this->actingAs($admin)->post(route('deliveries.mark-delivered', $del))->assertRedirect();
        }

        $this->assertSame('delivered', $order->fresh()->delivery_status);
        $this->assertSame('0.0000', (string) StockBalance::query()->where('warehouse_id', $mainWh->id)->where('product_id', $product->id)->firstOrFail()->on_hand_qty);

        // BƯỚC 6: Thu tiền 6.000.000đ -> Xác minh -> Phân bổ vào Đơn hàng -> Công nợ còn 3.900.000đ
        $this->actingAs($admin)->post(route('payments.store'), [
            'customer_id' => $customer->id,
            'payment_date' => '2026-12-02',
            'amount' => 6000000,
            'payment_method' => 'bank_transfer',
            'verify_now' => true,
        ])->assertRedirect();
        $payment = Payment::query()->firstOrFail();

        $this->actingAs($admin)->post(route('payments.allocate', $payment), [
            'allocations' => [$receivable->id => 6000000],
        ])->assertRedirect();
        $this->assertSame('3900000.00', (string) $receivable->fresh()->remaining_balance);
        $this->assertSame('partially_paid', $order->fresh()->payment_status);

        // BƯỚC 7: Trả lại 2 SP (1 đạt chuẩn vào KHO-CHINH, 1 lỗi vào KHO-CACHLY) qua 4 bước
        // Đổi giá sản phẩm hiện tại để chắc chắn Trả hàng dùng giá lịch sử đơn gốc, không dùng giá mới!
        $product->update(['sale_price' => '5000000.00']);

        $this->actingAs($admin)->post(route('orders.return.store', $order), [
            'return_date' => '2026-12-02',
            'reason_type' => 'defective',
            'reason_note' => '1 cái lỗi cảm biến, 1 cái khách trả nguyên seal',
            'handling_method' => 'credit_note',
            'quantities' => [$oLine->id => 2],
        ])->assertRedirect();

        $salesReturn = SalesReturn::query()->with('lines')->firstOrFail();
        $rLine = $salesReturn->lines->firstOrFail();
        // 2/10 SP = 1.800.000 trước thuế + 180.000 VAT = 1.980.000đ
        $this->assertSame('1800000.00', (string) $salesReturn->subtotal_return);
        $this->assertSame('180000.00', (string) $salesReturn->tax_return);
        $this->assertSame('1980000.00', (string) $salesReturn->total_return_amount);

        // Bước 2: Duyệt trả hàng (chưa tăng kho, chưa trừ doanh số/công nợ)
        $this->actingAs($admin)->post(route('sales-returns.approve', $salesReturn))->assertRedirect();
        $this->assertSame('0.0000', (string) StockBalance::query()->where('warehouse_id', $mainWh->id)->where('product_id', $product->id)->firstOrFail()->on_hand_qty);

        // Bước 3: Nhận & Kiểm hàng (1 đạt chuẩn -> KHO-CHINH, 1 lỗi -> KHO-CACHLY)
        $this->actingAs($admin)->post(route('sales-returns.receive', $salesReturn), [
            'good_warehouse_id' => $mainWh->id,
            'quarantine_warehouse_id' => $quarWh->id,
            'inspection' => [
                $rLine->id => ['passed_qty' => 1, 'damaged_qty' => 1],
            ],
        ])->assertRedirect();

        $this->assertSame('1.0000', (string) StockBalance::query()->where('warehouse_id', $mainWh->id)->where('product_id', $product->id)->firstOrFail()->on_hand_qty);
        $this->assertSame('1.0000', (string) StockBalance::query()->where('warehouse_id', $quarWh->id)->where('product_id', $product->id)->firstOrFail()->on_hand_qty);

        // Bước 4: Chốt điều chỉnh tài chính (Giảm DS 1.800.000đ + Giảm công nợ 1.980.000đ)
        $this->actingAs($admin)->post(route('sales-returns.finalize', $salesReturn))->assertRedirect();

        // BƯỚC 8: Đối chiếu toàn bộ số liệu cuối cùng khớp 100% đến từng đồng!
        $this->assertSame('completed', $salesReturn->fresh()->status);
        $this->assertSame('partially_returned', $order->fresh()->return_status);
        $this->assertSame('7200000.00', app(SalesRecognitionService::class)->netSalesForCustomer($customer->id)); // 9.000.000 - 1.800.000
        $this->assertSame('6000000.00', app(ReceivableService::class)->customerCollectedAmount($customer->id));
        $this->assertSame('1920000.00', app(ReceivableService::class)->customerReceivableBalance($customer->id)); // 3.900.000 - 1.980.000

        $this->actingAs($admin)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('7.200.000')
            ->assertSee('6.000.000')
            ->assertSee('1.920.000');

        $this->actingAs($admin)->get(route('sales-returns.index'))->assertOk()->assertSee($salesReturn->code);
        $this->actingAs($admin)->get(route('sales-returns.show', $salesReturn))->assertOk()->assertSee($salesReturn->code);
    }
}
