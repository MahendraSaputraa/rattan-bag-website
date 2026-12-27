<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Filament\Widgets\VisitStatsOverview;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClientRevisionTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0.0.0 Safari/537.36';

    public function test_header_uses_logo_image_while_brand_text_remains_elsewhere(): void
    {
        $response = $this->get('/id');

        $response->assertOk()
            ->assertSee('images/brand/logo.png', false)
            ->assertSee('BaliBeli Handycraft');
    }

    public function test_hero_title_splits_into_two_lines_in_id_and_en(): void
    {
        $this->get('/id')
            ->assertOk()
            ->assertSee('<span class="block">Dianyam tangan,</span>', false)
            ->assertSee('<span class="block">dari Bali.</span>', false);

        $this->get('/en')
            ->assertOk()
            ->assertSee('<span class="block">Handwoven,</span>', false)
            ->assertSee('<span class="block">from Bali.</span>', false);
    }

    public function test_wholesale_label_replaces_kemitraan_reseller_in_id_and_en(): void
    {
        $this->get('/id')
            ->assertOk()
            ->assertSee('Wholesale')
            ->assertDontSee('Kemitraan Reseller');

        $this->get('/id/wholesale')
            ->assertOk()
            ->assertSee('Wholesale')
            ->assertDontSee('Kemitraan Reseller');

        $this->get('/en')
            ->assertOk()
            ->assertSee('Wholesale')
            ->assertDontSee('Reseller Partnership');

        $this->get('/en/wholesale')
            ->assertOk()
            ->assertSee('Wholesale')
            ->assertDontSee('Reseller Partnership');
    }

    public function test_out_of_stock_product_shows_strikethrough_price_and_red_label(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->outOfStock()->create([
            'category_id' => $category->id,
            'slug' => 'tas-habis-uji',
            'name_id' => 'Tas Habis Uji',
            'name_en' => 'Test Out Of Stock Bag',
            'price' => 210000,
        ]);

        $this->get('/id/produk')
            ->assertOk()
            ->assertSee('line-through', false)
            ->assertSee('text-red-600', false)
            ->assertSee('Habis');

        $this->get('/id/produk/'.$product->slug)
            ->assertOk()
            ->assertSee('line-through', false)
            ->assertSee('text-red-600', false)
            ->assertSee('Habis');

        $this->get('/en/produk/'.$product->slug)
            ->assertOk()
            ->assertSee('line-through', false)
            ->assertSee('text-red-600', false)
            ->assertSee('Out of Stock');
    }

    public function test_visit_duration_formatting_and_anomaly_prevention(): void
    {
        app()->setLocale('id');
        $this->assertSame('4 detik', Visit::formatDuration(4));
        $this->assertSame('2 menit 5 detik', Visit::formatDuration(125));
        $this->assertSame('1 jam 5 menit', Visit::formatDuration(3900));

        app()->setLocale('en');
        $this->assertSame('4 sec', Visit::formatDuration(4));
        $this->assertSame('2 min 5 sec', Visit::formatDuration(125));

        // Prefetch and AI bot visits should not be recorded
        $this->get('/id', [
            'User-Agent' => self::BROWSER_UA,
            'Sec-Purpose' => 'prefetch',
        ])->assertOk();

        $this->get('/id', [
            'User-Agent' => 'GPTBot/1.0',
        ])->assertOk();

        $this->assertDatabaseCount('visits', 0);

        // Cookieless repeated hits from same IP + UA within timeout should reuse the same visit
        $this->get('/id', [
            'User-Agent' => self::BROWSER_UA,
        ])->assertOk();

        $this->flushSession();
        $this->get('/id/produk', [
            'User-Agent' => self::BROWSER_UA,
        ])->assertOk();

        $this->assertDatabaseCount('visits', 1);
        $visit = Visit::query()->firstOrFail();
        $this->assertSame(2, $visit->page_count);
        $this->assertFalse($visit->is_verified);

        // Browser ping verifies the visit
        $this->post('/visit/ping')->assertNoContent();
        $this->assertTrue($visit->fresh()->is_verified);

        // Admin browsing public pages should not create a new visit
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->get('/id', [
                'User-Agent' => self::BROWSER_UA,
            ])
            ->assertOk();

        $this->assertDatabaseCount('visits', 1);
        $this->assertSame(2, Visit::query()->firstOrFail()->page_count);

        // Dashboard widget formats duration in Indonesian
        Visit::query()->firstOrFail()->update(['duration_seconds' => 4]);
        Livewire::test(VisitStatsOverview::class)
            ->assertSee('4 detik')
            ->assertDontSee('4d');
    }

    public function test_admin_can_manage_kode_barang_and_public_displays_it_beside_product_name(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::factory()->create();
        $this->actingAs($admin);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'category_id' => $category->id,
                'code' => 'BBH-999',
                'price' => 250000,
                'stock' => 5,
                'is_active' => true,
                'name_id' => 'Tas Kode Uji',
                'slug' => 'tas-kode-uji',
                'description_id' => 'Deskripsi tas kode uji.',
                'cultural_narrative_id' => 'Narasi budaya tas kode uji.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('products', [
            'slug' => 'tas-kode-uji',
            'code' => 'BBH-999',
        ]);

        Livewire::test(ListProducts::class)
            ->assertSee('Kode Barang')
            ->assertSee('BBH-999');

        auth()->logout();

        $this->get('/id')
            ->assertOk()
            ->assertSee('Tas Kode Uji')
            ->assertSee('BBH-999');

        $this->get('/id/produk?search=BBH-999')
            ->assertOk()
            ->assertSee('Tas Kode Uji')
            ->assertSee('BBH-999');

        $this->get('/id/produk/tas-kode-uji')
            ->assertOk()
            ->assertSee('Tas Kode Uji (BBH-999)')
            ->assertSee('BBH-999');

        $this->get('/id/wholesale')
            ->assertOk()
            ->assertSee('Tas Kode Uji')
            ->assertSee('(BBH-999)');
    }
}
