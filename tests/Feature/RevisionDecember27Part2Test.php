<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Models\WhatsappOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RevisionDecember27Part2Test extends TestCase
{
    use RefreshDatabase;

    public function test_item_1_product_detail_narrative_uses_second_gallery_image_or_about_fallback(): void
    {
        $this->assertFileExists(public_path('images/brand/artisan-hands.webp'));

        $category = Category::factory()->create();

        // Product with 0 photos falls back to artisan-hands.webp in 2-column grid (ID & EN)
        $zeroPhotoProduct = Product::factory()->create([
            'category_id' => $category->id,
            'slug' => 'tas-tanpa-foto',
            'is_active' => true,
        ]);

        foreach (['/id/produk/', '/en/produk/'] as $prefix) {
            $zeroHtml = $this->get($prefix.$zeroPhotoProduct->slug)
                ->assertOk()
                ->assertSee('md:grid-cols-[2fr_3fr]', false)
                ->assertSee('images/brand/artisan-hands.webp', false)
                ->assertDontSee('max-w-3xl', false)
                ->assertDontSee('weave-closeup.webp', false)
                ->getContent();

            $narrativeHeading = str_starts_with($prefix, '/en/')
                ? 'Cultural Story &amp; Weaving Process'
                : 'Narasi Budaya &amp; Proses Anyaman';
            $narrativePos = strpos($zeroHtml, $narrativeHeading);
            $this->assertNotFalse($narrativePos);
            $gridStartPos = strrpos(substr($zeroHtml, 0, $narrativePos), 'md:grid-cols-[2fr_3fr]');
            $this->assertNotFalse($gridStartPos);
            $this->assertStringNotContainsString('items-center', substr($zeroHtml, $gridStartPos, 80));
            $this->assertStringContainsString('images/brand/artisan-hands.webp', substr($zeroHtml, $gridStartPos, $narrativePos - $gridStartPos));
        }

        // Product with 1 photo shows artisan-hands.webp fallback in 2-column grid (ID & EN)
        $singlePhotoProduct = Product::factory()->create([
            'category_id' => $category->id,
            'slug' => 'tas-satu-foto',
            'is_active' => true,
        ]);
        ProductImage::query()->create([
            'product_id' => $singlePhotoProduct->id,
            'image_path' => 'products/utama-saja.jpg',
            'sort_order' => 0,
        ]);

        foreach (['/id/produk/', '/en/produk/'] as $prefix) {
            $singleHtml = $this->get($prefix.$singlePhotoProduct->slug)
                ->assertOk()
                ->assertSee('md:grid-cols-[2fr_3fr]', false)
                ->assertSee('images/brand/artisan-hands.webp', false)
                ->assertDontSee('max-w-3xl', false)
                ->assertDontSee('weave-closeup.webp', false)
                ->getContent();

            $narrativeHeading = str_starts_with($prefix, '/en/')
                ? 'Cultural Story &amp; Weaving Process'
                : 'Narasi Budaya &amp; Proses Anyaman';
            $narrativePos = strpos($singleHtml, $narrativeHeading);
            $this->assertNotFalse($narrativePos);
            $gridStartPos = strrpos(substr($singleHtml, 0, $narrativePos), 'md:grid-cols-[2fr_3fr]');
            $this->assertNotFalse($gridStartPos);
            $this->assertStringNotContainsString('items-center', substr($singleHtml, $gridStartPos, 80));
            $this->assertStringContainsString('images/brand/artisan-hands.webp', substr($singleHtml, $gridStartPos, $narrativePos - $gridStartPos));
        }

        // Uploading a 2nd photo to the 1-photo product automatically replaces artisan-hands.webp
        ProductImage::query()->create([
            'product_id' => $singlePhotoProduct->id,
            'image_path' => 'products/foto-kedua-baru.jpg',
            'sort_order' => 1,
        ]);

        $this->get('/id/produk/'.$singlePhotoProduct->slug)
            ->assertOk()
            ->assertSee('products/foto-kedua-baru.jpg', false)
            ->assertDontSee('artisan-hands.webp', false);

        // Product with 2+ photos uses the 2nd image ordered by sort_order ASC, id ASC (ID & EN)
        $multiPhotoProduct = Product::factory()->create([
            'category_id' => $category->id,
            'slug' => 'tas-dua-foto',
            'is_active' => true,
        ]);
        ProductImage::query()->create([
            'product_id' => $multiPhotoProduct->id,
            'image_path' => 'products/ketiga.jpg',
            'sort_order' => 20,
        ]);
        ProductImage::query()->create([
            'product_id' => $multiPhotoProduct->id,
            'image_path' => 'products/pertama.jpg',
            'sort_order' => 5,
        ]);
        ProductImage::query()->create([
            'product_id' => $multiPhotoProduct->id,
            'image_path' => 'products/kedua-narasi.jpg',
            'sort_order' => 10,
        ]);

        foreach (['/id/produk/', '/en/produk/'] as $prefix) {
            $html = $this->get($prefix.$multiPhotoProduct->slug)->assertOk()->getContent();
            $this->assertStringContainsString('md:grid-cols-[2fr_3fr]', $html);
            $this->assertStringContainsString('products/kedua-narasi.jpg', $html);
            $this->assertStringNotContainsString('artisan-hands.webp', $html);
            $this->assertStringNotContainsString('max-w-3xl', $html);

            $narrativeHeading = str_starts_with($prefix, '/en/')
                ? 'Cultural Story &amp; Weaving Process'
                : 'Narasi Budaya &amp; Proses Anyaman';
            $narrativePos = strpos($html, $narrativeHeading);
            $this->assertNotFalse($narrativePos);
            $gridStartPos = strrpos(substr($html, 0, $narrativePos), 'md:grid-cols-[2fr_3fr]');
            $this->assertNotFalse($gridStartPos);
            $gridTag = substr($html, $gridStartPos, 80);
            $this->assertStringNotContainsString('items-center', $gridTag);
            $this->assertStringContainsString('products/kedua-narasi.jpg', substr($html, $gridStartPos, $narrativePos - $gridStartPos));
        }
    }

    public function test_item_2_admin_favorite_order_inline_column_and_tie_breaker_ordering(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::factory()->create();

        $olderSameOrder = Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Favorit Lama Nomor Dua',
            'is_active' => true,
            'is_favorite' => true,
            'favorite_order' => 2,
        ]);
        $newerSameOrder = Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Favorit Baru Nomor Dua',
            'is_active' => true,
            'is_favorite' => true,
            'favorite_order' => 2,
        ]);
        $firstOrder = Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Favorit Nomor Satu',
            'is_active' => true,
            'is_favorite' => true,
            'favorite_order' => 1,
        ]);
        $nullOrder = Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Favorit Tanpa Nomor',
            'is_active' => true,
            'is_favorite' => true,
            'favorite_order' => null,
        ]);

        // Duplicate favorite_order puts newer id first, null always last
        $homeHtml = $this->get('/id')->assertOk()->getContent();
        $pos1 = strpos($homeHtml, 'Favorit Nomor Satu');
        $pos2New = strpos($homeHtml, 'Favorit Baru Nomor Dua');
        $pos2Old = strpos($homeHtml, 'Favorit Lama Nomor Dua');
        $posNull = strpos($homeHtml, 'Favorit Tanpa Nomor');
        $this->assertTrue($pos1 < $pos2New && $pos2New < $pos2Old && $pos2Old < $posNull);

        $this->actingAs($admin);

        // Inline TextInputColumn updates favorite_order
        Livewire::test(ListProducts::class)
            ->call('updateTableColumnState', 'favorite_order', (string) $nullOrder->getKey(), '1');
        $this->assertSame(1, $nullOrder->fresh()->favorite_order);

        // Rejects 0 and negative values
        Livewire::test(ListProducts::class)
            ->call('updateTableColumnState', 'favorite_order', (string) $firstOrder->getKey(), '0');
        $this->assertSame(1, $firstOrder->fresh()->favorite_order);

        // Allows clearing back to null
        Livewire::test(ListProducts::class)
            ->call('updateTableColumnState', 'favorite_order', (string) $nullOrder->getKey(), '');
        $this->assertNull($nullOrder->fresh()->favorite_order);
    }

    public function test_item_3_homepage_best_sellers_section_shows_top_3_confirmed_active_products(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Produk Favorit Uji',
            'is_active' => true,
            'is_favorite' => true,
        ]);
        $prodTop1 = Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Terlaris Pertama',
            'name_en' => 'Best Seller One',
            'is_active' => true,
        ]);
        $prodTop2 = Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Terlaris Kedua',
            'is_active' => true,
        ]);
        $prodTop3 = Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Terlaris Ketiga',
            'is_active' => true,
        ]);
        $prod4th = Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Terlaris Keempat',
            'is_active' => true,
        ]);
        $prodInactive = Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Terlaris Nonaktif',
            'is_active' => false,
        ]);

        // Only pending & cancelled orders exist -> section must remain hidden
        WhatsappOrder::query()->create([
            'product_id' => $prodTop1->id,
            'quantity' => 50,
            'estimated_total' => 5000000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);
        WhatsappOrder::query()->create([
            'product_id' => $prodTop2->id,
            'quantity' => 40,
            'estimated_total' => 4000000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_CANCELLED,
        ]);

        $this->get('/id')
            ->assertOk()
            ->assertDontSee('Produk Paling Banyak Dibeli');
        $this->get('/en')
            ->assertOk()
            ->assertDontSee('Best Sellers');

        // Confirmed orders populate up to 3 active products ordered by total SUM(quantity) DESC
        WhatsappOrder::query()->create([
            'product_id' => $prodInactive->id,
            'quantity' => 100,
            'estimated_total' => 10000000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_CALCULATOR,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);
        WhatsappOrder::query()->create([
            'product_id' => $prodTop1->id,
            'quantity' => 12,
            'estimated_total' => 1200000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_CALCULATOR,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);
        WhatsappOrder::query()->create([
            'product_id' => $prodTop1->id,
            'quantity' => 8,
            'estimated_total' => 800000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);
        WhatsappOrder::query()->create([
            'product_id' => $prodTop2->id,
            'quantity' => 15,
            'estimated_total' => 1500000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_CALCULATOR,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);
        WhatsappOrder::query()->create([
            'product_id' => $prodTop3->id,
            'quantity' => 10,
            'estimated_total' => 1000000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_CALCULATOR,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);
        WhatsappOrder::query()->create([
            'product_id' => $prod4th->id,
            'quantity' => 2,
            'estimated_total' => 200000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);

        $idHtml = $this->get('/id')->assertOk()->getContent();
        $posFav = strpos($idHtml, 'Produk Favorit');
        $posBest = strpos($idHtml, 'Produk Paling Banyak Dibeli');
        $posLatest = strpos($idHtml, 'Produk Terbaru');
        $this->assertNotFalse($posFav);
        $this->assertNotFalse($posBest);
        $this->assertNotFalse($posLatest);
        $this->assertTrue($posFav < $posBest && $posBest < $posLatest);

        $bestSection = substr($idHtml, $posBest, $posLatest - $posBest);
        $this->assertStringContainsString('Terlaris Pertama', $bestSection);
        $this->assertStringContainsString('Terlaris Kedua', $bestSection);
        $this->assertStringContainsString('Terlaris Ketiga', $bestSection);
        $this->assertStringNotContainsString('Terlaris Keempat', $bestSection);
        $this->assertStringNotContainsString('Terlaris Nonaktif', $bestSection);

        $p1 = strpos($bestSection, 'Terlaris Pertama');
        $p2 = strpos($bestSection, 'Terlaris Kedua');
        $p3 = strpos($bestSection, 'Terlaris Ketiga');
        $this->assertTrue($p1 < $p2 && $p2 < $p3);

        $this->get('/en')
            ->assertOk()
            ->assertSee('Best Sellers')
            ->assertSee('Best Seller One');
    }

    public function test_item_4_name_az_and_za_sorting_across_pagination_and_locales(): void
    {
        $category = Category::factory()->create(['slug' => 'tas-uji', 'name_id' => 'Tas Uji', 'name_en' => 'Test Bags']);

        // Create 13 products A..M so pagination splits across 2 pages (12 per page)
        foreach (range('A', 'M') as $letter) {
            Product::factory()->create([
                'category_id' => $category->id,
                'name_id' => "Produk {$letter}",
                'name_en' => $letter === 'B' ? '   ' : "Item {$letter}",
                'is_active' => true,
            ]);
        }

        // Indonesian menu options & button
        $this->get('/id/produk')
            ->assertOk()
            ->assertSee('Urutkan')
            ->assertSee('Nama A ke Z')
            ->assertSee('Nama Z ke A');

        // English menu options & button
        $this->get('/en/produk')
            ->assertOk()
            ->assertSee('Sort by')
            ->assertSee('Name: A to Z')
            ->assertSee('Name: Z to A');

        // ID: A-Z page 1 has Produk A..L, page 2 has Produk M, and preserves hidden sort input
        $idAzPage1 = $this->get('/id/produk?sort=nama_az')->assertOk()->getContent();
        $this->assertLessThan(strpos($idAzPage1, 'Produk B'), strpos($idAzPage1, 'Produk A'));
        $this->assertStringNotContainsString('Produk M', $idAzPage1);
        $this->assertStringContainsString('<input type="hidden" name="sort" value="nama_az">', $idAzPage1);
        $this->assertStringContainsString('sort=nama_az', $idAzPage1);

        $this->get('/id/produk?sort=nama_az&page=2')
            ->assertOk()
            ->assertSee('Produk M')
            ->assertDontSee('Produk A');

        // ID: Z-A puts Produk M first and Produk A on page 2
        $idZaPage1 = $this->get('/id/produk?sort=nama_za')->assertOk()->getContent();
        $this->assertLessThan(strpos($idZaPage1, 'Produk L'), strpos($idZaPage1, 'Produk M'));
        $this->assertStringNotContainsString('Produk A', $idZaPage1);

        $this->get('/id/produk?sort=nama_za&page=2')
            ->assertOk()
            ->assertSee('Produk A');

        // EN: uses name_en and falls back to name_id ("Produk B") when name_en is blank (P > I, so Produk B is on page 2)
        $this->get('/en/produk?sort=nama_az')
            ->assertOk()
            ->assertSee('Item A')
            ->assertSee('Item M')
            ->assertDontSee('Produk B');

        $this->get('/en/produk?sort=nama_az&page=2')
            ->assertOk()
            ->assertSee('Produk B');
    }
}
