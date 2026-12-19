<?php

namespace Tests\Feature;

use App\Livewire\ResellerCalculator;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Phase4ResellerCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_wholesale_page_embeds_reseller_calculator_and_disclaimer(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Tas Ata Bulat Klasik',
            'price' => 185000,
        ]);

        $this->get('/id/wholesale')
            ->assertOk()
            ->assertSeeLivewire(ResellerCalculator::class)
            ->assertSee('Ini hanya estimasi. Harga final, ketersediaan stok, dan ongkos kirim disepakati langsung lewat WhatsApp.');
    }

    public function test_livewire_calculator_rejects_zero_negative_decimal_and_non_numeric_inputs(): void
    {
        Setting::setValue('reseller_min_qty', '10');
        Setting::setValue('reseller_discount_percent', '20');

        $product = Product::factory()->create(['price' => 200000]);

        foreach (['0', '-5', '10.5', 'abc', ''] as $invalidQty) {
            Livewire::test(ResellerCalculator::class)
                ->set('items.0.product_id', $product->id)
                ->set('items.0.quantity', $invalidQty)
                ->assertHasErrors(['items.0.quantity'])
                ->assertSet('estimate', null);
        }
    }

    public function test_livewire_calculator_computes_reseller_tier_and_whatsapp_link_in_english(): void
    {
        Setting::setValue('reseller_min_qty', '20');
        Setting::setValue('reseller_discount_percent', '15');
        Setting::setValue('whatsapp_number', '6281238409120');

        $product = Product::factory()->create([
            'name_id' => 'Tas Rotan Bali',
            'name_en' => 'Balinese Rattan Bag',
            'price' => 100000,
        ]);

        app()->setLocale('en');

        Livewire::test(ResellerCalculator::class)
            ->set('items.0.product_id', $product->id)
            ->set('items.0.quantity', '20')
            ->assertHasNoErrors()
            ->assertSet('estimate.is_reseller_tier', true)
            ->assertSet('estimate.total_estimate', 1700000)
            ->assertSee('Wholesale Price (15% off)')
            ->assertSee('Rp 1.700.000')
            ->assertSee('https://wa.me/6281238409120?text=');
    }

    public function test_livewire_calculator_supports_adding_removing_and_mixing_multiple_products(): void
    {
        Setting::setValue('reseller_min_qty', '10');
        Setting::setValue('reseller_discount_percent', '20');
        Setting::setValue('whatsapp_number', '6281238409120');

        $productA = Product::factory()->create([
            'name_id' => 'Alpha Bag',
            'code' => 'BBH-001',
            'price' => 100000,
        ]);
        $productB = Product::factory()->create([
            'name_id' => 'Beta Bag',
            'code' => 'BBH-002',
            'price' => 200000,
        ]);

        $component = Livewire::test(ResellerCalculator::class)
            ->set('items.0.product_id', $productA->id)
            ->set('items.0.quantity', '6')
            ->call('addItem')
            ->assertCount('items', 2)
            ->set('items.1.product_id', $productB->id)
            ->set('items.1.quantity', '4')
            ->assertHasNoErrors()
            ->assertSet('estimate.is_reseller_tier', true)
            ->assertSet('estimate.total_quantity', 10)
            ->assertSet('estimate.total_estimate', 1120000)
            ->assertSee('Alpha Bag (BBH-001)')
            ->assertSee('Beta Bag (BBH-002)');

        // Duplicate product selection is rejected
        $component->set('items.1.product_id', $productA->id)
            ->assertHasErrors(['items.1.product_id']);

        // Removing second item works and keeps at least 1 row
        $component->call('removeItem', 1)
            ->assertCount('items', 1)
            ->assertSet('estimate.is_reseller_tier', false)
            ->assertSet('estimate.remaining_for_wholesale', 4);
    }
}
