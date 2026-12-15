<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageStoreSettings;
use App\Filament\Pages\ManageWholesaleSettings;
use App\Filament\Resources\CategoryResource\Pages\CreateCategory;
use App\Filament\Resources\CategoryResource\Pages\ListCategories;
use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Phase2FilamentAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_routes_require_authentication_and_admin_role(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/categories')->assertRedirect('/admin/login');
        $this->get('/admin/products')->assertRedirect('/admin/login');

        $nonAdmin = User::factory()->nonAdmin()->create();
        $this->actingAs($nonAdmin)->get('/admin')->assertForbidden();
    }

    public function test_admin_panel_always_uses_indonesian_locale(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get('/admin')
            ->assertOk();

        $this->assertSame('id', app()->getLocale());
    }

    public function test_admin_can_create_category_and_cannot_delete_category_with_products(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(CreateCategory::class)
            ->fillForm([
                'name_id' => 'Tas Anyaman Baru',
                'name_en' => 'New Woven Bags',
                'slug' => 'tas-anyaman-baru',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $category = Category::query()->where('slug', 'tas-anyaman-baru')->firstOrFail();
        Product::factory()->create(['category_id' => $category->id]);

        Livewire::test(ListCategories::class)
            ->callTableAction('delete', $category);

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_admin_can_create_product_and_update_stock_via_quick_action(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::factory()->create();
        $this->actingAs($admin);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'category_id' => $category->id,
                'price' => 225000,
                'stock' => 10,
                'is_active' => true,
                'name_id' => 'Tas Rotan Bali Uji',
                'slug' => 'tas-rotan-bali-uji',
                'description_id' => 'Deskripsi produk uji.',
                'cultural_narrative_id' => 'Narasi budaya produk uji.',
                'name_en' => 'Test Balinese Rattan Bag',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::query()->where('slug', 'tas-rotan-bali-uji')->firstOrFail();
        $this->assertNotNull($product->stock_updated_at);

        Livewire::test(ListProducts::class)
            ->callTableAction('updateStock', $product, data: [
                'stock' => 0,
            ])
            ->assertHasNoTableActionErrors();

        $product->refresh();
        $this->assertSame(0, $product->stock);
        $this->assertTrue($product->isOutOfStock());

        Livewire::test(EditProduct::class, ['record' => $product->getKey()])
            ->fillForm(['stock' => 5])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_admin_can_update_wholesale_and_store_settings(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(ManageWholesaleSettings::class)
            ->set('data.reseller_min_qty', 25)
            ->set('data.reseller_discount_percent', 18)
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(ManageStoreSettings::class)
            ->set('data.whatsapp_number', '6281234567899')
            ->set('data.visit_retention_days', 1095)
            ->set('data.visit_timeout_minutes', 30)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('25', Setting::getValue('reseller_min_qty'));
        $this->assertSame('18', Setting::getValue('reseller_discount_percent'));
        $this->assertSame('6281234567899', Setting::getValue('whatsapp_number'));
        $this->assertSame('1095', Setting::getValue('visit_retention_days'));
    }
}
