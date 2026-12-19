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

    public function test_boundary_quantities_9_10_and_20_calculate_correctly(): void
    {
        Setting::setValue('reseller_min_qty', '10');
        Setting::setValue('reseller_discount_percent', '20');

        $calculator = new ResellerPriceCalculator;

        $q9 = $calculator->calculate(100000, 9);
        $this->assertFalse($q9['is_reseller_tier']);
        $this->assertSame(900000, $q9['total_estimate']);
        $this->assertSame(0, $q9['discount_amount']);

        $q10 = $calculator->calculate(100000, 10);
        $this->assertTrue($q10['is_reseller_tier']);
        $this->assertSame(1000000, $q10['normal_subtotal']);
        $this->assertSame(200000, $q10['discount_amount']);
        $this->assertSame(800000, $q10['total_estimate']);
    }

    public function test_calculate_multiple_supports_mixed_models_and_combined_threshold(): void
    {
        Setting::setValue('reseller_min_qty', '10');
        Setting::setValue('reseller_discount_percent', '20');

        $calculator = new ResellerPriceCalculator;

        $below = $calculator->calculateMultiple([
            ['product_id' => 1, 'product_name' => 'Model A', 'unit_price' => 100000, 'quantity' => 5],
            ['product_id' => 2, 'product_name' => 'Model B', 'unit_price' => 200000, 'quantity' => 4],
        ]);
        $this->assertFalse($below['is_reseller_tier']);
        $this->assertSame(9, $below['total_quantity']);
        $this->assertSame(1, $below['remaining_for_wholesale']);
        $this->assertSame(1300000, $below['total_estimate']);
        $this->assertSame(0, $below['discount_amount']);

        $atThreshold = $calculator->calculateMultiple([
            ['product_id' => 1, 'product_name' => 'Model A', 'unit_price' => 100000, 'quantity' => 6],
            ['product_id' => 2, 'product_name' => 'Model B', 'unit_price' => 200000, 'quantity' => 4],
        ]);
        $this->assertTrue($atThreshold['is_reseller_tier']);
        $this->assertSame(10, $atThreshold['total_quantity']);
        $this->assertSame(0, $atThreshold['remaining_for_wholesale']);
        $this->assertSame(1400000, $atThreshold['normal_subtotal']);
        $this->assertSame(280000, $atThreshold['discount_amount']);
        $this->assertSame(1120000, $atThreshold['total_estimate']);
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
