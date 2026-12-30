<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PageView;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visit;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase1DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeders_populate_settings_admin_and_demo_catalog(): void
    {
        $this->seed();

        $this->assertSame('10', Setting::getValue('reseller_min_qty'));
        $this->assertSame('20', Setting::getValue('reseller_discount_percent'));
        $this->assertSame('1095', Setting::getValue('visit_retention_days'));
        $this->assertSame('3650', Setting::getValue('order_retention_days'));
        $this->assertTrue(User::query()->where('is_admin', true)->exists());
        $this->assertGreaterThanOrEqual(4, Category::query()->count());
        $this->assertGreaterThanOrEqual(8, Product::query()->count());
    }

    public function test_category_cannot_be_deleted_when_it_has_products(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        $this->expectException(QueryException::class);
        $category->delete();
    }

    public function test_deleting_product_cascades_images_and_removes_stored_files(): void
    {
        Storage::fake('public');

        $product = Product::factory()->create();
        Storage::disk('public')->put('products/test-bag.jpg', 'fake-image-content');

        $image = ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/test-bag.jpg',
            'sort_order' => 0,
        ]);

        Storage::disk('public')->assertExists('products/test-bag.jpg');
        $this->assertSame($image->id, $product->primaryImage->id);

        $product->delete();

        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing('products/test-bag.jpg');
    }

    public function test_bilingual_translation_falls_back_to_indonesian_when_english_is_empty(): void
    {
        $product = Product::factory()->create([
            'name_id' => 'Tas Rotan Bali',
            'name_en' => null,
            'description_id' => 'Deskripsi lengkap dalam bahasa Indonesia.',
            'description_en' => '   ',
        ]);

        $this->assertSame('Tas Rotan Bali', $product->translated('name', 'en'));
        $this->assertSame('Deskripsi lengkap dalam bahasa Indonesia.', $product->translated('description', 'en'));

        $product->update(['name_en' => 'Balinese Rattan Bag']);
        $this->assertSame('Balinese Rattan Bag', $product->translated('name', 'en'));
    }

    public function test_only_admin_users_can_access_filament_panel(): void
    {
        $panel = Filament::getPanel('admin');
        $admin = User::factory()->create(['is_admin' => true]);
        $nonAdmin = User::factory()->nonAdmin()->create();

        $this->assertTrue($admin->canAccessPanel($panel));
        $this->assertFalse($nonAdmin->canAccessPanel($panel));
    }

    public function test_visit_and_page_view_relationships_and_setting_cache_work(): void
    {
        $product = Product::factory()->create();
        $visit = Visit::query()->create([
            'visit_token' => (string) Str::uuid(),
            'started_at' => now(),
            'last_active_at' => now(),
            'duration_seconds' => 45,
            'page_count' => 2,
            'landing_page' => '/id',
            'locale' => 'id',
            'device_type' => 'desktop',
            'is_bot' => false,
        ]);

        $pageView = PageView::query()->create([
            'visit_id' => $visit->id,
            'product_id' => $product->id,
            'page_url' => '/id/produk/'.$product->slug,
            'viewed_at' => now(),
            'duration_seconds' => 30,
        ]);

        $this->assertCount(1, $visit->pageViews);
        $this->assertSame($product->id, $pageView->product->id);

        Setting::setValue('reseller_discount_percent', '20');
        $this->assertSame('20', Setting::getValue('reseller_discount_percent'));
    }
}
