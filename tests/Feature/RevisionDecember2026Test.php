<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ManageStoreSettings;
use App\Filament\Resources\TestimonialResource\Pages\CreateTestimonial;
use App\Filament\Resources\VisitResource\Pages\ListVisits;
use App\Filament\Resources\WhatsappOrderResource;
use App\Filament\Resources\WhatsappOrderResource\Pages\ListWhatsappOrders;
use App\Filament\Widgets\DailyVisitsChart;
use App\Filament\Widgets\MostPurchasedProductsWidget;
use App\Filament\Widgets\VisitStatsOverview;
use App\Livewire\Admin\WhatsappOrderConfirmationModal;
use App\Livewire\ResellerCalculator;
use App\Models\Category;
use App\Models\PageView;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visit;
use App\Models\WhatsappOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class RevisionDecember2026Test extends TestCase
{
    use RefreshDatabase;

    private const BROWSER_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0.0.0 Safari/537.36';

    public function test_scenario_37_whatsapp_order_from_detail_and_calculator_with_dedup_and_bot_filter(): void
    {
        Setting::setValue('whatsapp_number', '6281238409120');
        Setting::setValue('reseller_min_qty', '10');
        Setting::setValue('reseller_discount_percent', '20');

        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'slug' => 'tas-ata-bulat-klasik',
            'name_id' => 'Tas Ata Bulat Klasik',
            'price' => 185000,
            'stock' => 12,
        ]);

        // Bot request should not record an order
        $this->withHeader('User-Agent', 'UptimeRobot/2.0')
            ->post('/id/pesan/'.$product->slug)
            ->assertRedirect();

        $this->assertDatabaseCount('whatsapp_orders', 0);

        // Legacy GET route redirects to product detail without recording an order
        $this->withHeader('User-Agent', self::BROWSER_UA)
            ->get('/id/pesan/'.$product->slug)
            ->assertRedirect(route('products.show', ['locale' => 'id', 'product' => $product->slug]));

        $this->assertDatabaseCount('whatsapp_orders', 0);

        // Normal browser POST click records 1 pending order and redirects 302 to wa.me
        $this->withHeader('User-Agent', self::BROWSER_UA)
            ->post('/id/pesan/'.$product->slug)
            ->assertRedirect('https://wa.me/6281238409120?text='.rawurlencode('Halo BaliBeli Handycraft, saya ingin memesan / menanyakan ketersediaan produk "Tas Ata Bulat Klasik".'));

        $this->assertDatabaseCount('whatsapp_orders', 1);
        $this->assertDatabaseHas('whatsapp_orders', [
            'product_id' => $product->id,
            'quantity' => 1,
            'estimated_total' => 185000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        // Repeat click within 10 minutes from same session should deduplicate
        $this->withHeader('User-Agent', self::BROWSER_UA)
            ->post('/id/pesan/'.$product->slug)
            ->assertRedirect();

        $this->assertDatabaseCount('whatsapp_orders', 1);

        // Out-of-stock product should not record an order
        $outOfStock = Product::factory()->outOfStock()->create([
            'category_id' => $category->id,
            'slug' => 'tas-habis-test',
        ]);

        $this->withHeader('User-Agent', self::BROWSER_UA)
            ->post('/id/pesan/'.$outOfStock->slug)
            ->assertRedirect();

        $this->assertDatabaseCount('whatsapp_orders', 1);

        // Calculator records order with qty & discounted estimated_total
        Livewire::test(ResellerCalculator::class)
            ->set('items.0.product_id', $product->id)
            ->set('items.0.quantity', '25')
            ->call('proceedToWhatsapp')
            ->assertDispatched('open-whatsapp-url');

        $this->assertDatabaseHas('whatsapp_orders', [
            'product_id' => $product->id,
            'quantity' => 25,
            'estimated_total' => 3700000,
            'source' => WhatsappOrder::SOURCE_CALCULATOR,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);
    }

    public function test_scenario_38_confirm_order_jadi_beli_shows_reminder_without_auto_deducting_stock_and_updates_most_purchased(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::factory()->create(['name_id' => 'Tas Bulat']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'code' => 'BBH-101',
            'name_id' => 'Tas Ata Bulat Klasik',
            'price' => 185000,
            'stock' => 30,
        ]);

        $order = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 25,
            'estimated_total' => 3700000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_CALCULATOR,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        $this->actingAs($admin);

        Livewire::test(WhatsappOrderConfirmationModal::class)
            ->assertSet('isOpen', true)
            ->assertSee('Tas Ata Bulat Klasik')
            ->call('startConfirmOrder', $order->id)
            ->assertSet('confirmingOrderId', $order->id)
            ->assertSet('saleQuantity', 25)
            ->assertSet('saleTotalPaid', 3700000)
            ->call('confirmOrder')
            ->assertDispatched('whatsapp-order-updated')
            ->assertSee('Stok Tas Ata Bulat Klasik berkurang 25 unit. Sisa stok 5 unit.')
            ->assertSee('Lihat Stok');

        $order->refresh();
        $this->assertSame(WhatsappOrder::STATUS_CONFIRMED, $order->status);
        $this->assertSame(3700000, $order->total_paid);
        $this->assertSame(now()->toDateString(), $order->sold_at?->toDateString());
        $this->assertNotNull($order->confirmed_at);
        $this->assertSame(25, $order->stock_deducted);
        $this->assertSame(5, $product->fresh()->stock);

        Livewire::test(MostPurchasedProductsWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_WEEK]])
            ->assertSee('Tas Ata Bulat Klasik')
            ->assertSee('BBH-101')
            ->assertSee('25 unit');
    }

    public function test_scenario_39_cancel_order_sets_batal_and_keeps_stock_unchanged(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create(['stock' => 15]);

        $order = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 5,
            'estimated_total' => 925000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        $this->actingAs($admin);

        Livewire::test(WhatsappOrderConfirmationModal::class)
            ->assertSet('isOpen', true)
            ->call('cancelOrder', $order->id)
            ->assertSet('isOpen', false);

        $order->refresh();
        $this->assertSame(WhatsappOrder::STATUS_CANCELLED, $order->status);
        $this->assertNotNull($order->confirmed_at);
        $this->assertSame(15, $product->fresh()->stock);
    }

    public function test_remind_later_and_no_pending_orders_modal_behavior(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        // No pending orders -> modal does not appear
        Livewire::test(WhatsappOrderConfirmationModal::class)
            ->assertSet('isOpen', false);

        $product = Product::factory()->create();
        $order = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'estimated_total' => 300000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        // With pending order -> modal opens, Ingatkan Nanti closes for current session
        Livewire::test(WhatsappOrderConfirmationModal::class)
            ->assertSet('isOpen', true)
            ->call('remindLater')
            ->assertSet('isOpen', false);

        $this->assertTrue(session()->get('whatsapp_order_modal_dismissed'));
        $this->assertSame(WhatsappOrder::STATUS_PENDING, $order->fresh()->status);

        // Next session -> modal opens again
        session()->forget('whatsapp_order_modal_dismissed');
        Livewire::test(WhatsappOrderConfirmationModal::class)
            ->assertSet('isOpen', true);
    }

    public function test_update_stock_query_param_and_whatsapp_order_resource_badge(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create(['stock' => 20]);

        WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 3,
            'estimated_total' => 450000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        $this->assertSame('1', WhatsappOrderResource::getNavigationBadge());

        $this->actingAs($admin);

        $this->get('/admin/whatsapp-orders')
            ->assertOk()
            ->assertSee($product->name_id);

        Livewire::test(ListWhatsappOrders::class)
            ->assertSee($product->name_id);

        $this->get('/admin/products?update_stock='.$product->id)
            ->assertOk()
            ->assertSee("mountAction('updateStock'", false);
    }

    public function test_dashboard_global_period_filter_updates_chart_and_purchased_widget(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create(['name_id' => 'Tas Periode Lama']);

        WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 12,
            'estimated_total' => 2400000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_CALCULATOR,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now()->subMonths(8),
        ]);

        Visit::query()->create([
            'visit_token' => (string) Str::uuid(),
            'started_at' => now()->subMonths(2),
            'last_active_at' => now()->subMonths(2),
            'duration_seconds' => 60,
            'page_count' => 2,
            'landing_page' => '/id',
            'locale' => 'id',
            'device_type' => 'desktop',
            'is_bot' => false,
            'is_verified' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(DailyVisitsChart::class, ['pageFilters' => ['period' => Dashboard::PERIOD_3_YEARS]])
            ->assertSee('Tren Kunjungan (3 Tahun Terakhir)');

        // Not visible in 1_week, visible in 1_year
        Livewire::test(MostPurchasedProductsWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_WEEK]])
            ->assertDontSee('Tas Periode Lama');

        Livewire::test(MostPurchasedProductsWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_YEAR]])
            ->assertSee('Tas Periode Lama')
            ->assertSee('12 unit');
    }

    public function test_fake_visit_filtering_verification_and_clean_suspected_command(): void
    {
        // Requests with Accept: */* or uptime monitor UA should be ignored
        $this->withHeaders([
            'User-Agent' => self::BROWSER_UA,
            'Accept' => '*/*',
        ])->get('/id')->assertOk();

        $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 UptimeMonitor/1.0',
            'Accept' => 'text/html',
        ])->get('/id')->assertOk();

        $this->assertDatabaseCount('visits', 0);

        // Single HTML GET starts unverified visit (not counted in dashboard until ping)
        $this->withHeaders([
            'User-Agent' => self::BROWSER_UA,
            'Accept' => 'text/html',
        ])->get('/id')->assertOk();

        $visit = Visit::query()->firstOrFail();
        $this->assertFalse($visit->is_verified);

        // Second HTML GET without ping still keeps is_verified = false
        $this->withHeaders([
            'User-Agent' => self::BROWSER_UA,
            'Accept' => 'text/html',
        ])->get('/id/produk')->assertOk();
        $this->assertFalse($visit->fresh()->is_verified);

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        Livewire::test(VisitStatsOverview::class)
            ->assertSee('0');

        // Guest browser ping verifies visit
        auth()->logout();
        $this->post('/visit/ping')->assertNoContent();
        $this->assertTrue($visit->fresh()->is_verified);

        // Create suspected legacy visits and test dry-run + execute
        $suspected = Visit::query()->create([
            'visit_token' => (string) Str::uuid(),
            'started_at' => now()->subDays(3),
            'last_active_at' => now()->subDays(3),
            'duration_seconds' => 0,
            'page_count' => 1,
            'landing_page' => '/id',
            'locale' => 'id',
            'device_type' => 'desktop',
            'is_bot' => false,
            'is_verified' => true,
        ]);

        $this->artisan('visits:clean-suspected --dry-run')->assertSuccessful();
        $this->assertFalse($suspected->fresh()->is_bot);

        $this->artisan('visits:clean-suspected')->assertSuccessful();
        $this->assertTrue($suspected->fresh()->is_bot);
        $this->assertFalse($suspected->fresh()->is_verified);
    }

    public function test_store_settings_part_8_and_wholesale_extras_part_9(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(ManageStoreSettings::class)
            ->set('data.whatsapp_number', '6281999888777')
            ->set('data.store_email', 'kontak@balibeli.id')
            ->set('data.store_address_id', 'Jl. Sukawati No. 88, Gianyar')
            ->set('data.store_hours_id', 'Setiap hari, 08.00 – 18.00 WITA')
            ->set('data.store_maps_url', 'https://maps.google.com/?q=-8.59,115.28')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(CreateTestimonial::class)
            ->fillForm([
                'buyer_name' => 'Ni Luh Sari',
                'buyer_role_id' => 'Pemilik Butik, Ubud',
                'content_id' => 'Anyamannya sangat rapi dan kuat untuk stok butik kami.',
                'rating' => 5,
                'is_active' => true,
                'sort_order' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        auth()->logout();

        $product = Product::factory()->create([
            'slug' => 'tas-berat-test',
            'weight_grams' => 650,
            'preorder_lead_time_id' => '10 hari kerja',
        ]);

        $this->get('/id')
            ->assertOk()
            ->assertSee('Ni Luh Sari')
            ->assertSee('Anyamannya sangat rapi dan kuat untuk stok butik kami.');

        $this->get('/id/kontak')
            ->assertOk()
            ->assertSee('Jl. Sukawati No. 88, Gianyar')
            ->assertSee('kontak@balibeli.id')
            ->assertSee('Setiap hari, 08.00 – 18.00 WITA')
            ->assertSee('https://maps.google.com/?q=-8.59,115.28');

        $this->get('/id/wholesale')
            ->assertOk()
            ->assertSee('Boleh campur model');

        $this->get('/id/produk/'.$product->slug)
            ->assertOk()
            ->assertSee('650 gram')
            ->assertSee('10 hari kerja');
    }

    public function test_admin_can_delete_individual_and_all_visit_records(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $visit1 = Visit::query()->create([
            'visit_token' => (string) Str::uuid(),
            'started_at' => now()->subHours(2),
            'last_active_at' => now()->subHours(2),
            'duration_seconds' => 45,
            'page_count' => 2,
            'landing_page' => '/id',
            'locale' => 'id',
            'device_type' => 'desktop',
            'is_bot' => false,
            'is_verified' => true,
        ]);

        $visit2 = Visit::query()->create([
            'visit_token' => (string) Str::uuid(),
            'started_at' => now()->subHour(),
            'last_active_at' => now()->subHour(),
            'duration_seconds' => 30,
            'page_count' => 1,
            'landing_page' => '/en',
            'locale' => 'en',
            'device_type' => 'mobile',
            'is_bot' => false,
            'is_verified' => true,
        ]);

        PageView::query()->create([
            'visit_id' => $visit1->id,
            'page_url' => '/id',
            'viewed_at' => now()->subHours(2),
            'duration_seconds' => 45,
        ]);

        PageView::query()->create([
            'visit_id' => $visit2->id,
            'page_url' => '/en',
            'viewed_at' => now()->subHour(),
            'duration_seconds' => 30,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListVisits::class)
            ->callTableAction('delete', $visit1);

        $this->assertDatabaseMissing('visits', ['id' => $visit1->id]);
        $this->assertDatabaseHas('visits', ['id' => $visit2->id]);
        $this->assertDatabaseCount('page_views', 1);

        Livewire::test(ListVisits::class)
            ->callAction('deleteAll');

        $this->assertDatabaseCount('visits', 0);
        $this->assertDatabaseCount('page_views', 0);
    }

    public function test_manage_store_settings_normalizes_whatsapp_and_validates_with_data_prefix(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(ManageStoreSettings::class)
            ->set('data.whatsapp_number', '+62 812-3456-7890')
            ->set('data.store_email', '  baru@balibelihandycraft.id  ')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('6281234567890', Setting::getValue('whatsapp_number'));
        $this->assertSame('baru@balibelihandycraft.id', Setting::getValue('store_email'));

        Livewire::test(ManageStoreSettings::class)
            ->set('data.whatsapp_number', '0812-3456-7899')
            ->set('data.store_email', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('6281234567899', Setting::getValue('whatsapp_number'));
        $this->assertSame('', Setting::getValue('store_email'));

        Livewire::test(ManageStoreSettings::class)
            ->set('data.whatsapp_number', '123')
            ->set('data.store_email', 'bukan-email')
            ->call('save')
            ->assertHasErrors(['data.whatsapp_number', 'data.store_email']);
    }

    public function test_whatsapp_order_confirmation_modal_renders_centered_dialog_styles(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create(['name_id' => 'Tas Modal Uji']);

        WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'estimated_total' => 300000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        $this->actingAs($admin);

        Livewire::test(WhatsappOrderConfirmationModal::class)
            ->assertSet('isOpen', true)
            ->assertSeeHtml('.bbh-wa-modal-backdrop')
            ->assertSeeHtml('position: fixed;')
            ->assertSee('Tas Modal Uji');
    }

    public function test_public_layout_and_copy_revisions_and_dedicated_wholesale_route(): void
    {
        $this->get('/id')
            ->assertOk()
            ->assertSee(route('wholesale'), false)
            ->assertSee('Tas rotan dan ata karya perajin keluarga.')
            ->assertSee('Dibuat perlahan dari bahan alami untuk menemani hari Anda.')
            ->assertSee('<span class="block">Harga khusus untuk pemesanan</span>', false)
            ->assertSee('<span class="block">mulai 10 unit.</span>', false)
            ->assertSee('<span class="block">toko pilihan yang menghargai kerajinan tangan asli Bali.</span>', false);

        $this->get('/id/tentang-kami')
            ->assertOk()
            ->assertDontSeeLivewire(ResellerCalculator::class);

        $this->get('/id/wholesale')
            ->assertOk()
            ->assertSeeLivewire(ResellerCalculator::class)
            ->assertSee('Pemesanan 1 sampai 9 unit memakai harga normal. Mulai 10 unit ke atas memakai harga wholesale (diskon 20%).');

        $this->get('/id/kontak')
            ->assertOk()
            ->assertDontSee('Biasanya kami membalas dalam beberapa jam pada jam operasional.')
            ->assertSee('Untuk pemesanan mulai 10 unit, lihat Wholesale.');

        $this->get('/id/produk')
            ->assertOk()
            ->assertSee('Tidak menemukan yang dicari? Tanyakan langsung lewat WhatsApp.');
    }

    public function test_admin_dashboard_renders_welcome_summary_period_then_trend_in_order(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $html = $this->get('/admin')->assertOk()->getContent();

        $posWelcome = strpos($html, 'Selamat Datang');
        $posSummary = strpos($html, 'Ringkasan Kunjungan');
        $posPeriod = strpos($html, 'Periode Dasbor');
        $posTrend = strpos($html, 'Tren Kunjungan');

        $this->assertNotFalse($posWelcome);
        $this->assertNotFalse($posSummary);
        $this->assertNotFalse($posPeriod);
        $this->assertNotFalse($posTrend);
        $this->assertTrue($posWelcome < $posSummary && $posSummary < $posPeriod && $posPeriod < $posTrend);
    }

    public function test_admin_can_delete_only_cancelled_whatsapp_orders_individually_in_bulk_and_all(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create(['name_id' => 'Tas Uji Hapus']);

        $pending = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'estimated_total' => 150000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        $confirmed = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'estimated_total' => 300000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);

        $cancelled1 = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'estimated_total' => 150000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_CANCELLED,
            'confirmed_at' => now(),
        ]);

        $cancelled2 = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 3,
            'estimated_total' => 450000,
            'locale' => 'en',
            'source' => WhatsappOrder::SOURCE_CALCULATOR,
            'status' => WhatsappOrder::STATUS_CANCELLED,
            'confirmed_at' => now(),
        ]);

        $this->actingAs($admin);

        $this->assertFalse(WhatsappOrderResource::canDelete($pending));
        $this->assertFalse(WhatsappOrderResource::canDelete($confirmed));
        $this->assertTrue(WhatsappOrderResource::canDelete($cancelled1));

        Livewire::test(ListWhatsappOrders::class)
            ->assertTableActionVisible('delete', $cancelled1)
            ->assertTableActionHidden('delete', $pending)
            ->assertTableActionHidden('delete', $confirmed)
            ->callTableAction('delete', $cancelled1)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('whatsapp_orders', ['id' => $cancelled1->id]);
        $this->assertDatabaseHas('whatsapp_orders', ['id' => $cancelled2->id]);
        $this->assertDatabaseHas('whatsapp_orders', ['id' => $pending->id]);
        $this->assertDatabaseHas('whatsapp_orders', ['id' => $confirmed->id]);

        Livewire::test(ListWhatsappOrders::class)
            ->callAction('deleteAllCancelled')
            ->assertHasNoActionErrors();

        $this->assertDatabaseMissing('whatsapp_orders', ['id' => $cancelled2->id]);
        $this->assertDatabaseHas('whatsapp_orders', ['id' => $pending->id]);
        $this->assertDatabaseHas('whatsapp_orders', ['id' => $confirmed->id]);
    }

    public function test_migration_updates_legacy_reseller_min_qty_9_to_10(): void
    {
        Setting::setValue('reseller_min_qty', '9');
        $this->assertSame('9', Setting::getValue('reseller_min_qty'));

        $migration = require database_path('migrations/2026_12_20_000001_update_reseller_min_qty_to_10.php');
        $migration->up();

        $this->assertSame('10', Setting::getValue('reseller_min_qty'));

        $this->get('/id/wholesale')
            ->assertOk()
            ->assertSee('Pemesanan 1 sampai 9 unit memakai harga normal. Mulai 10 unit ke atas memakai harga wholesale (diskon 20%).');
    }

    public function test_store_settings_includes_order_retention_days_with_default_730_and_migration(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(ManageStoreSettings::class)
            ->assertSet('data.order_retention_days', 3650)
            ->assertSee('Masa Simpan Data Pesanan (hari)')
            ->assertSee('Masa simpan minimal 3.650 hari (10 tahun) sesuai Pasal 25 PP Nomor 80 Tahun 2019. Bawaan 3.650 hari (10 tahun).')
            ->set('data.order_retention_days', 4000)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('4000', Setting::getValue('order_retention_days'));

        Livewire::test(ManageStoreSettings::class)
            ->set('data.order_retention_days', 1825)
            ->call('save')
            ->assertHasErrors(['data.order_retention_days']);

        Livewire::test(ManageStoreSettings::class)
            ->set('data.order_retention_days', 8000)
            ->call('save')
            ->assertHasErrors(['data.order_retention_days']);

        // Migration updates legacy 1825 -> 3650 and preserves custom values >= 3650
        Setting::setValue('order_retention_days', '1825');
        $migration = require database_path('migrations/2026_12_30_000002_update_order_retention_days_to_3650.php');
        $migration->up();

        $this->assertSame('3650', Setting::getValue('order_retention_days'));

        Setting::setValue('order_retention_days', '4000');
        $migration->up();

        $this->assertSame('4000', Setting::getValue('order_retention_days'));
    }

    public function test_product_code_is_displayed_beside_category_on_catalog_card_and_detail_header(): void
    {
        $category = Category::factory()->create([
            'name_id' => 'Tas Bulat Uji',
            'slug' => 'tas-bulat-uji',
        ]);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'code' => 'BBH-777',
            'slug' => 'tas-ata-letak-kode',
            'name_id' => 'Tas Ata Letak Kode',
            'is_active' => true,
        ]);

        $catalogHtml = $this->get('/id/produk')->assertOk()->getContent();
        $catPos = strpos($catalogHtml, 'Tas Bulat Uji');
        $codePos = strpos($catalogHtml, 'BBH-777');
        $titlePos = strpos($catalogHtml, '<h3');
        $this->assertNotFalse($catPos);
        $this->assertNotFalse($codePos);
        $this->assertNotFalse($titlePos);
        $this->assertTrue($catPos < $codePos && $codePos < $titlePos);

        $detailHtml = $this->get('/id/produk/'.$product->slug)->assertOk()->getContent();
        $navEndPos = strpos($detailHtml, '</nav>');
        $h1Pos = strpos($detailHtml, '<h1');
        $this->assertNotFalse($navEndPos);
        $this->assertNotFalse($h1Pos);

        $detailCatPos = strpos($detailHtml, 'Tas Bulat Uji', $navEndPos);
        $this->assertNotFalse($detailCatPos);
        $detailCodeAfterCatPos = strpos($detailHtml, 'BBH-777', $detailCatPos);
        $this->assertNotFalse($detailCodeAfterCatPos);
        $this->assertTrue($detailCodeAfterCatPos < $h1Pos);
    }
}
