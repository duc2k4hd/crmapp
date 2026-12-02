<?php

namespace Tests\Unit;

use App\Support\AppFormatter;
use Tests\TestCase;

class AppFormatterTest extends TestCase
{
    public function test_formats_vnd_money_without_float_precision_loss(): void
    {
        $this->assertSame('0 ₫', AppFormatter::money(0));
        $this->assertSame('1.000.000 ₫', AppFormatter::money('1000000'));
        $this->assertSame('9.900.000 ₫', AppFormatter::money('9900000.00'));
        $this->assertSame('-1.800.000 ₫', AppFormatter::money('-1800000'));
        $this->assertSame('99.999.999.999.999 ₫', AppFormatter::money('99999999999999'));
    }

    public function test_formats_utc_timestamp_to_ho_chi_minh_timezone(): void
    {
        $utc = '2026-12-02 02:30:00';

        $this->assertSame('02/12/2026', AppFormatter::date($utc));
        $this->assertSame('09:30', AppFormatter::time($utc));
        $this->assertSame('02/12/2026 09:30', AppFormatter::datetime($utc));
    }

    public function test_normalizes_phone_email_and_vietnamese_search_text(): void
    {
        $this->assertSame('0901234567', AppFormatter::normalizePhone('+84 901 234 567'));
        $this->assertSame('0901234567', AppFormatter::normalizePhone('84-901-234-567'));
        $this->assertSame('admin@crmapp.id.vn', AppFormatter::normalizeEmail('  ADMIN@CrmApp.id.vn '));
        $this->assertSame('cong ty tnhh an phat', AppFormatter::toAsciiSearchText('Công Ty TNHH An Phát'));
    }
}
