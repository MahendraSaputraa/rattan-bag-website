<?php

namespace Tests\Unit;

use App\Models\Setting;
use App\Services\ResellerPriceCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ResellerPriceCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_boundary_quantities_19_20_and_21_calculate_correctly(): void
    {
        Setting::setValue('reseller_min_qty', '20');
        Setting::setValue('reseller_discount_percent', '15');

        $calculator = new ResellerPriceCalculator;

        $q19 = $calculator->calculate(100000, 19);
        $this->assertFalse($q19['is_reseller_tier']);
        $this->assertSame(1900000, $q19['total_estimate']);
        $this->assertSame(0, $q19['discount_amount']);

        $q20 = $calculator->calculate(100000, 20);
        $this->assertFalse($q20['is_reseller_tier']);
        $this->assertSame(2000000, $q20['total_estimate']);
        $this->assertSame(0, $q20['discount_amount']);

        $q21 = $calculator->calculate(100000, 21);
        $this->assertTrue($q21['is_reseller_tier']);
        $this->assertSame(2100000, $q21['normal_subtotal']);
        $this->assertSame(315000, $q21['discount_amount']);
        $this->assertSame(1785000, $q21['total_estimate']);
    }

    public function test_calculator_reads_updated_settings_dynamically(): void
    {
        Setting::setValue('reseller_min_qty', '15');
        Setting::setValue('reseller_discount_percent', '10');

        $calculator = new ResellerPriceCalculator;
        $result = $calculator->calculate(200000, 16);

        $this->assertTrue($result['is_reseller_tier']);
        $this->assertSame(2880000, $result['total_estimate']);
    }

    public function test_calculator_rejects_non_positive_quantity(): void
    {
        $calculator = new ResellerPriceCalculator;

        $this->expectException(InvalidArgumentException::class);
        $calculator->calculate(100000, 0);
    }
}
