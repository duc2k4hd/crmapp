<?php

namespace Tests\Unit;

use App\Domains\Pricing\Services\PricingEngine;
use Tests\TestCase;

class PricingEngineTest extends TestCase
{
    public function test_calculates_e2e_scenario_tax_exclusive_accurately(): void
    {
        $engine = new PricingEngine;

        $result = $engine->calculate([
            [
                'quantity' => '10',
                'unit_price' => '1000000',
                'discount_type' => 'percent',
                'discount_value' => '10',
                'tax_rate' => '10',
                'tax_type' => 'taxable',
            ],
        ], ['tax_inclusive' => false, 'decimal_places' => 0]);

        $this->assertSame('v1', $result['calculation_version']);
        $this->assertSame('10000000', $result['subtotal']);
        $this->assertSame('1000000', $result['discount_total']);
        $this->assertSame('9000000', $result['pre_tax_total']);
        $this->assertSame('900000', $result['tax_total']);
        $this->assertSame('9900000', $result['grand_total']);
    }

    public function test_allocates_order_discount_with_largest_remainder_exact_to_1_dong(): void
    {
        $engine = new PricingEngine;

        $result = $engine->calculate([
            ['quantity' => '1', 'unit_price' => '10000', 'tax_rate' => '10', 'tax_type' => 'taxable'],
            ['quantity' => '1', 'unit_price' => '10000', 'tax_rate' => '10', 'tax_type' => 'taxable'],
            ['quantity' => '1', 'unit_price' => '10000', 'tax_rate' => '10', 'tax_type' => 'taxable'],
        ], [
            'tax_inclusive' => false,
            'order_discount_type' => 'fixed',
            'order_discount_value' => '1000',
            'decimal_places' => 0,
        ]);

        $allocatedSum = '0';
        foreach ($result['lines'] as $line) {
            $allocatedSum = bcadd($allocatedSum, $line['allocated_order_discount'], 0);
        }

        $this->assertSame('1000', $allocatedSum);
        $this->assertSame('1000', $result['order_discount_total']);
        $this->assertSame('29000', $result['pre_tax_total']);
    }

    public function test_handles_tax_inclusive_mixed_vat_exempt_gift_shipping_and_floor_price(): void
    {
        $engine = new PricingEngine;

        $result = $engine->calculate([
            [
                'quantity' => '1',
                'unit_price' => '1100000',
                'tax_rate' => '10',
                'tax_type' => 'taxable',
                'floor_price' => '1200000', // Dưới giá sàn
            ],
            [
                'quantity' => '2.5',
                'unit_price' => '200000',
                'tax_rate' => '10',
                'tax_type' => 'exempt', // Không chịu thuế
            ],
            [
                'quantity' => '1',
                'unit_price' => '500000',
                'tax_rate' => '10',
                'is_gift' => true, // Hàng tặng = 0
            ],
        ], [
            'tax_inclusive' => true,
            'shipping_fee' => '50000',
            'decimal_places' => 0,
        ]);

        $this->assertTrue($result['has_below_floor_price']);
        $this->assertSame('1000000', $result['lines'][0]['line_pre_tax']);
        $this->assertSame('100000', $result['lines'][0]['line_tax']);
        $this->assertSame('1100000', $result['lines'][0]['line_total']);

        $this->assertSame('500000', $result['lines'][1]['line_pre_tax']);
        $this->assertSame('0', $result['lines'][1]['line_tax']);

        $this->assertSame('0', $result['lines'][2]['line_total']);

        $this->assertSame('1500000', $result['pre_tax_total']);
        $this->assertSame('100000', $result['tax_total']);
        $this->assertSame('50000', $result['shipping_fee']);
        $this->assertSame('1650000', $result['grand_total']);
    }

    public function test_handles_large_currency_amounts_and_decimal_usd_without_precision_loss(): void
    {
        $engine = new PricingEngine;

        $vnd = $engine->calculate([
            ['quantity' => '10000', 'unit_price' => '12345678', 'tax_rate' => '8', 'tax_type' => 'taxable'],
        ], ['decimal_places' => 0]);

        $this->assertSame('123456780000', $vnd['subtotal']);
        $this->assertSame('9876542400', $vnd['tax_total']);
        $this->assertSame('133333322400', $vnd['grand_total']);

        $usd = $engine->calculate([
            ['quantity' => '1.5', 'unit_price' => '99.99', 'discount_type' => 'fixed', 'discount_value' => '10.00', 'tax_rate' => '10', 'tax_type' => 'taxable'],
        ], ['decimal_places' => 2]);

        $this->assertSame('149.99', $usd['subtotal']);
        $this->assertSame('139.99', $usd['pre_tax_total']);
        $this->assertSame('14.00', $usd['tax_total']);
        $this->assertSame('153.99', $usd['grand_total']);
    }
}
