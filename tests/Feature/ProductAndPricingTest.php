<?php

namespace Tests\Feature;

use App\Domains\Pricing\Services\PriceResolutionService;
use App\Domains\Pricing\Services\PromotionEvaluationService;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\PricePolicy;
use App\Models\PricePolicyItem;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Promotion;
use App\Models\PromotionRule;
use App\Models\User;
use Database\Seeders\CrmCoreSeeder;
use Database\Seeders\FoundationSeeder;
use Database\Seeders\ProductPricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductAndPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_product_disables_inventory_tracking_and_supports_unit_conversion(): void
    {
        $this->seed([FoundationSeeder::class, CrmCoreSeeder::class, ProductPricingSeeder::class]);
        $admin = User::query()->firstOrFail();
        $unitChiec = ProductUnit::query()->where('code', 'CHIEC')->firstOrFail();
        $unitThung = ProductUnit::query()->where('code', 'THUNG')->firstOrFail();

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post('/products', [
                'name' => 'Dịch vụ bảo trì định kỳ',
                'product_type' => 'service',
                'base_unit_id' => $unitChiec->id,
                'sale_price' => 2000000,
                'floor_price' => 1500000,
                'tax_rate' => 10,
                'tax_type' => 'taxable',
                'track_inventory' => '1', // Dịch vụ phải ép về false
                'status' => 'active',
            ])
            ->assertRedirect();

        $serviceProduct = Product::query()->firstOrFail();
        $this->assertFalse($serviceProduct->track_inventory);

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post("/products/{$serviceProduct->id}/conversions", [
                'unit_id' => $unitThung->id,
                'conversion_factor' => 12,
                'sale_price_override' => 22000000,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->getJson('/api/v1/products/search?q=bao tri')
            ->assertOk()
            ->assertJsonPath('items.0.name', 'Dịch vụ bảo trì định kỳ');
    }

    public function test_price_resolution_applies_priority_and_lowest_price_tiebreaker_and_floor_check(): void
    {
        $this->seed([FoundationSeeder::class, CrmCoreSeeder::class, ProductPricingSeeder::class]);
        $admin = User::query()->firstOrFail();
        $unit = ProductUnit::query()->where('code', 'CHIEC')->firstOrFail();
        $vipGroup = CustomerGroup::query()->where('code', 'VIP')->firstOrFail();

        $customer = Customer::query()->create([
            'code' => 'KH-000100',
            'name' => 'Công Ty VIP',
            'entity_kind' => 'organization',
            'customer_group_id' => $vipGroup->id,
            'status' => 'active',
            'credit_limit' => 0,
            'debt_days' => 0,
        ]);

        $product = Product::query()->create([
            'code' => 'SP-000001',
            'sku' => 'SENSOR-A1',
            'name' => 'Cảm biến công nghiệp A1',
            'product_type' => 'goods',
            'base_unit_id' => $unit->id,
            'sale_price' => 1000000,
            'floor_price' => 850000,
            'tax_rate' => 10,
            'tax_type' => 'taxable',
            'status' => 'active',
        ]);

        // Chính sách 1: ưu tiên 20, giá 950.000
        $p1 = PricePolicy::query()->create(['code' => 'CSG-0001', 'name' => 'Giá chuẩn', 'priority' => 20, 'currency_code' => 'VND', 'target_scope' => 'all', 'status' => 'active']);
        PricePolicyItem::query()->create(['price_policy_id' => $p1->id, 'product_id' => $product->id, 'min_quantity' => 1, 'unit_price' => 950000]);

        // Chính sách 2: ưu tiên 10 (cao hơn), giá 900.000
        $p2 = PricePolicy::query()->create(['code' => 'CSG-0002', 'name' => 'Giá VIP A', 'priority' => 10, 'currency_code' => 'VND', 'target_scope' => 'customer_group', 'target_id' => $vipGroup->id, 'status' => 'active']);
        PricePolicyItem::query()->create(['price_policy_id' => $p2->id, 'product_id' => $product->id, 'min_quantity' => 1, 'unit_price' => 900000]);

        // Chính sách 3: cùng ưu tiên 10 nhưng giá thấp hơn (800.000 < floor 850.000) khi mua >= 10
        $p3 = PricePolicy::query()->create(['code' => 'CSG-0003', 'name' => 'Giá VIP SL lớn', 'priority' => 10, 'currency_code' => 'VND', 'target_scope' => 'customer_group', 'target_id' => $vipGroup->id, 'status' => 'active']);
        PricePolicyItem::query()->create(['price_policy_id' => $p3->id, 'product_id' => $product->id, 'min_quantity' => 10, 'unit_price' => 800000]);

        $resolver = app(PriceResolutionService::class);

        // SL = 5 -> thắng CSG-0002 (900.000, trên giá sàn)
        $res5 = $resolver->resolve($product, $customer, '5');
        $this->assertSame('900000.00', $res5['unit_price']);
        $this->assertSame('CSG-0002', $res5['applied_policy_code']);
        $this->assertFalse($res5['below_floor_price']);

        // SL = 10 -> cùng priority 10 nên chọn giá thấp hơn CSG-0003 (800.000, cảnh báo dưới giá sàn)
        $res10 = $resolver->resolve($product, $customer, '10');
        $this->assertSame('800000.00', $res10['unit_price']);
        $this->assertSame('CSG-0003', $res10['applied_policy_code']);
        $this->assertTrue($res10['below_floor_price']);

        // Kiểm tra API resolve & render views
        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->getJson("/api/v1/price-policies/resolve?product_id={$product->id}&customer_id={$customer->id}&quantity=10")
            ->assertOk()
            ->assertJsonPath('unit_price', '800000.00')
            ->assertJsonPath('below_floor_price', true);

        $this->actingAs($admin)->withSession(['two_factor_passed' => true])->get('/products')->assertOk();
        $this->actingAs($admin)->withSession(['two_factor_passed' => true])->get('/price-policies')->assertOk();
        $this->actingAs($admin)->withSession(['two_factor_passed' => true])->get('/promotions')->assertOk();
    }

    public function test_promotion_evaluation_respects_threshold_and_max_discount_cap(): void
    {
        $this->seed([FoundationSeeder::class, CrmCoreSeeder::class, ProductPricingSeeder::class]);
        $unit = ProductUnit::query()->where('code', 'CHIEC')->firstOrFail();

        $gift = Product::query()->create([
            'code' => 'SP-000002',
            'sku' => 'GIFT-01',
            'name' => 'Phụ kiện tặng kèm',
            'product_type' => 'goods',
            'base_unit_id' => $unit->id,
            'sale_price' => 100000,
            'status' => 'active',
        ]);

        $promo = Promotion::query()->create([
            'code' => 'KM-0001',
            'name' => 'Giảm 10% tối đa 500k + tặng phụ kiện',
            'promo_type' => 'order_threshold',
            'priority' => 10,
            'max_discount_amount' => 500000,
            'status' => 'active',
        ]);

        PromotionRule::query()->create([
            'promotion_id' => $promo->id,
            'min_order_amount' => 5000000,
            'discount_type' => 'percent',
            'discount_value' => 10,
            'gift_product_id' => $gift->id,
            'gift_qty' => 2,
        ]);

        $evaluator = app(PromotionEvaluationService::class);

        $this->assertSame([], $evaluator->evaluate('3000000'));

        $matched = $evaluator->evaluate('10000000');
        $this->assertCount(1, $matched);
        $this->assertSame('500000.00', $matched[0]['discount_amount']); // Cap 500k thay vì 1tr
        $this->assertSame($gift->id, $matched[0]['gifts'][0]['product_id']);
    }
}
