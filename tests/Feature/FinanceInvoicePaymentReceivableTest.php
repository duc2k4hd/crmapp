<?php

namespace Tests\Feature;

use App\Domains\Finance\Services\ReceivableService;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Receivable;
use App\Models\User;
use Database\Seeders\CrmCoreSeeder;
use Database\Seeders\FoundationSeeder;
use Database\Seeders\ProductPricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceInvoicePaymentReceivableTest extends TestCase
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
            'code' => 'KH-FIN-001',
            'entity_kind' => 'organization',
            'name' => 'Công Ty TNHH Tài Chính Test',
            'tax_code' => '0311223344',
            'debt_days' => 15,
            'status' => 'active',
            'owner_id' => $this->admin->id,
            'created_by' => $this->admin->id,
        ]);

        $unit = ProductUnit::query()->firstOrFail();

        $this->product = Product::query()->create([
            'code' => 'SP-FIN-001',
            'sku' => 'SP-FIN-001',
            'name' => 'Thiết Bị Đo Lưu Lượng',
            'product_type' => 'goods',
            'base_unit_id' => $unit->id,
            'sale_price' => '1000000.00',
            'floor_price' => '800000.00',
            'tax_type' => 'taxable',
            'tax_rate' => '10.0000',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);
    }

    private function createConfirmedOrder(int $qty, string $orderDate = '2026-12-02', ?string $dueDate = null): Order
    {
        $this->actingAs($this->admin)->post(route('orders.store'), [
            'title' => "Đơn hàng {$qty} SP",
            'customer_id' => $this->customer->id,
            'order_date' => $orderDate,
            'payment_due_date' => $dueDate,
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

        $order = Order::query()->latest('id')->firstOrFail();
        $this->actingAs($this->admin)->post(route('orders.confirm', $order))->assertRedirect();

        return $order->fresh();
    }

    public function test_invoice_blocks_draft_sales_status_and_never_duplicates_receivables(): void
    {
        $order = $this->createConfirmedOrder(10); // 9.900.000đ

        // Xác nhận đơn tự sinh đúng 1 Receivable (on_confirmed_order)
        $this->assertSame(1, Receivable::query()->count());

        // Chặn đề nghị xuất hóa đơn khi sales_status = draft
        $this->actingAs($this->admin)
            ->post(route('orders.request-invoice', $order))
            ->assertSessionHasErrors('order_ids');

        // Đề nghị ghi doanh số -> Cho phép đề nghị xuất hóa đơn
        $this->actingAs($this->admin)->post(route('orders.sales-recognition.request', $order))->assertRedirect();
        $this->actingAs($this->admin)->post(route('orders.request-invoice', $order))->assertRedirect();

        $invoice = Invoice::query()->firstOrFail();
        $this->assertSame('requested', $order->fresh()->invoice_status);
        $this->assertSame('9900000.00', (string) $invoice->grand_total);

        // Phát hành hóa đơn -> invoice_status = invoiced và KHÔNG sinh thêm Receivable thứ 2
        $this->actingAs($this->admin)->post(route('invoices.issue', $invoice), [
            'invoice_series' => '1C26TAA',
            'invoice_number' => '0000123',
        ])->assertRedirect();

        $this->assertSame('invoiced', $order->fresh()->invoice_status);
        $this->assertSame(1, Receivable::query()->count());

        $this->actingAs($this->admin)->get(route('invoices.index'))->assertOk()->assertSee('0000123');
    }

    public function test_payment_verification_multi_order_allocation_prepayment_and_customer_kpis(): void
    {
        $orderA = $this->createConfirmedOrder(10); // 9.900.000đ
        $orderB = $this->createConfirmedOrder(5);  // 4.950.000đ

        $recA = Receivable::query()->where('source_id', $orderA->id)->firstOrFail();
        $recB = Receivable::query()->where('source_id', $orderB->id)->firstOrFail();

        // Tạo phiếu thu 15.000.000đ chưa xác minh
        $this->actingAs($this->admin)->post(route('payments.store'), [
            'customer_id' => $this->customer->id,
            'payment_date' => '2026-12-02',
            'amount' => 15000000,
            'payment_method' => 'bank_transfer',
            'bank_reference' => 'VCB-999888',
            'verify_now' => false,
        ])->assertRedirect();

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('pending_verification', $payment->status);

        // Chưa xác minh -> chặn phân bổ
        $this->actingAs($this->admin)->post(route('payments.allocate', $payment), [
            'allocations' => [$recA->id => 9900000],
        ])->assertSessionHasErrors('status');

        // Xác minh thực thu -> phân bổ 9.900.000 vào Đơn A và 3.000.000 vào Đơn B -> còn 2.100.000 trả trước
        $this->actingAs($this->admin)->post(route('payments.verify', $payment))->assertRedirect();
        $this->actingAs($this->admin)->post(route('payments.allocate', $payment), [
            'allocations' => [
                $recA->id => 9900000,
                $recB->id => 3000000,
            ],
        ])->assertRedirect();

        $payment->refresh();
        $this->assertSame('12900000.00', (string) $payment->allocated_amount);
        $this->assertSame('2100000.00', (string) $payment->unallocated_amount);

        $this->assertSame('paid', $orderA->fresh()->payment_status);
        $this->assertSame('0.00', (string) $orderA->fresh()->remaining_amount);

        $this->assertSame('partially_paid', $orderB->fresh()->payment_status);
        $this->assertSame('3000000.00', (string) $orderB->fresh()->paid_amount);
        $this->assertSame('1950000.00', (string) $orderB->fresh()->remaining_amount);

        // Kiểm tra Customer 360 hiển thị đúng Thực thu & Công nợ còn lại
        $this->actingAs($this->admin)->get(route('customers.show', ['customer' => $this->customer, 'tab' => 'receivables']))
            ->assertOk()
            ->assertSee('15.000.000')
            ->assertSee('1.950.000');

        $this->actingAs($this->admin)->get(route('payments.index'))->assertOk()->assertSee($payment->code);
        $this->actingAs($this->admin)->get(route('payments.show', $payment))->assertOk()->assertSee($payment->code);
    }

    public function test_debt_aging_buckets_and_receivable_adjustment(): void
    {
        // Tạo đơn quá hạn 20 ngày (vào nhóm overdue_1_30) và đơn quá hạn 45 ngày (vào nhóm overdue_31_60)
        $order1 = $this->createConfirmedOrder(1, '2026-10-01', '2026-11-12'); // 990.000đ (quá hạn 20 ngày so với 2026-12-02)
        $order2 = $this->createConfirmedOrder(2, '2026-09-01', '2026-10-18'); // 1.980.000đ (quá hạn 45 ngày so với 2026-12-02)

        $aging = app(ReceivableService::class)->agingSummary($this->customer->id, '2026-12-02');
        $this->assertSame('990000.00', $aging['overdue_1_30']);
        $this->assertSame('1980000.00', $aging['overdue_31_60']);
        $this->assertSame('2970000.00', $aging['total']);

        // Điều chỉnh giảm công nợ đơn 1 đi 90.000đ -> còn 900.000đ
        $rec1 = Receivable::query()->where('source_id', $order1->id)->firstOrFail();
        $this->actingAs($this->admin)->post(route('receivables.adjust', $rec1), [
            'adjustment_type' => 'decrease',
            'amount' => 90000,
            'reason' => 'Giảm trừ chiết khấu thanh toán sớm',
        ])->assertRedirect();

        $this->assertSame('900000.00', (string) $rec1->fresh()->remaining_balance);
        $this->actingAs($this->admin)->get(route('receivables.index'))->assertOk()->assertSee($rec1->code);
    }
}
