<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3PublicCatalogAndBilingualTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_displays_at_most_six_latest_active_products(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(8)->create(['category_id' => $category->id, 'is_active' => true]);
        Product::factory()->create(['category_id' => $category->id, 'is_active' => false, 'name_id' => 'Produk Tersembunyi']);

        $response = $this->get('/id');

        $response->assertOk();
        $response->assertDontSee('Produk Tersembunyi');
        $response->assertViewHas('latestProducts', fn ($products) => $products->count() === 6);
    }

    public function test_locale_switching_persists_in_session_and_translates_ui(): void
    {
        $this->get('/en/produk')
            ->assertOk()
            ->assertSee('Products')
            ->assertSee('All Categories');

        $this->get('/')->assertRedirect('/en');
    }

    public function test_catalog_supports_search_category_filter_and_out_of_stock_label(): void
    {
        $roundCat = Category::factory()->create(['slug' => 'tas-bulat', 'name_id' => 'Tas Bulat', 'name_en' => 'Round Bags']);
        $clutchCat = Category::factory()->create(['slug' => 'clutch', 'name_id' => 'Clutch', 'name_en' => 'Clutches']);

        Product::factory()->create([
            'category_id' => $roundCat->id,
            'name_id' => 'Tas Ata Bulat Klasik',
            'name_en' => 'Classic Round Ata Bag',
            'stock' => 0,
        ]);

        Product::factory()->create([
            'category_id' => $clutchCat->id,
            'name_id' => 'Clutch Rotan Pipih',
            'name_en' => 'Flat Rattan Clutch',
            'stock' => 4,
        ]);

        $this->get('/id/produk?search=Bulat&category=tas-bulat')
            ->assertOk()
            ->assertSee('Tas Ata Bulat Klasik')
            ->assertSee('Habis')
            ->assertDontSee('Clutch Rotan Pipih');

        $this->get('/en/produk?search=Classic')
            ->assertOk()
            ->assertSee('Classic Round Ata Bag')
            ->assertSee('Out of Stock');
    }

    public function test_product_detail_shows_fallback_indonesian_and_bilingual_whatsapp_link(): void
    {
        Setting::setValue('whatsapp_number', '6281238409120');

        $category = Category::factory()->create(['name_id' => 'Tas Tangan', 'name_en' => 'Handbags']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'slug' => 'tas-rotan-unik',
            'name_id' => 'Tas Rotan Unik',
            'name_en' => null,
            'description_id' => 'Deskripsi unik Indonesia.',
            'description_en' => null,
            'cultural_narrative_id' => 'Cerita budaya unik Indonesia.',
            'cultural_narrative_en' => null,
            'stock' => 3,
        ]);

        $this->get('/id/produk/tas-rotan-unik')
            ->assertOk()
            ->assertSee('Tas Rotan Unik')
            ->assertSee(route('whatsapp.order', ['locale' => 'id', 'product' => 'tas-rotan-unik']));

        // Legacy GET route redirects back to product detail without recording an order
        $this->get('/id/pesan/tas-rotan-unik')
            ->assertRedirect(route('products.show', ['locale' => 'id', 'product' => 'tas-rotan-unik']));
        $this->assertDatabaseCount('whatsapp_orders', 0);

        $this->post('/id/pesan/tas-rotan-unik')
            ->assertRedirect('https://wa.me/6281238409120?text='.rawurlencode('Halo BaliBeli Handycraft, saya ingin memesan / menanyakan ketersediaan produk "Tas Rotan Unik".'));

        $this->get('/en/produk/tas-rotan-unik')
            ->assertOk()
            ->assertSee('Tas Rotan Unik')
            ->assertSee('Deskripsi unik Indonesia.')
            ->assertSee(route('whatsapp.order', ['locale' => 'en', 'product' => 'tas-rotan-unik']));

        $this->post('/en/pesan/tas-rotan-unik')
            ->assertRedirect('https://wa.me/6281238409120?text='.rawurlencode('Hello BaliBeli Handycraft, I would like to order / ask about the availability of "Tas Rotan Unik".'));
    }

    public function test_about_contact_and_privacy_pages_render_in_both_languages(): void
    {
        $this->get('/id/tentang-kami')->assertOk()->assertSee('Dari tangan pengrajin Bali');
        $this->get('/en/tentang-kami')->assertOk()->assertSee('From Balinese artisan hands');

        $this->get('/id/kontak')->assertOk()->assertSee('Chat via WhatsApp');
        $this->get('/en/kontak')->assertOk()->assertSee('Let’s talk');

        $this->get('/id/kebijakan-privasi')->assertOk()->assertSee('Kebijakan Privasi')->assertSee('UU No. 27 Tahun 2022');
        $this->get('/en/kebijakan-privasi')->assertOk()->assertSee('Privacy Policy');
    }
}
