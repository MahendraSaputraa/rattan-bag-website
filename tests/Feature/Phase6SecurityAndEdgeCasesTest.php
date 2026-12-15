<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class Phase6SecurityAndEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_sec01_sql_injection_payloads_on_search_and_category_are_safely_bound(): void
    {
        $category = Category::factory()->create(['slug' => 'tas-bulat']);
        Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Tas Rotan Asli',
            'is_active' => true,
        ]);
        Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Produk Rahasia Nonaktif',
            'is_active' => false,
        ]);

        $this->get("/id/produk?search=' OR '1'='1' --")
            ->assertOk()
            ->assertDontSee('Produk Rahasia Nonaktif');

        $this->get('/id/produk?category='.urlencode("tas-bulat' OR 1=1;--"))
            ->assertOk()
            ->assertDontSee('Tas Rotan Asli')
            ->assertDontSee('Produk Rahasia Nonaktif');
    }

    public function test_sec02_xss_payloads_in_product_fields_and_search_are_escaped(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'slug' => 'produk-xss-uji',
            'name_id' => "<script>alert('xss-name')</script>",
            'description_id' => "<script>alert('xss-desc')</script>",
            'cultural_narrative_id' => "<img src=x onerror=alert('xss-cult')>",
            'is_active' => true,
        ]);

        $this->get('/id')
            ->assertOk()
            ->assertDontSee("<script>alert('xss-name')</script>", false)
            ->assertSee('&lt;script&gt;alert(&#039;xss-name&#039;)&lt;/script&gt;', false);

        $this->get('/id/produk/'.$product->slug)
            ->assertOk()
            ->assertDontSee("<script>alert('xss-desc')</script>", false)
            ->assertDontSee('<img src=x onerror=', false);

        $this->get('/id/produk?search='.urlencode('<script>alert(1)</script>'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_sec03_all_admin_panel_routes_block_guests_and_non_admin_users(): void
    {
        $adminRoutes = [
            '/admin',
            '/admin/categories',
            '/admin/products',
            '/admin/whatsapp-orders',
            '/admin/testimonials',
            '/admin/visits',
            '/admin/manage-wholesale-settings',
            '/admin/manage-store-settings',
        ];

        foreach ($adminRoutes as $route) {
            $this->get($route)->assertRedirect('/admin/login');
        }

        $nonAdmin = User::factory()->nonAdmin()->create();
        $this->actingAs($nonAdmin);

        foreach ($adminRoutes as $route) {
            $this->get($route)->assertForbidden();
        }
    }

    public function test_sec04_visit_ping_route_uses_web_middleware_with_csrf_protection(): void
    {
        $route = Route::getRoutes()->getByName('visit.ping');
        $this->assertNotNull($route);
        $this->assertContains('web', $route->gatherMiddleware());
    }

    public function test_sec05_product_form_rejects_negative_stock(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::factory()->create();
        $this->actingAs($admin);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'category_id' => $category->id,
                'price' => 150000,
                'stock' => -1,
                'is_active' => true,
                'name_id' => 'Produk Stok Negatif',
                'slug' => 'produk-stok-negatif',
                'description_id' => 'Deskripsi.',
                'cultural_narrative_id' => 'Narasi.',
            ])
            ->call('create')
            ->assertHasFormErrors(['stock']);
    }

    public function test_sec06_visit_ping_endpoint_is_rate_limited(): void
    {
        $this->withSession(['visit_token' => 'test-rate-limit-token']);

        for ($i = 0; $i < 12; $i++) {
            $this->post('/visit/ping')->assertNoContent();
        }

        $this->post('/visit/ping')->assertStatus(429);
    }

    public function test_sec07_admin_passwords_are_hashed_in_database(): void
    {
        $admin = User::factory()->create([
            'password' => 'RahasiaRotan2026!',
        ]);

        $this->assertNotSame('RahasiaRotan2026!', $admin->getRawOriginal('password'));
        $this->assertTrue(Hash::check('RahasiaRotan2026!', $admin->password));
    }

    public function test_sec08_visit_tracking_and_whatsapp_order_tables_store_no_direct_personal_data(): void
    {
        $visitColumns = Schema::getColumnListing('visits');
        $pageViewColumns = Schema::getColumnListing('page_views');
        $orderColumns = Schema::getColumnListing('whatsapp_orders');

        foreach (['ip', 'ip_address', 'email', 'name', 'phone', 'user_agent'] as $forbiddenColumn) {
            $this->assertNotContains($forbiddenColumn, $visitColumns);
            $this->assertNotContains($forbiddenColumn, $pageViewColumns);
            $this->assertNotContains($forbiddenColumn, $orderColumns);
        }
    }
}
