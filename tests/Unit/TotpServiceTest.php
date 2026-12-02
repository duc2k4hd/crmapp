<?php

namespace Tests\Unit;

use App\Domains\Auth\Services\TotpService;
use Tests\TestCase;

class TotpServiceTest extends TestCase
{
    public function test_generates_and_verifies_totp_codes_within_window(): void
    {
        $service = new TotpService;
        $secret = $service->generateSecret();

        $this->assertSame(32, strlen($secret));

        $timestamp = 1796179200;
        $slice = (int) floor($timestamp / 30);
        $code = $service->calculateCode($secret, $slice);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertTrue($service->verifyCode($secret, $code, $timestamp));
        $this->assertTrue($service->verifyCode($secret, $code, $timestamp + 29));
        $this->assertFalse($service->verifyCode($secret, '000000', $timestamp) && $code !== '000000');

        $uri = $service->getProvisioningUri('admin@crmapp.id.vn', $secret);
        $this->assertStringStartsWith('otpauth://totp/', $uri);
        $this->assertStringContainsString("secret={$secret}", $uri);
    }
}
