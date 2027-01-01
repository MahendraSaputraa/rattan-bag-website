<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ManageStoreSettings;
use App\Filament\Resources\WhatsappOrderResource;
use App\Filament\Resources\WhatsappOrderResource\Pages\ListWhatsappOrders;
use App\Filament\Support\FormPenjualan;
use App\Filament\Widgets\MostPurchasedProductsWidget;
use App\Filament\Widgets\PendapatanWidget;
use App\Livewire\Admin\WhatsappOrderConfirmationModal;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\WhatsappOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class RevisionDecember30SalesTest extends TestCase
{
    use RefreshDatabase;

    public function test_item_1_whatsapp_orders_table_has_sales_columns_and_no_pii_columns(): void
    {
        $columns = Schema::getColumnListing('whatsapp_orders');

        $this->assertContains('total_paid', $columns);
        $this->assertContains('sold_at', $columns);
        $this->assertContains('sales_note', $columns);

        foreach (['name', 'phone', 'email', 'ip', 'ip_address', 'user_agent'] as $forbidden) {
            $this->assertNotContains($forbidden, $columns);
        }
    }

    public function test_item_2_jadi_beli_in_table_records_deal_price_preserves_estimate_and_keeps_product_price_unchanged(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create([
            'code' => 'BG1103AT',
            'name_id' => 'Tas Anyaman Ata Kendang Batok',
            'price' => 150000,
            'stock' => 25,
        ]);

        $order = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 10,
            'estimated_total' => 1200000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_CALCULATOR,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListWhatsappOrders::class)
            ->assertTableActionVisible('jadiBeli', $order)
            ->assertTableActionHidden('ubahPenjualan', $order)
            ->assertTableActionHidden('batalkanPenjualan', $order)
            ->callTableAction('jadiBeli', $order, data: [
                'quantity' => 10,
                'total_paid' => 1100000,
                'sold_at' => now()->toDateString(),
                'sales_note' => 'Diskon tambahan dari pemilik',
                'kurangi_stok' => true,
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified('Penjualan tersimpan');

        $order->refresh();
        $this->assertSame(WhatsappOrder::STATUS_CONFIRMED, $order->status);
        $this->assertSame(10, $order->quantity);
        $this->assertSame(10, $order->stock_deducted);
        $this->assertSame(1200000, $order->estimated_total);
        $this->assertSame(1100000, $order->total_paid);
        $this->assertSame(now()->toDateString(), $order->sold_at?->toDateString());
        $this->assertSame('Diskon tambahan dari pemilik', $order->sales_note);
        $this->assertNotNull($order->confirmed_at);

        // Product catalog price remains untouched and stock is automatically deducted
        $this->assertSame(150000, $product->fresh()->price);
        $this->assertSame(15, $product->fresh()->stock);

        // PendapatanWidget counts deal price Rp 1.100.000, not Rp 1.200.000
        Livewire::test(PendapatanWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_WEEK]])
            ->assertSee('Total Pendapatan Penjualan')
            ->assertSee('Rp 1.100.000')
            ->assertDontSee('Rp 1.200.000')
            ->assertSee('Penjualan Tercatat')
            ->assertSee('1');
    }

    public function test_item_2_dashboard_confirmation_modal_opens_sales_form_and_validates_inputs(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create([
            'code' => 'BG1103AT',
            'name_id' => 'Tas Anyaman Ata Kendang Batok',
            'price' => 150000,
            'stock' => 20,
        ]);

        $order = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 10,
            'estimated_total' => 1200000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_CALCULATOR,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        $this->actingAs($admin);

        // Clicking Jadi Beli opens Catat Penjualan form; Batal returns without confirming
        Livewire::test(WhatsappOrderConfirmationModal::class)
            ->assertSet('isOpen', true)
            ->call('startConfirmOrder', $order->id)
            ->assertSet('confirmingOrderId', $order->id)
            ->assertSet('saleQuantity', 10)
            ->assertSet('saleTotalPaid', 1200000)
            ->assertSee('Catat Penjualan')
            ->assertSee('Rp 1.200.000')
            ->call('cancelSaleForm')
            ->assertSet('confirmingOrderId', null);

        $this->assertSame(WhatsappOrder::STATUS_PENDING, $order->fresh()->status);

        // Rejects invalid inputs (0 qty, negative total, future date, note > 150 chars)
        Livewire::test(WhatsappOrderConfirmationModal::class)
            ->call('startConfirmOrder', $order->id)
            ->set('saleQuantity', 0)
            ->set('saleTotalPaid', -1000)
            ->set('saleSoldAt', now()->addDay()->toDateString())
            ->set('saleNote', str_repeat('a', 151))
            ->call('confirmOrder')
            ->assertHasErrors(['saleQuantity', 'saleTotalPaid', 'saleSoldAt', 'saleNote']);

        $this->assertSame(WhatsappOrder::STATUS_PENDING, $order->fresh()->status);

        // Valid submission saves deal price & updated qty, shows stock reminder
        Livewire::test(WhatsappOrderConfirmationModal::class)
            ->call('startConfirmOrder', $order->id)
            ->set('saleQuantity', 8)
            ->set('saleTotalPaid', 950000)
            ->set('saleSoldAt', now()->toDateString())
            ->set('saleNote', 'Negosiasi chat WA')
            ->call('confirmOrder')
            ->assertHasNoErrors()
            ->assertDispatched('whatsapp-order-updated')
            ->assertSee('Stok Tas Anyaman Ata Kendang Batok berkurang 8 unit. Sisa stok 12 unit.');

        $order->refresh();
        $this->assertSame(WhatsappOrder::STATUS_CONFIRMED, $order->status);
        $this->assertSame(8, $order->quantity);
        $this->assertSame(8, $order->stock_deducted);
        $this->assertSame(1200000, $order->estimated_total);
        $this->assertSame(950000, $order->total_paid);
        $this->assertSame('Negosiasi chat WA', $order->sales_note);
        $this->assertSame(12, $product->fresh()->stock);
    }

    public function test_item_3_edit_and_cancel_confirmed_sale_updates_dashboard_revenue_and_best_sellers(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create([
            'name_id' => 'Tas Ata Ubah Batal',
            'price' => 100000,
            'is_active' => true,
        ]);

        $order = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 5,
            'estimated_total' => 500000,
            'total_paid' => 450000,
            'sold_at' => now()->toDateString(),
            'sales_note' => 'Awal',
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);

        $this->actingAs($admin);

        // Edit deal price from 450.000 -> 480.000 and quantity 5 -> 6
        Livewire::test(ListWhatsappOrders::class)
            ->assertTableActionHidden('jadiBeli', $order)
            ->assertTableActionVisible('ubahPenjualan', $order)
            ->assertTableActionVisible('batalkanPenjualan', $order)
            ->callTableAction('ubahPenjualan', $order, data: [
                'quantity' => 6,
                'total_paid' => 480000,
                'sold_at' => now()->toDateString(),
                'sales_note' => 'Revisi salah ketik',
            ])
            ->assertHasNoTableActionErrors();

        $order->refresh();
        $this->assertSame(6, $order->quantity);
        $this->assertSame(480000, $order->total_paid);
        $this->assertSame('Revisi salah ketik', $order->sales_note);

        Livewire::test(PendapatanWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_WEEK]])
            ->assertSee('Rp 480.000')
            ->assertSee('1');

        // Cancel confirmed sale -> excluded from revenue, dashboard best sellers, and homepage best sellers
        Livewire::test(ListWhatsappOrders::class)
            ->callTableAction('batalkanPenjualan', $order)
            ->assertHasNoTableActionErrors();

        $order->refresh();
        $this->assertSame(WhatsappOrder::STATUS_CANCELLED, $order->status);
        $this->assertTrue(WhatsappOrderResource::canDelete($order));

        Livewire::test(PendapatanWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_WEEK]])
            ->assertSee('Rp 0')
            ->assertSee('0');

        Livewire::test(MostPurchasedProductsWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_WEEK]])
            ->assertDontSee('Tas Ata Ubah Batal');

        $this->get('/id')
            ->assertOk()
            ->assertDontSee('Produk Paling Banyak Dibeli');
    }

    public function test_item_4_and_5_manual_sale_from_store_adds_revenue_best_sellers_and_displays_table_columns(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Kotak Tisu Bulat Anyaman Ata',
            'price' => 100000,
            'stock' => 15,
            'is_active' => true,
        ]);

        // Helper safety checks
        $this->assertSame(0, FormPenjualan::hargaNormal(null, 5));
        $this->assertSame(0, FormPenjualan::hargaNormal(999999, 2));
        $this->assertSame(100000, FormPenjualan::hargaNormal($product->id, 0));
        $this->assertSame(200000, FormPenjualan::hargaNormal($product->id, 2));

        $this->actingAs($admin);

        Livewire::test(ListWhatsappOrders::class)
            ->callAction('tambahPenjualan', data: [
                'product_id' => $product->id,
                'source' => WhatsappOrder::SOURCE_STORE,
                'quantity' => 2,
                'sold_at' => now()->toDateString(),
                'total_paid' => 200000,
                'sales_note' => 'Beli langsung di bengkel',
                'kurangi_stok' => true,
            ])
            ->assertHasNoActionErrors()
            ->assertNotified('Penjualan tersimpan');

        $this->assertDatabaseHas('whatsapp_orders', [
            'product_id' => $product->id,
            'quantity' => 2,
            'stock_deducted' => 2,
            'estimated_total' => 200000,
            'total_paid' => 200000,
            'source' => WhatsappOrder::SOURCE_STORE,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'sales_note' => 'Beli langsung di bengkel',
            'locale' => 'id',
        ]);

        // Stock deducted automatically and catalog price untouched
        $this->assertSame(13, $product->fresh()->stock);
        $this->assertSame(100000, $product->fresh()->price);

        // Menu & page title + new columns & source badge
        $this->assertSame('Pesanan & Penjualan', WhatsappOrderResource::getModelLabel());
        $this->assertSame('Pesanan & Penjualan', WhatsappOrderResource::getPluralModelLabel());

        $this->get('/admin/whatsapp-orders')
            ->assertOk()
            ->assertSee('Pesanan &amp; Penjualan', false)
            ->assertSee('Tambah Penjualan')
            ->assertSee('Total Dibayar')
            ->assertSee('Tanggal Penjualan')
            ->assertSee('Catatan')
            ->assertSee('Kotak Tisu Bulat Anyaman Ata')
            ->assertSee('Rp 200.000')
            ->assertSee('Toko')
            ->assertSee('Beli langsung di bengkel');

        // Revenue widget & MostPurchasedProductsWidget & Homepage Best Sellers
        Livewire::test(PendapatanWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_WEEK]])
            ->assertSee('Rp 200.000')
            ->assertSee('1');

        Livewire::test(MostPurchasedProductsWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_WEEK]])
            ->assertSee('Kotak Tisu Bulat Anyaman Ata')
            ->assertSee('2 unit');

        $this->get('/id')
            ->assertOk()
            ->assertSee('Produk Paling Banyak Dibeli')
            ->assertSee('Kotak Tisu Bulat Anyaman Ata');
    }

    public function test_item_6_revenue_and_most_purchased_follow_all_four_dashboard_periods_using_sold_at(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $pWeek = Product::factory()->create(['name_id' => 'Produk Minggu Ini', 'price' => 100000]);
        $pSixMonths = Product::factory()->create(['name_id' => 'Produk Enam Bulan', 'price' => 100000]);
        $pYear = Product::factory()->create(['name_id' => 'Produk Satu Tahun', 'price' => 100000]);
        $pThreeYears = Product::factory()->create(['name_id' => 'Produk Tiga Tahun', 'price' => 100000]);

        // Confirmed sales across 4 periods (note confirmed_at is now() to prove sold_at drives period filtering)
        WhatsappOrder::query()->create([
            'product_id' => $pWeek->id,
            'quantity' => 1,
            'estimated_total' => 120000,
            'total_paid' => 100000,
            'sold_at' => now()->subDays(2)->toDateString(),
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);
        WhatsappOrder::query()->create([
            'product_id' => $pSixMonths->id,
            'quantity' => 2,
            'estimated_total' => 250000,
            'total_paid' => 200000,
            'sold_at' => now()->subMonths(2)->toDateString(),
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_STORE,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);
        WhatsappOrder::query()->create([
            'product_id' => $pYear->id,
            'quantity' => 4,
            'estimated_total' => 500000,
            'total_paid' => 400000,
            'sold_at' => now()->subMonths(9)->toDateString(),
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_INSTAGRAM,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);
        WhatsappOrder::query()->create([
            'product_id' => $pThreeYears->id,
            'quantity' => 8,
            'estimated_total' => 900000,
            'total_paid' => 800000,
            'sold_at' => now()->subMonths(20)->toDateString(),
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_WHATSAPP,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);

        // Pending and cancelled orders must never be counted in revenue
        WhatsappOrder::query()->create([
            'product_id' => $pWeek->id,
            'quantity' => 10,
            'estimated_total' => 9999999,
            'total_paid' => 9999999,
            'sold_at' => now()->toDateString(),
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);
        WhatsappOrder::query()->create([
            'product_id' => $pWeek->id,
            'quantity' => 10,
            'estimated_total' => 8888888,
            'total_paid' => 8888888,
            'sold_at' => now()->toDateString(),
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_CANCELLED,
            'confirmed_at' => now(),
        ]);

        $this->actingAs($admin);

        Livewire::test(PendapatanWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_WEEK]])
            ->assertSee('Rp 100.000')
            ->assertSee('1');

        Livewire::test(PendapatanWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_6_MONTHS]])
            ->assertSee('Rp 300.000')
            ->assertSee('2');

        Livewire::test(PendapatanWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_YEAR]])
            ->assertSee('Rp 700.000')
            ->assertSee('3');

        Livewire::test(PendapatanWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_3_YEARS]])
            ->assertSee('Rp 1.500.000')
            ->assertSee('4');

        // MostPurchasedProductsWidget uses sold_at (even though confirmed_at is now())
        Livewire::test(MostPurchasedProductsWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_WEEK]])
            ->assertSee('Produk Minggu Ini')
            ->assertDontSee('Produk Enam Bulan')
            ->assertDontSee('Produk Satu Tahun')
            ->assertDontSee('Produk Tiga Tahun');

        Livewire::test(MostPurchasedProductsWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_3_YEARS]])
            ->assertSee('Produk Minggu Ini')
            ->assertSee('Produk Enam Bulan')
            ->assertSee('Produk Satu Tahun')
            ->assertSee('Produk Tiga Tahun');

        // Dashboard renders PendapatanWidget below Ringkasan Kunjungan & Periode Dasbor
        $html = $this->get('/admin')->assertOk()->getContent();
        $posSummary = strpos($html, 'Ringkasan Kunjungan');
        $posPeriod = strpos($html, 'Periode Dasbor');
        $posRevenue = strpos($html, 'Total Pendapatan Penjualan');
        $posTrend = strpos($html, 'Tren Kunjungan');

        $this->assertNotFalse($posSummary);
        $this->assertNotFalse($posPeriod);
        $this->assertNotFalse($posRevenue);
        $this->assertNotFalse($posTrend);
        $this->assertTrue($posSummary < $posPeriod && $posPeriod < $posRevenue && $posRevenue < $posTrend);
    }

    public function test_item_7_retention_3650_days_validation_migration_and_bilingual_privacy_policy(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(ManageStoreSettings::class)
            ->assertSet('data.order_retention_days', 3650)
            ->set('data.order_retention_days', 3649)
            ->call('save')
            ->assertHasErrors(['data.order_retention_days']);

        Livewire::test(ManageStoreSettings::class)
            ->set('data.order_retention_days', 3650)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('3650', Setting::getValue('order_retention_days'));

        // Migration upgrades < 3650 to 3650 and keeps >= 3650 intact
        Setting::setValue('order_retention_days', '1825');
        $migration = require database_path('migrations/2026_12_30_000002_update_order_retention_days_to_3650.php');
        $migration->up();
        $this->assertSame('3650', Setting::getValue('order_retention_days'));

        Setting::setValue('order_retention_days', '4500');
        $migration->up();
        $this->assertSame('4500', Setting::getValue('order_retention_days'));

        // Bilingual privacy policy text
        Setting::setValue('order_retention_days', '3650');

        $this->get('/id/kebijakan-privasi')
            ->assertOk()
            ->assertSee('Kami mencatat produk, jumlah, estimasi harga, total yang dibayar, sumber, status, dan tanggal penjualan. Nama dan nomor telepon pembeli tidak disimpan. Data ini disimpan selama 10 tahun untuk pencatatan penjualan.')
            ->assertSee('3.650 hari (10 tahun)');

        $this->get('/en/kebijakan-privasi')
            ->assertOk()
            ->assertSee('We record the product, quantity, estimated price, amount paid, source, status, and date of sale. Buyer names and phone numbers are not stored. This data is kept for 10 years for sales records.')
            ->assertSee('3,650 days (10 years)');
    }

    public function test_non_admin_cannot_confirm_order_via_modal_and_zero_total_paid_is_allowed(): void
    {
        $nonAdmin = User::factory()->nonAdmin()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create(['price' => 100000]);

        $order = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'estimated_total' => 100000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        // Non-admin blocked
        $this->actingAs($nonAdmin);
        Livewire::test(WhatsappOrderConfirmationModal::class)
            ->assertSet('isOpen', false)
            ->call('startConfirmOrder', $order->id)
            ->assertSet('confirmingOrderId', null);

        $this->assertSame(WhatsappOrder::STATUS_PENDING, $order->fresh()->status);

        // Admin can record total_paid = 0 (e.g., promo / complimentary) and XSS note is escaped
        $this->actingAs($admin);
        Livewire::test(ListWhatsappOrders::class)
            ->callTableAction('jadiBeli', $order, data: [
                'quantity' => 1,
                'total_paid' => 0,
                'sold_at' => now()->toDateString(),
                'sales_note' => '<script>alert("xss")</script>',
            ])
            ->assertHasNoTableActionErrors();

        $order->refresh();
        $this->assertSame(0, $order->total_paid);

        $this->get('/admin/whatsapp-orders')
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false);
    }

    public function test_numeric_upper_bounds_overflow_guard_legacy_alignment_reactive_autofill_and_source_filter(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create([
            'name_id' => 'Tas Uji Batas',
            'price' => 150000,
        ]);

        // Overflow guard on hargaNormal
        $this->assertSame(
            FormPenjualan::MAX_QUANTITY * 150000,
            FormPenjualan::hargaNormal($product->id, 999999999999999)
        );

        $pending = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'estimated_total' => 150000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        $this->actingAs($admin);

        // Modal rejects quantity and total_paid above upper bounds
        Livewire::test(WhatsappOrderConfirmationModal::class)
            ->call('startConfirmOrder', $pending->id)
            ->set('saleQuantity', FormPenjualan::MAX_QUANTITY + 1)
            ->set('saleTotalPaid', FormPenjualan::MAX_TOTAL_PAID + 1)
            ->call('confirmOrder')
            ->assertHasErrors(['saleQuantity', 'saleTotalPaid']);

        // Table action rejects quantity above upper bound
        Livewire::test(ListWhatsappOrders::class)
            ->callTableAction('jadiBeli', $pending, data: [
                'quantity' => FormPenjualan::MAX_QUANTITY + 1,
                'total_paid' => 150000,
                'sold_at' => now()->toDateString(),
            ])
            ->assertHasTableActionErrors(['quantity']);

        // Reactive autofill in Tambah Penjualan computes hargaNormal when product & quantity change
        Livewire::test(ListWhatsappOrders::class)
            ->mountAction('tambahPenjualan')
            ->set('mountedActions.0.data.product_id', $product->id)
            ->set('mountedActions.0.data.quantity', 3)
            ->assertSet('mountedActions.0.data.total_paid', 450000);

        // Legacy confirmed order (sold_at = null, confirmed_at today) is aligned across both widgets
        $legacy = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'estimated_total' => 300000,
            'total_paid' => null,
            'sold_at' => null,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);

        Livewire::test(PendapatanWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_WEEK]])
            ->assertSee('Rp 0')
            ->assertSee('1');

        Livewire::test(MostPurchasedProductsWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_WEEK]])
            ->assertSee('Tas Uji Batas')
            ->assertSee('2 unit');

        // Moving sold_at via ubahPenjualan outside 1_week removes it from both widgets & refreshes on event
        Livewire::test(ListWhatsappOrders::class)
            ->callTableAction('ubahPenjualan', $legacy, data: [
                'quantity' => 2,
                'total_paid' => 280000,
                'sold_at' => now()->subMonths(2)->toDateString(),
                'sales_note' => 'Dipindah ke 2 bulan lalu',
            ])
            ->assertHasNoTableActionErrors();

        Livewire::test(PendapatanWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_WEEK]])
            ->dispatch('whatsapp-order-updated')
            ->assertSee('Rp 0')
            ->assertSee('0');

        Livewire::test(PendapatanWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_6_MONTHS]])
            ->assertSee('Rp 280.000')
            ->assertSee('1');

        Livewire::test(MostPurchasedProductsWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_WEEK]])
            ->assertDontSee('Tas Uji Batas');

        // Table source filter works for manual sources
        $igSale = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'estimated_total' => 150000,
            'total_paid' => 140000,
            'sold_at' => now()->toDateString(),
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_INSTAGRAM,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);

        Livewire::test(ListWhatsappOrders::class)
            ->filterTable('source', WhatsappOrder::SOURCE_INSTAGRAM)
            ->assertCanSeeTableRecords([$igSale])
            ->assertCanNotSeeTableRecords([$legacy, $pending]);
    }
}
