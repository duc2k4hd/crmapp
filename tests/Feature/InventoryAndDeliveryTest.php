<?php

namespace Tests\Feature;

use App\Domains\Inventory\Services\InventoryLedgerService;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\PurchaseRequest;
use App\Models\StockBalance;
use App\Models\StockReservation;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\CrmCoreSeeder;
use Database\Seeders\FoundationSeeder;
use Database\Seeders\InventorySeeder;
use Database\Seeders\ProductPricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryAndDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Customer $customer;

    private Product $product;

    private Warehouse $mainWarehouse;

    private Warehouse $quarantineWarehouse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            FoundationSeeder::class,
            CrmCoreSeeder::class,
            ProductPricingSeeder::class,
            InventorySeeder::class,
        ]);

        $this->admin = User::query()->where('email', 'admin@crmapp.id.vn')->firstOrFail();
        $this->mainWarehouse = Warehouse::query()->where('code', 'KHO-CHINH')->firstOrFail();
        $this->quarantineWarehouse = Warehouse::query()->where('code', 'KHO-CACHLY')->firstOrFail();

        $this->customer = Customer::query()->create([
            'code' => 'KH-INV-001',
            'entity_kind' => 'organization',
            'name' => 'Công Ty TNHH Kho Giao Hàng',
            'status' => 'active',
            'owner_id' => $this->admin->id,
            'created_by' => $this->admin->id,
        ]);

        $unit = ProductUnit::query()->firstOrFail();

        $this->product = Product::query()->create([
            'code' => 'SP-INV-001',
            'sku' => 'SP-INV-001',
            'name' => 'Cảm Biến Áp Suất Công Nghiệp',
            'product_type' => 'goods',
            'base_unit_id' => $unit->id,
            'sale_price' => '1000000.00',
            'purchase_price' => '650000.00',
            'floor_price' => '800000.00',
            'tax_type' => 'taxable',
            'tax_rate' => '10.0000',
            'track_inventory' => true,
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);
    }

    private function createConfirmedOrder(int $qty = 10): Order
    {
        $this->actingAs($this->admin)->post(route('orders.store'), [
            'title' => 'Đơn hàng giao nhiều đợt',
            'customer_id' => $this->customer->id,
            'order_date' => '2026-12-02',
            'currency_code' => 'VND',
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'product_name_snapshot' => $this->product->name,
                    'ordered_qty' => $qty,
                    'unit_price' => 1000000,
                    'discount_type' => 'percent',
                    'discount_value' => 10,
                    'tax_type' => 'taxable',
                    'tax_rate' => 10,
                ],
            ],
        ])->assertRedirect();

        $order = Order::query()->with('lines')->latest('id')->firstOrFail();
        $this->actingAs($this->admin)->post(route('orders.confirm', $order))->assertRedirect();

        return $order->fresh(['lines']);
    }

    public function test_stock_receive_reserve_release_and_rebuild_balance(): void
    {
        $order = $this->createConfirmedOrder(10);
        $line = $order->lines->firstOrFail();

        // Nhập 10 SP vào kho chính
        $this->actingAs($this->admin)->post(route('inventory.receive'), [
            'warehouse_id' => $this->mainWarehouse->id,
            'product_id' => $this->product->id,
            'quantity' => 10,
            'movement_type' => 'opening',
            'note' => 'Tồn đầu kỳ',
        ])->assertRedirect();

        $balance = StockBalance::query()
            ->where('warehouse_id', $this->mainWarehouse->id)
            ->where('product_id', $this->product->id)
            ->firstOrFail();
        $this->assertSame('10.0000', (string) $balance->on_hand_qty);
        $this->assertSame('10.0000', (string) $balance->available_qty);

        // Giữ hàng 6 SP -> on_hand vẫn 10, reserved=6, available=4
        $this->actingAs($this->admin)->post(route('inventory.reserve', $line), [
            'warehouse_id' => $this->mainWarehouse->id,
            'quantity' => 6,
        ])->assertRedirect();

        $balance->refresh();
        $this->assertSame('10.0000', (string) $balance->on_hand_qty);
        $this->assertSame('6.0000', (string) $balance->reserved_qty);
        $this->assertSame('4.0000', (string) $balance->available_qty);

        // Cố giữ thêm 5 SP (vượt available=4) -> bị chặn
        $this->actingAs($this->admin)->post(route('inventory.reserve', $line), [
            'warehouse_id' => $this->mainWarehouse->id,
            'quantity' => 5,
        ])->assertSessionHasErrors('quantity');

        // Giải phóng giữ hàng -> available quay lại 10
        $res = StockReservation::query()->firstOrFail();
        $this->actingAs($this->admin)->post(route('inventory.reservations.release', $res))->assertRedirect();

        $rebuilt = app(InventoryLedgerService::class)->rebuildBalance($this->mainWarehouse->id, $this->product->id);
        $this->assertSame('10.0000', (string) $rebuilt->on_hand_qty);
        $this->assertSame('0.0000', (string) $rebuilt->reserved_qty);
        $this->assertSame('10.0000', (string) $rebuilt->available_qty);
    }

    public function test_multi_shipment_delivery_issue_vs_delivered_and_quarantine_return(): void
    {
        $order = $this->createConfirmedOrder(10);
        $line = $order->lines->firstOrFail();

        // Nhập 10 SP vào kho chính
        $this->actingAs($this->admin)->post(route('inventory.receive'), [
            'warehouse_id' => $this->mainWarehouse->id,
            'product_id' => $this->product->id,
            'quantity' => 10,
            'movement_type' => 'receipt',
        ])->assertRedirect();

        // Đợt 1: Tạo phiếu giao 6 SP
        $this->actingAs($this->admin)->post(route('orders.deliveries.store', $order), [
            'warehouse_id' => $this->mainWarehouse->id,
            'carrier_name' => 'Viettel Post',
            'tracking_number' => 'VTP-001',
            'quantities' => [$line->id => 6],
        ])->assertRedirect();

        $del1 = Delivery::query()->firstOrFail();
        $this->assertSame('draft', $del1->status);

        // Xuất kho đợt 1 -> tồn giảm còn 4, nhưng đơn hàng CHƯA tính delivered_qty
        $this->actingAs($this->admin)->post(route('deliveries.issue', $del1))->assertRedirect();
        $balance = StockBalance::query()->where('warehouse_id', $this->mainWarehouse->id)->where('product_id', $this->product->id)->firstOrFail();
        $this->assertSame('4.0000', (string) $balance->on_hand_qty);
        $this->assertSame('0.0000', (string) $line->fresh()->delivered_qty);
        $this->assertSame('not_delivered', $order->fresh()->delivery_status);

        // Xác nhận Đã giao đợt 1 -> delivered_qty = 6, delivery_status = partially_delivered
        $this->actingAs($this->admin)->post(route('deliveries.mark-delivered', $del1))->assertRedirect();
        $this->assertSame('6.0000', (string) $line->fresh()->delivered_qty);
        $this->assertSame('partially_delivered', $order->fresh()->delivery_status);

        // Đợt 2: Giao 4 SP còn lại -> Xuất kho -> Khách từ chối nhận -> Hoàn về Kho Cách Ly
        $this->actingAs($this->admin)->post(route('orders.deliveries.store', $order), [
            'warehouse_id' => $this->mainWarehouse->id,
            'quantities' => [$line->id => 4],
        ])->assertRedirect();

        $del2 = Delivery::query()->whereKeyNot($del1->id)->firstOrFail();
        $this->actingAs($this->admin)->post(route('deliveries.issue', $del2))->assertRedirect();
        $this->assertSame('0.0000', (string) $balance->fresh()->on_hand_qty);

        $this->actingAs($this->admin)->post(route('deliveries.return', $del2), [
            'return_warehouse_id' => $this->quarantineWarehouse->id,
            'reason' => 'Vỡ bao bì khi vận chuyển',
        ])->assertRedirect();

        $this->assertSame('returned', $del2->fresh()->status);
        $qBalance = StockBalance::query()->where('warehouse_id', $this->quarantineWarehouse->id)->where('product_id', $this->product->id)->firstOrFail();
        $this->assertSame('4.0000', (string) $qBalance->on_hand_qty);

        $this->actingAs($this->admin)->get(route('inventory.index'))->assertOk()->assertSee($this->product->sku);
        $this->actingAs($this->admin)->get(route('deliveries.index'))->assertOk()->assertSee($del1->code);
    }

    public function test_purchase_request_from_shortage_prevents_duplicates_and_receives_stock(): void
    {
        $order = $this->createConfirmedOrder(10);

        // Chỉ có 3 SP trong kho -> thiếu 7 SP
        $this->actingAs($this->admin)->post(route('inventory.receive'), [
            'warehouse_id' => $this->mainWarehouse->id,
            'product_id' => $this->product->id,
            'quantity' => 3,
            'movement_type' => 'receipt',
        ])->assertRedirect();

        // Lập yêu cầu mua -> đúng 7 SP, tồn kho vẫn là 3 (chưa tăng)
        $this->actingAs($this->admin)->post(route('orders.purchase-requests.store', $order), [
            'warehouse_id' => $this->mainWarehouse->id,
        ])->assertRedirect();

        $pr = PurchaseRequest::query()->with('lines')->firstOrFail();
        $this->assertSame('7.0000', (string) $pr->lines->firstOrFail()->requested_qty);

        // Chặn tạo trùng yêu cầu mua cho cùng phần thiếu đang mở
        $this->actingAs($this->admin)->post(route('orders.purchase-requests.store', $order), [
            'warehouse_id' => $this->mainWarehouse->id,
        ])->assertSessionHasErrors('purchase_request');

        // Duyệt -> Xác nhận nhập kho -> tồn kho tăng thành 10 SP
        $this->actingAs($this->admin)->post(route('purchase-requests.approve', $pr))->assertRedirect();
        $this->actingAs($this->admin)->post(route('purchase-requests.receive', $pr), [
            'warehouse_id' => $this->mainWarehouse->id,
        ])->assertRedirect();

        $balance = StockBalance::query()->where('warehouse_id', $this->mainWarehouse->id)->where('product_id', $this->product->id)->firstOrFail();
        $this->assertSame('10.0000', (string) $balance->on_hand_qty);
        $this->assertSame('received', $pr->fresh()->status);

        $this->actingAs($this->admin)->get(route('purchase-requests.index'))->assertOk()->assertSee($pr->code);
    }
}
