<?php

namespace Tests\Unit;

use App\Domains\Sales\Services\OpportunityForecastService;
use Tests\TestCase;

class OpportunityForecastServiceTest extends TestCase
{
    public function test_calculates_weighted_forecast_precisely_with_bcmath(): void
    {
        $service = new OpportunityForecastService;

        $this->assertSame('60000000.00', $service->calculateWeightedValue('100000000', '60'));
        $this->assertSame('0.00', $service->calculateWeightedValue('100000000', '0'));
        $this->assertSame('3333330.00', $service->calculateWeightedValue('10000000', '33.3333'));
        $this->assertSame('33331.67', $service->calculateWeightedValue('100005', '33.33'));
        $this->assertSame('100000000.00', $service->calculateWeightedValue('100000000', '100'));
    }
}
