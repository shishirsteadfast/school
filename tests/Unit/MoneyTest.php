<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase as BaseTestCase;

class MoneyTest extends BaseTestCase
{
    public function test_decimal_arithmetic_avoids_float_errors(): void
    {
        $this->assertSame('0.30', Money::add('0.10', '0.20'));
        $this->assertSame('375.00', Money::percentage('1500.00', '25'));
        $this->assertSame('33.33', Money::div('100.00', '3'));
        $this->assertSame('66.67', Money::div('200.00', '3'));
        $this->assertSame('10.01', Money::roundHalfUp('10.005'));
        $this->assertSame('1125.00', Money::sub('1500.00', '375.00'));
        $this->assertSame(1, Money::compare('500.01', '500.00'));
    }
}
