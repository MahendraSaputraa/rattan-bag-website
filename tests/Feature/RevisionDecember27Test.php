<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageStoreSettings;
use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Filament\Widgets\VisitStatsOverview;
use App\Livewire\Admin\WhatsappOrderConfirmationModal;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visit;
use App\Models\WhatsappOrder;
use App\Support\UserAgentParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class RevisionDecember27Test extends TestCase
{
    use RefreshDatabase;

    private const BROWSER_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0.0.0 Safari/537.36';

    public function test_item_1_contact_page_does_not_show_sunday_holiday_closed_note_in_id_or_en(): void
    {
        Setting::setValue('store_hours_id', 'Selalu Buka');
        Setting::setValue('store_hours_en', 'Always Open');

        $this->get('/id/kontak')
            ->assertOk()
            ->assertSee('Selalu Buka')
            ->assertDontSee('Hari Minggu & libur nasional tutup.')
            ->assertDontSee('ui.contact.hours_note');

        $this->get('/en/kontak')
            ->assertOk()
            ->assertSee('Always Open')
            ->assertDontSee('Closed on Sundays & public holidays.')
            ->assertDontSee('ui.contact.hours_note');
    }

    public function test_item_3_privacy_policy_includes_order_data_retention_and_fixes_typo_without_auto_delete_claim(): void
    {
        Setting::setValue('visit_retention_days', '1095');
        Setting::setValue('order_retention_days', '1825');

        $this->get('/id/kebijakan-privasi')
            ->assertOk()
            ->assertSee('menjelajahi')
            ->assertDontSee('menjelahi')
            ->assertSee('Saat Anda menekan tombol pemesanan, sistem juga mencatat produk, jumlah, estimasi total, bahasa, dan waktu klik, tanpa nama atau nomor telepon Anda.')
            ->assertSee('Data pesanan disimpan selama 1.825 hari (5 tahun) sejak tombol pemesanan ditekan, mengacu pada Pasal 25 Peraturan Pemerintah Nomor 80 Tahun 2019.')
            ->assertDontSee('data pesanan dihapus secara otomatis');

        $this->get('/en/kebijakan-privasi')
            ->assertOk()
            ->assertSee('When you press the order button, the system also records the product, quantity, estimated total, language, and click time, without your name or phone number.')
            ->assertSee('Order records are retained for 1,825 days (5 years) from the time the order button is pressed, in accordance with Article 25 of Government Regulation No. 80 of 2019.');
    }

    public function test_item_4_order_retention_days_defaults_to_1825_and_migration_preserves_custom_value(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(ManageStoreSettings::class)
            ->assertSet('data.order_retention_days', 1825)
            ->assertSee('Batas lama penyimpanan data pesanan WhatsApp dalam hari. Bawaan 1.825 hari (5 tahun).');

        Setting::setValue('order_retention_days', '730');
        $migration = require database_path('migrations/2026_12_27_000001_update_order_retention_days_default_to_1825.php');
        $migration->up();

        $this->assertSame('1825', Setting::getValue('order_retention_days'));

        Setting::setValue('order_retention_days', '900');
        $migration->up();

        $this->assertSame('900', Setting::getValue('order_retention_days'));
    }

    public function test_item_6_homepage_hides_favorites_when_empty_and_displays_ordered_active_favorites_above_latest(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Tas Terbaru Biasa',
            'is_active' => true,
            'is_favorite' => false,
        ]);

        // Hidden when no favorites exist
        $this->get('/id')
            ->assertOk()
            ->assertDontSee('Produk Favorit')
            ->assertSee('Produk Terbaru');

        $this->get('/en')
            ->assertOk()
            ->assertDontSee('Favorite Products')
            ->assertSee('Latest Products');

        // Create 6 active favorites (one out of stock, one with null order) + 1 inactive favorite
        $fav2 = Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Favorit Urut Dua',
            'name_en' => 'Favorite Order Two',
            'is_active' => true,
            'is_favorite' => true,
            'favorite_order' => 2,
            'stock' => 0,
        ]);
        $fav1 = Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Favorit Urut Satu',
            'name_en' => 'Favorite Order One',
            'is_active' => true,
            'is_favorite' => true,
            'favorite_order' => 1,
            'stock' => 5,
        ]);
        $favNull = Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Favorit Tanpa Urutan',
            'name_en' => 'Favorite Unordered',
            'is_active' => true,
            'is_favorite' => true,
            'favorite_order' => null,
            'stock' => 3,
        ]);
        Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Favorit Nonaktif',
            'is_active' => false,
            'is_favorite' => true,
            'favorite_order' => 0,
        ]);

        $idHtml = $this->get('/id')->assertOk()->getContent();
        $posFavHeading = strpos($idHtml, 'Produk Favorit');
        $posLatestHeading = strpos($idHtml, 'Produk Terbaru');
        $posFav1 = strpos($idHtml, 'Favorit Urut Satu');
        $posFav2 = strpos($idHtml, 'Favorit Urut Dua');
        $posFavNull = strpos($idHtml, 'Favorit Tanpa Urutan');

        $this->assertNotFalse($posFavHeading);
        $this->assertNotFalse($posLatestHeading);
        $this->assertTrue($posFavHeading < $posLatestHeading);
        $this->assertTrue($posFav1 < $posFav2 && $posFav2 < $posFavNull);
        $this->assertStringContainsString('Habis', $idHtml);
        $this->assertStringNotContainsString('Favorit Nonaktif', $idHtml);

        $this->get('/en')
            ->assertOk()
            ->assertSee('Favorite Products')
            ->assertSee('Favorite Order One')
            ->assertSee('Out of Stock');
    }

    public function test_item_6_admin_enforces_max_6_favorites_in_form_and_table_toggle(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::factory()->create();

        $favorites = Product::factory()->count(6)->create([
            'category_id' => $category->id,
            'is_favorite' => true,
        ]);
        $extraProduct = Product::factory()->create([
            'category_id' => $category->id,
            'is_favorite' => false,
        ]);

        $this->actingAs($admin);

        // Editing an existing favorite should succeed without hitting the limit
        Livewire::test(EditProduct::class, ['record' => $favorites->first()->getKey()])
            ->fillForm([
                'is_favorite' => true,
                'favorite_order' => 1,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(1, $favorites->first()->fresh()->favorite_order);

        // Creating a 7th favorite via form should fail validation
        Livewire::test(CreateProduct::class)
            ->fillForm([
                'category_id' => $category->id,
                'price' => 150000,
                'stock' => 5,
                'is_active' => true,
                'is_favorite' => true,
                'name_id' => 'Favorit Ketujuh',
                'slug' => 'favorit-ketujuh',
                'description_id' => 'Deskripsi.',
                'cultural_narrative_id' => 'Narasi.',
            ])
            ->call('create')
            ->assertHasFormErrors(['is_favorite']);

        // Enabling 7th favorite via table ToggleColumn should be blocked
        Livewire::test(ListProducts::class)
            ->call('updateTableColumnState', 'is_favorite', (string) $extraProduct->getKey(), true);

        $this->assertFalse($extraProduct->fresh()->is_favorite);

        // Disabling one existing favorite allows enabling the extra product
        Livewire::test(ListProducts::class)
            ->call('updateTableColumnState', 'is_favorite', (string) $favorites->last()->getKey(), false);

        $this->assertFalse($favorites->last()->fresh()->is_favorite);

        Livewire::test(ListProducts::class)
            ->call('updateTableColumnState', 'is_favorite', (string) $extraProduct->getKey(), true);

        $this->assertTrue($extraProduct->fresh()->is_favorite);
    }

    public function test_item_7_whatsapp_order_uses_post_csrf_robots_and_updated_modal_copy(): void
    {
        $category = Category::factory()->create();
        $inStock = Product::factory()->create([
            'category_id' => $category->id,
            'slug' => 'tas-ready-stok',
            'stock' => 5,
        ]);
        $outOfStock = Product::factory()->outOfStock()->create([
            'category_id' => $category->id,
            'slug' => 'tas-habis-stok',
        ]);

        // Detail page renders POST form for in-stock and <a> link for out-of-stock
        $this->get('/id/produk/'.$inStock->slug)
            ->assertOk()
            ->assertSee('<form', false)
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false);

        $this->get('/id/produk/'.$outOfStock->slug)
            ->assertOk()
            ->assertDontSee(route('whatsapp.order', ['locale' => 'id', 'product' => $outOfStock->slug]), false);

        // Route uses web middleware (CSRF)
        $postRoute = Route::getRoutes()->getByName('whatsapp.order');
        $this->assertNotNull($postRoute);
        $this->assertContains('web', $postRoute->gatherMiddleware());

        // Prefetch header does not record an order
        $this->withHeaders([
            'User-Agent' => self::BROWSER_UA,
            'Sec-Purpose' => 'prefetch',
        ])->post('/id/pesan/'.$inStock->slug)->assertRedirect();
        $this->assertDatabaseCount('whatsapp_orders', 0);

        // Legacy GET redirects to product page without recording
        $this->get('/id/pesan/'.$inStock->slug)
            ->assertRedirect(route('products.show', ['locale' => 'id', 'product' => $inStock->slug]));
        $this->assertDatabaseCount('whatsapp_orders', 0);

        // robots.txt disallows /id/pesan/ and /en/pesan/
        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Disallow: /id/pesan/', $robots);
        $this->assertStringContainsString('Disallow: /en/pesan/', $robots);

        // Modal copy updated
        WhatsappOrder::query()->create([
            'product_id' => $inStock->id,
            'quantity' => 1,
            'estimated_total' => $inStock->price,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(WhatsappOrderConfirmationModal::class)
            ->assertSee('Ada 1 klik tombol pesan yang belum dikonfirmasi. Cocokkan dulu dengan chat WhatsApp.');
    }

    public function test_item_8_bot_detection_ping_only_verification_and_admin_exclusion(): void
    {
        // CrawlerDetect + custom patterns block disguised/known crawlers while allowing real browsers
        $this->assertTrue(UserAgentParser::isBot('Googlebot/2.1 (+http://www.google.com/bot.html)'));
        $this->assertTrue(UserAgentParser::isBot('Mozilla/5.0 (compatible; AhrefsBot/7.0; +http://ahrefs.com/robot/)'));
        $this->assertTrue(UserAgentParser::isBot('HeadlessChrome/120.0.0.0'));
        $this->assertFalse(UserAgentParser::isBot(self::BROWSER_UA));
        $this->assertFalse(UserAgentParser::isBot('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1'));

        // Guest browsing multiple pages without ping stays unverified
        $this->withHeader('User-Agent', self::BROWSER_UA)->get('/id')->assertOk();
        $this->withHeader('User-Agent', self::BROWSER_UA)->get('/id/produk')->assertOk();

        $visit = Visit::query()->firstOrFail();
        $this->assertFalse($visit->is_verified);

        // Guest ping verifies the visit
        $this->post('/visit/ping')->assertNoContent();
        $this->assertTrue($visit->fresh()->is_verified);

        // Logged-in admin browsing & pinging never creates or verifies visits, and layout hides ping meta
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $this->get('/id')
            ->assertOk()
            ->assertDontSee('name="visit-ping-url"', false);

        $unverifiedVisit = Visit::query()->create([
            'visit_token' => 'admin-should-not-verify-token',
            'started_at' => now(),
            'last_active_at' => now(),
            'duration_seconds' => 0,
            'page_count' => 1,
            'landing_page' => '/id',
            'locale' => 'id',
            'device_type' => 'desktop',
            'is_bot' => false,
            'is_verified' => false,
        ]);

        $this->withSession(['visit_token' => 'admin-should-not-verify-token'])
            ->post('/visit/ping')
            ->assertNoContent();

        $this->assertFalse($unverifiedVisit->fresh()->is_verified);

        Livewire::test(VisitStatsOverview::class)
            ->assertSee('1');
    }

    public function test_item_9_and_10_homepage_step_3_and_about_page_image_sizing(): void
    {
        $this->get('/id')
            ->assertOk()
            ->assertSee('Anyaman diasapi dengan sabut kelapa agar awet dan warna cokelat madunya terjaga.');

        $this->get('/en')
            ->assertOk()
            ->assertSee('The woven bag is smoked over coconut husks to lock in its honey-brown tone and durability.');

        $this->get('/id/tentang-kami')
            ->assertOk()
            ->assertSee('md:grid-cols-[340px_1fr]', false)
            ->assertSee('object-[50%_15%]', false);

        $this->get('/en/tentang-kami')
            ->assertOk()
            ->assertSee('md:grid-cols-[340px_1fr]', false)
            ->assertSee('object-[50%_15%]', false);
    }

    public function test_item_11_product_filter_dropdowns_and_price_sorting_across_pagination(): void
    {
        $catA = Category::factory()->create(['slug' => 'tas-tangan', 'name_id' => 'Tas Tangan', 'name_en' => 'Handbags']);
        $catB = Category::factory()->create(['slug' => 'clutch', 'name_id' => 'Clutch', 'name_en' => 'Clutches']);

        for ($i = 1; $i <= 14; $i++) {
            Product::factory()->create([
                'category_id' => $catA->id,
                'name_id' => "Tas Harga {$i}",
                'price' => $i * 10000,
                'is_active' => true,
            ]);
        }

        Product::factory()->create([
            'category_id' => $catB->id,
            'name_id' => 'Clutch Mahal',
            'price' => 990000,
            'is_active' => true,
        ]);

        // Dropdown buttons render in both languages
        $this->get('/id/produk')
            ->assertOk()
            ->assertSee('Kategori')
            ->assertSee('Urutkan Harga');

        $this->get('/en/produk')
            ->assertOk()
            ->assertSee('Category')
            ->assertSee('Sort Price');

        // Lowest to highest across page 1 and page 2
        $page1Asc = $this->get('/id/produk?sort=harga_terendah')->assertOk()->getContent();
        $this->assertStringContainsString('Tas Harga 1', $page1Asc);
        $this->assertStringNotContainsString('Clutch Mahal', $page1Asc);
        $this->assertStringContainsString('sort=harga_terendah', $page1Asc);
        $this->assertStringContainsString('<input type="hidden" name="sort" value="harga_terendah">', $page1Asc);

        $page2Asc = $this->get('/id/produk?sort=harga_terendah&page=2')->assertOk()->getContent();
        $this->assertStringContainsString('Tas Harga 13', $page2Asc);
        $this->assertStringContainsString('Clutch Mahal', $page2Asc);

        // Highest to lowest
        $page1Desc = $this->get('/id/produk?sort=harga_tertinggi')->assertOk()->getContent();
        $this->assertLessThan(strpos($page1Desc, 'Tas Harga 14'), strpos($page1Desc, 'Clutch Mahal'));

        // Category + sort + search combination
        $this->get('/id/produk?category=tas-tangan&sort=harga_tertinggi&search=Tas+Harga+14')
            ->assertOk()
            ->assertSee('Tas Harga 14')
            ->assertDontSee('Clutch Mahal');

        // Invalid sort safely ignored
        $this->get('/id/produk?sort=invalid_sql_drop')
            ->assertOk()
            ->assertDontSee('value="invalid_sql_drop"', false);
    }

    public function test_brand_editorial_images_are_webp_and_rendered_without_stale_references(): void
    {
        foreach (['hero-rattan.webp', 'weave-closeup.webp', 'artisan-hands.webp', 'workshop-wide.webp'] as $filename) {
            $this->assertFileExists(public_path("images/brand/{$filename}"));
        }

        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'slug' => 'tas-webp-uji',
            'is_active' => true,
        ]);

        $this->get('/id')
            ->assertOk()
            ->assertSee('images/brand/hero-rattan.webp', false)
            ->assertSee('images/brand/weave-closeup.webp', false)
            ->assertSee('images/brand/artisan-hands.webp', false)
            ->assertSee('images/brand/workshop-wide.webp', false)
            ->assertDontSee('hero-rattan.png', false)
            ->assertDontSee('weave-closeup.jpg', false)
            ->assertDontSee('artisan-hands.png', false)
            ->assertDontSee('workshop-wide.png', false);

        $this->get('/id/tentang-kami')
            ->assertOk()
            ->assertSee('images/brand/artisan-hands.webp', false)
            ->assertDontSee('artisan-hands.png', false);

        $this->get('/id/kontak')
            ->assertOk()
            ->assertSee('images/brand/workshop-wide.webp', false)
            ->assertDontSee('workshop-wide.png', false);

        $this->get('/id/produk/'.$product->slug)
            ->assertOk()
            ->assertSee('images/brand/weave-closeup.webp', false)
            ->assertDontSee('weave-closeup.jpg', false);
    }
}
