<?php

namespace Tests\Feature;

use App\Domains\Sales\Services\ContractProgressService;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Quotation;
use App\Models\User;
use Database\Seeders\CrmCoreSeeder;
use Database\Seeders\FoundationSeeder;
use Database\Seeders\ProductPricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderAndContractTest extends TestCase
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
            'code' => 'KH-ORD-001',
            'entity_kind' => 'organization',
            'name' => 'Công Ty TNHH Đơn Hàng Test',
            'tax_code' => '0399887766',
            'status' => 'active',
            'owner_id' => $this->admin->id,
            'created_by' => $this->admin->id,
        ]);

        $unit = ProductUnit::query()->firstOrFail();

        $this->product = Product::query()->create([
            'code' => 'SP-ORD-001',
            'sku' => 'SP-ORD-001',
            'name' => 'Bộ Điều Khiển Tự Động PLC',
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

    public function test_partial_quotation_conversion_over_allocation_guard_and_cancel_release(): void
    {
        // Tạo báo giá 10 SP x 1.000.000đ, CK 10%, VAT 10%
        $this->actingAs($this->admin)->post(route('quotations.store'), [
            'title' => 'Báo giá 10 bộ PLC',
            'customer_id' => $this->customer->id,
            'quotation_date' => '2026-12-02',
            'valid_until' => '2026-12-17',
            'currency_code' => 'VND',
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
                ],
            ],
        ])->assertRedirect();

        $quotation = Quotation::query()->with('currentLines')->firstOrFail();
        $qLine = $quotation->currentLines->firstOrFail();

        // Báo giá chưa duyệt -> bị chặn chuyển đơn
        $this->actingAs($this->admin)->post(route('quotations.convert-order.store', $quotation), [
            'order_date' => '2026-12-02',
            'quantities' => [$qLine->id => 6],
        ])->assertSessionHasErrors('quotation');

        // Phê duyệt báo giá
        $this->actingAs($this->admin)->post(route('quotations.approve', $quotation))->assertRedirect();

        // Chuyển đợt 1: 6 cái
        $this->actingAs($this->admin)->post(route('quotations.convert-order.store', $quotation), [
            'order_date' => '2026-12-02',
            'customer_po' => 'PO-2026-01',
            'quantities' => [$qLine->id => 6],
        ])->assertRedirect();

        $order1 = Order::query()->firstOrFail();
        $this->assertSame('5940000.00', (string) $order1->grand_total);
        $this->assertSame('draft', $order1->order_status);
        $this->assertSame('not_delivered', $order1->delivery_status);
        $this->assertSame('unpaid', $order1->payment_status);
        $this->assertNotSame('converted', $quotation->fresh()->lifecycle_status);

        // Cố chuyển 5 cái (vượt 4 cái còn lại) -> phải bị chặn
        $this->actingAs($this->admin)->post(route('quotations.convert-order.store', $quotation), [
            'order_date' => '2026-12-02',
            'quantities' => [$qLine->id => 5],
        ])->assertSessionHasErrors('lines');

        // Chuyển đợt 2: 4 cái còn lại -> báo giá tự chuyển sang converted
        $this->actingAs($this->admin)->post(route('quotations.convert-order.store', $quotation), [
            'order_date' => '2026-12-02',
            'quantities' => [$qLine->id => 4],
        ])->assertRedirect();

        $this->assertSame('converted', $quotation->fresh()->lifecycle_status);
        $order2 = Order::query()->whereKeyNot($order1->id)->firstOrFail();
        $this->assertSame('3960000.00', (string) $order2->grand_total);

        // Hủy đơn 2 -> giải phóng 4 cái allocation và mở lại trạng thái báo giá
        $this->actingAs($this->admin)->post(route('orders.cancel', $order2), [
            'reason' => 'Khách hoãn đợt giao 2',
        ])->assertRedirect();

        $this->assertSame('cancelled', $order2->fresh()->order_status);
        $this->assertSame('accepted', $quotation->fresh()->lifecycle_status);
        $this->assertSame('4.0000', $qLine->fresh()->remainingQtyToConvert());
    }

    public function test_order_state_machine_edit_lock_and_cross_axis_cancel_guards(): void
    {
        $this->actingAs($this->admin)->post(route('orders.store'), [
            'title' => 'Đơn hàng trực tiếp',
            'customer_id' => $this->customer->id,
            'order_date' => '2026-12-02',
            'currency_code' => 'VND',
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'product_name_snapshot' => $this->product->name,
                    'unit_name_snapshot' => 'Cái',
                    'ordered_qty' => 10,
                    'unit_price' => 1000000,
                    'discount_type' => 'percent',
                    'discount_value' => 10,
                    'tax_type' => 'taxable',
                    'tax_rate' => 10,
                ],
            ],
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame('9900000.00', (string) $order->grand_total);

        // Xác nhận đơn -> không cho phép sửa nữa
        $this->actingAs($this->admin)->post(route('orders.confirm', $order))->assertRedirect();
        $this->assertSame('confirmed', $order->fresh()->order_status);
        $this->assertFalse($order->fresh()->isEditable());

        $this->actingAs($this->admin)->put(route('orders.update', $order), [
            'title' => 'Cố tình sửa sau xác nhận',
            'customer_id' => $this->customer->id,
            'order_date' => '2026-12-02',
            'currency_code' => 'VND',
            'lines' => [
                [
                    'product_name_snapshot' => 'Hack',
                    'ordered_qty' => 1,
                    'unit_price' => 100,
                ],
            ],
        ])->assertSessionHasErrors('order_status');

        // Giả lập đã phát sinh giao hàng -> chặn hủy đơn
        $order->update(['delivery_status' => 'partially_delivered']);
        $this->actingAs($this->admin)->post(route('orders.cancel', $order), [
            'reason' => 'Thử hủy khi đã giao',
        ])->assertSessionHasErrors('order_status');

        // Chuyển sang processing -> completed
        $this->actingAs($this->admin)->post(route('orders.process', $order))->assertRedirect();
        $this->assertSame('processing', $order->fresh()->order_status);

        $this->actingAs($this->admin)->post(route('orders.complete', $order))->assertRedirect();
        $this->assertSame('completed', $order->fresh()->order_status);

        // Kiểm tra Customer 360 Tab Đơn Hàng & Print view
        $this->actingAs($this->admin)->get(route('orders.print', $order))->assertOk()->assertSee($order->code);
        $this->actingAs($this->admin)->get(route('customers.show', ['customer' => $this->customer, 'tab' => 'orders']))
            ->assertOk()
            ->assertSee($order->code);
    }

    public function test_contract_lifecycle_amendment_and_order_progress_calculation(): void
    {
        $this->actingAs($this->admin)->post(route('contracts.store'), [
            'contract_number' => '01/2026/HDMB',
            'title' => 'Hợp đồng cung cấp thiết bị năm 2026',
            'contract_type' => 'framework',
            'customer_id' => $this->customer->id,
            'effective_date' => '2026-01-01',
            'expiry_date' => '2026-12-31',
            'currency_code' => 'VND',
            'total_value' => 20000000,
        ])->assertRedirect();

        $contract = Contract::query()->firstOrFail();
        $this->assertSame('draft', $contract->status);

        // Xác nhận ký kết
        $this->actingAs($this->admin)->post(route('contracts.sign', $contract), [
            'signed_date' => '2026-01-05',
        ])->assertRedirect();
        $this->assertSame('active', $contract->fresh()->status);

        // Thêm phụ lục +5.000.000đ -> tổng thành 25.000.000đ
        $this->actingAs($this->admin)->post(route('contracts.amendments.store', $contract), [
            'amendment_number' => 'PL-01',
            'title' => 'Bổ sung hạng mục cảm biến',
            'value_delta' => 5000000,
            'new_expiry_date' => '2027-03-31',
        ])->assertRedirect();

        $contract->refresh();
        $this->assertSame('25000000.00', (string) $contract->total_value);
        $this->assertSame('2027-03-31', $contract->expiry_date->toDateString());

        // Tạo đơn hàng 9.900.000đ và gắn vào hợp đồng
        $this->actingAs($this->admin)->post(route('orders.store'), [
            'title' => 'Đơn hàng theo hợp đồng 01',
            'customer_id' => $this->customer->id,
            'contract_id' => $contract->id,
            'order_date' => '2026-12-02',
            'currency_code' => 'VND',
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'product_name_snapshot' => $this->product->name,
                    'ordered_qty' => 10,
                    'unit_price' => 1000000,
                    'discount_type' => 'percent',
                    'discount_value' => 10,
                    'tax_type' => 'taxable',
                    'tax_rate' => 10,
                ],
            ],
        ])->assertRedirect();

        $progress = app(ContractProgressService::class)->calculate($contract);
        $this->assertSame(1, $progress['linked_orders_count']);
        $this->assertSame('9900000.00', $progress['linked_orders_total']);
        $this->assertSame('15100000.00', $progress['remaining_value']);
        $this->assertSame('39.60', $progress['progress_percent']);

        // Thanh lý hợp đồng
        $this->actingAs($this->admin)->post(route('contracts.liquidate', $contract))->assertRedirect();
        $this->assertSame('liquidated', $contract->fresh()->status);

        $this->actingAs($this->admin)->get(route('contracts.index'))->assertOk()->assertSee($contract->contract_number);
        $this->actingAs($this->admin)->get(route('contracts.show', $contract))->assertOk()->assertSee('39.60%');
    }
}
