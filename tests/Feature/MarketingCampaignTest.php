<?php

namespace Tests\Feature;

use App\Domains\Marketing\Services\CampaignService;
use App\Models\Campaign;
use App\Models\CampaignMember;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\User;
use Database\Seeders\CrmCoreSeeder;
use Database\Seeders\FoundationSeeder;
use Database\Seeders\ProductPricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketingCampaignTest extends TestCase
{
    use RefreshDatabase;

    public function test_campaign_attribution_no_double_counting_unsubscribe_and_roi_formula(): void
    {
        $this->seed([
            FoundationSeeder::class,
            CrmCoreSeeder::class,
            ProductPricingSeeder::class,
        ]);

        $admin = User::query()->where('email', 'admin@crmapp.id.vn')->firstOrFail();

        $customer = Customer::query()->create([
            'code' => 'KH-MKT-001',
            'entity_kind' => 'organization',
            'name' => 'Công Ty TNHH Marketing Test',
            'email' => 'mkt@test.vn',
            'status' => 'active',
            'owner_id' => $admin->id,
            'created_by' => $admin->id,
        ]);

        $unit = ProductUnit::query()->firstOrFail();
        $product = Product::query()->create([
            'code' => 'SP-MKT-001',
            'sku' => 'SP-MKT-001',
            'name' => 'Sản Phẩm Marketing',
            'product_type' => 'goods',
            'base_unit_id' => $unit->id,
            'sale_price' => '1000000.00',
            'tax_type' => 'taxable',
            'tax_rate' => '10.0000',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);

        // Tạo đơn hàng 9.000.000đ trước thuế
        $this->actingAs($admin)->post(route('orders.store'), [
            'title' => 'Đơn hàng từ chiến dịch Q4',
            'customer_id' => $customer->id,
            'order_date' => '2026-12-02',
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

        // Tạo 2 chiến dịch A (chi phí 2.000.000) và B (chi phí 1.000.000)
        $this->actingAs($admin)->post(route('campaigns.store'), [
            'name' => 'Chiến dịch Facebook Ads Q4',
            'campaign_type' => 'facebook',
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-31',
            'budget_amount' => 3000000,
            'actual_cost' => 2000000,
            'attribution_model' => 'last_touch',
        ])->assertRedirect();
        $campA = Campaign::query()->firstOrFail();

        $this->actingAs($admin)->post(route('campaigns.store'), [
            'name' => 'Chiến dịch Email Q4',
            'campaign_type' => 'email',
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-31',
            'budget_amount' => 1500000,
            'actual_cost' => 1000000,
            'attribution_model' => 'first_touch',
        ])->assertRedirect();
        $campB = Campaign::query()->whereKeyNot($campA->id)->firstOrFail();

        // Thêm thành viên & hủy đăng ký (unsubscribe)
        $this->actingAs($admin)->post(route('campaigns.members.store', $campA), [
            'member_type' => 'customer',
            'member_id' => $customer->id,
        ])->assertRedirect();

        $member = CampaignMember::query()->firstOrFail();
        $this->actingAs($admin)->post(route('campaign-members.unsubscribe', $member))->assertRedirect();
        $this->assertSame('unsubscribed', $member->fresh()->consent_status);

        // Phân bổ 60% đơn hàng cho chiến dịch A (5.400.000đ)
        $this->actingAs($admin)->post(route('campaigns.attribute-order', $campA), [
            'order_id' => $order->id,
            'attribution_weight' => 60,
        ])->assertRedirect();

        // Cố phân bổ thêm 50% cho chiến dịch B (tổng 110% > 100%) -> bị chặn!
        $this->actingAs($admin)->post(route('campaigns.attribute-order', $campB), [
            'order_id' => $order->id,
            'attribution_weight' => 50,
        ])->assertSessionHasErrors('attribution_weight');

        // Phân bổ đúng 40% còn lại cho chiến dịch B (3.600.000đ)
        $this->actingAs($admin)->post(route('campaigns.attribute-order', $campB), [
            'order_id' => $order->id,
            'attribution_weight' => 40,
        ])->assertRedirect();

        // Kiểm tra công thức CPL / CPA / ROI chiến dịch A: (5.400.000 - 2.000.000) / 2.000.000 * 100 = 170.00%
        $metricsA = app(CampaignService::class)->calculateMetrics($campA);
        $this->assertSame('5400000.00', $metricsA['attributed_sales']);
        $this->assertSame('2000000.00', $metricsA['cpl']);
        $this->assertSame('2000000.00', $metricsA['cpa']);
        $this->assertSame('170.00', $metricsA['roi_percent']);
        $this->assertSame(1, $metricsA['unsubscribed_count']);

        $this->actingAs($admin)->get(route('campaigns.index'))->assertOk()->assertSee($campA->code);
        $this->actingAs($admin)->get(route('campaigns.show', $campA))->assertOk()->assertSee('170.00%');
    }
}
