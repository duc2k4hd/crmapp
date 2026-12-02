<?php

namespace Tests\Feature;

use App\Domains\Reporting\Services\BusinessReportService;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Receivable;
use App\Models\SalesTarget;
use App\Models\User;
use Database\Seeders\CrmCoreSeeder;
use Database\Seeders\FoundationSeeder;
use Database\Seeders\ProductPricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TargetsAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_reports_and_kpi_targets_match_exact_ledger_numbers(): void
    {
        $this->seed([
            FoundationSeeder::class,
            CrmCoreSeeder::class,
            ProductPricingSeeder::class,
        ]);

        $admin = User::query()->where('email', 'admin@crmapp.id.vn')->firstOrFail();

        $customer = Customer::query()->create([
            'code' => 'KH-REP-001',
            'entity_kind' => 'organization',
            'name' => 'Công Ty TNHH Báo Cáo Test',
            'status' => 'active',
            'owner_id' => $admin->id,
            'created_by' => $admin->id,
        ]);

        $unit = ProductUnit::query()->firstOrFail();
        $product = Product::query()->create([
            'code' => 'SP-REP-001',
            'sku' => 'SP-REP-001',
            'name' => 'Sản Phẩm Báo Cáo',
            'product_type' => 'goods',
            'base_unit_id' => $unit->id,
            'sale_price' => '1000000.00',
            'tax_type' => 'taxable',
            'tax_rate' => '10.0000',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);

        $today = now(config('crm.business_timezone'))->toDateString();
        $monthStart = now(config('crm.business_timezone'))->startOfMonth()->toDateString();
        $monthEnd = now(config('crm.business_timezone'))->endOfMonth()->toDateString();

        // Tạo đơn 9.900.000đ -> Xác nhận -> Ghi doanh số 9.000.000đ -> Thu 6.000.000đ (còn nợ 3.900.000đ)
        $this->actingAs($admin)->post(route('orders.store'), [
            'title' => 'Đơn hàng báo cáo tháng',
            'customer_id' => $customer->id,
            'order_date' => $today,
            'currency_code' => 'VND',
            'lines' => [[
                'product_id' => $product->id,
                'product_name_snapshot' => $product->name,
                'ordered_qty' => 10,
                'unit_price' => 1000000,
                'discount_type' => 'percent',
                'discount_value' => 10,
                'tax_type' => 'taxable',
                'tax_rate' => 10,
            ]],
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->actingAs($admin)->post(route('orders.confirm', $order))->assertRedirect();
        $this->actingAs($admin)->post(route('orders.sales-recognition.request', $order))->assertRedirect();
        $this->actingAs($admin)->post(route('orders.sales-recognition.approve', $order), [
            'recognition_date' => $today,
        ])->assertRedirect();

        $receivable = Receivable::query()->where('source_id', $order->id)->firstOrFail();
        $this->actingAs($admin)->post(route('payments.store'), [
            'customer_id' => $customer->id,
            'payment_date' => $today,
            'amount' => 6000000,
            'payment_method' => 'bank_transfer',
            'verify_now' => true,
        ])->assertRedirect();
        $payment = Payment::query()->firstOrFail();
        $this->actingAs($admin)->post(route('payments.allocate', $payment), [
            'allocations' => [$receivable->id => 6000000],
        ])->assertRedirect();

        // Giao mục tiêu KPI Doanh số 18.000.000đ -> đạt đúng 50.00%
        $this->actingAs($admin)->post(route('targets.store'), [
            'name' => 'KPI Doanh số tháng hiện tại',
            'target_type' => 'sales_recognition',
            'period_type' => 'monthly',
            'period_start' => $monthStart,
            'period_end' => $monthEnd,
            'target_value' => 18000000,
        ])->assertRedirect();

        $target = SalesTarget::query()->firstOrFail();
        $eval = app(BusinessReportService::class)->evaluateTarget($target);
        $this->assertSame('9000000.00', $eval['actual_value']);
        $this->assertSame('50.00', $eval['attainment_percent']);

        // Kiểm tra Dashboard, Reports & Targets đều render chuẩn xác số liệu thật
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('9.000.000')
            ->assertSee('6.000.000')
            ->assertSee('3.900.000');

        $this->actingAs($admin)->get(route('reports.index', ['from' => $monthStart, 'to' => $monthEnd]))
            ->assertOk()
            ->assertSee('9.000.000')
            ->assertSee('6.000.000')
            ->assertSee('3.900.000');

        $this->actingAs($admin)->get(route('targets.index'))
            ->assertOk()
            ->assertSee('50.00%');
    }
}
