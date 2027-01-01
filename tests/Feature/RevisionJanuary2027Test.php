<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ManageStoreSettings;
use App\Filament\Pages\ManageWholesaleSettings;
use App\Filament\Resources\ActivityLogResource;
use App\Filament\Resources\ActivityLogResource\Pages\ListActivityLogs;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Filament\Resources\TestimonialResource;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\UserResource\Pages\ManageUsers;
use App\Filament\Resources\VisitResource;
use App\Filament\Resources\VisitResource\Pages\ListVisits;
use App\Filament\Resources\WhatsappOrderResource;
use App\Filament\Resources\WhatsappOrderResource\Pages\ListWhatsappOrders;
use App\Filament\Widgets\MostViewedProductsWidget;
use App\Livewire\Admin\WhatsappOrderConfirmationModal;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\PageView;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\Visit;
use App\Models\WhatsappOrder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class RevisionJanuary2027Test extends TestCase
{
    use RefreshDatabase;

    public function test_1_1_most_viewed_products_excludes_zero_second_views_and_follows_dashboard_period(): void
    {
        $owner = User::factory()->create();
        $zeroSecProduct = Product::factory()->create(['name_id' => 'Produk Nol Detik']);
        $recentProduct = Product::factory()->create(['name_id' => 'Produk Minggu Ini']);
        $oldProduct = Product::factory()->create(['name_id' => 'Produk Enam Bulan Lalu']);

        $visit = Visit::query()->create([
            'visit_token' => (string) Str::uuid(),
            'started_at' => now(),
            'last_active_at' => now(),
            'duration_seconds' => 120,
            'page_count' => 3,
            'landing_page' => '/id',
            'locale' => 'id',
            'device_type' => 'desktop',
            'is_bot' => false,
            'is_verified' => true,
        ]);

        PageView::query()->create([
            'visit_id' => $visit->id,
            'product_id' => $zeroSecProduct->id,
            'page_url' => '/id/produk/'.$zeroSecProduct->slug,
            'viewed_at' => now(),
            'duration_seconds' => 0,
        ]);
        PageView::query()->create([
            'visit_id' => $visit->id,
            'product_id' => $recentProduct->id,
            'page_url' => '/id/produk/'.$recentProduct->slug,
            'viewed_at' => now()->subDay(),
            'duration_seconds' => 35,
        ]);
        PageView::query()->create([
            'visit_id' => $visit->id,
            'product_id' => $oldProduct->id,
            'page_url' => '/id/produk/'.$oldProduct->slug,
            'viewed_at' => now()->subMonths(3),
            'duration_seconds' => 45,
        ]);

        $this->actingAs($owner);

        Livewire::test(MostViewedProductsWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_1_WEEK]])
            ->assertSee('Produk Paling Sering Dilihat (1 Minggu Terakhir)')
            ->assertSee('Produk Minggu Ini')
            ->assertDontSee('Produk Nol Detik')
            ->assertDontSee('Produk Enam Bulan Lalu');

        Livewire::test(MostViewedProductsWidget::class, ['pageFilters' => ['period' => Dashboard::PERIOD_6_MONTHS]])
            ->assertSee('Produk Paling Sering Dilihat (6 Bulan Terakhir)')
            ->assertSee('Produk Minggu Ini')
            ->assertSee('Produk Enam Bulan Lalu')
            ->assertDontSee('Produk Nol Detik');
    }

    public function test_1_2_and_1_3_updated_privacy_policy_and_general_product_copy_in_both_languages(): void
    {
        $product = Product::factory()->create(['slug' => 'kotak-tisu-uji', 'is_active' => true]);

        $this->get('/id/kebijakan-privasi')
            ->assertOk()
            ->assertSee('Mengacu pada UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi')
            ->assertSee('Nama dan kota hanya tersimpan bila Anda sendiri mengirim testimoni.')
            ->assertSee('Testimoni disimpan sampai dihapus admin atau sampai Anda meminta penghapusannya.')
            ->assertSee('Untuk testimoni, Anda dapat meminta salinan, perbaikan, atau penghapusan nama, kota, isi, dan foto Anda melalui WhatsApp.');

        $this->get('/en/kebijakan-privasi')
            ->assertOk()
            ->assertSee('With reference to Law No. 27 of 2022 on Personal Data Protection')
            ->assertSee('Your name and city are stored only if you submit a testimonial.')
            ->assertSee('Testimonials are kept until removed by the admin or until you ask us to delete them.');

        $this->get('/id/produk')
            ->assertOk()
            ->assertSee('Cari produk...')
            ->assertSee('Tas anyaman rotan dan ata, perlengkapan rumah, serta aksesori karya perajin di Bali.');

        $this->get('/id/produk/'.$product->slug)
            ->assertOk()
            ->assertSee('Cerita &amp; Proses Pembuatan', false)
            ->assertSee('hindari merendam produk dalam air.');

        $this->get('/en/produk/'.$product->slug)
            ->assertOk()
            ->assertSee('Story &amp; Making Process', false)
            ->assertSee('avoid soaking the product in water.');
    }

    public function test_1_4_and_1_5_admin_profile_is_enabled_and_testimonial_table_shows_date(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);

        $this->assertTrue(Filament::getPanel('admin')->hasProfile());
        $this->get('/admin/profile')->assertOk();

        Testimonial::query()->create([
            'buyer_name' => 'Ni Wayan Uji',
            'rating' => 5,
            'content_id' => 'Testimoni tanggal tampil di tabel admin.',
            'status' => Testimonial::STATUS_APPROVED,
            'is_active' => true,
        ]);

        $this->get('/admin/testimonials')
            ->assertOk()
            ->assertSee('Tanggal')
            ->assertSee('Ni Wayan Uji');
    }

    public function test_1_6_product_with_orders_cannot_be_deleted_via_model_or_policy(): void
    {
        $owner = User::factory()->create();
        $productWithOrder = Product::factory()->create(['name_id' => 'Produk Punya Pesanan']);
        $productWithoutOrder = Product::factory()->create(['name_id' => 'Produk Tanpa Pesanan']);

        WhatsappOrder::query()->create([
            'product_id' => $productWithOrder->id,
            'quantity' => 1,
            'estimated_total' => 150000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        $this->actingAs($owner);

        $this->assertFalse(ProductResource::canDelete($productWithOrder));
        $this->assertTrue(ProductResource::canDelete($productWithoutOrder));
        $this->assertFalse($productWithOrder->delete());
        $this->assertDatabaseHas('products', ['id' => $productWithOrder->id]);

        Livewire::test(ListProducts::class)
            ->assertTableActionHidden('delete', $productWithOrder)
            ->assertTableActionVisible('delete', $productWithoutOrder);
    }

    public function test_2_1_automatic_stock_deduction_adjustment_preorder_and_cancel_restoration(): void
    {
        $owner = User::factory()->create();
        $product = Product::factory()->create([
            'name_id' => 'Tas Stok Otomatis',
            'price' => 150000,
            'stock' => 10,
        ]);

        $this->actingAs($owner);

        // Tambah Penjualan 4 unit with kurangi_stok = true -> stock 10 -> 6
        Livewire::test(ListWhatsappOrders::class)
            ->callAction('tambahPenjualan', data: [
                'product_id' => $product->id,
                'source' => WhatsappOrder::SOURCE_STORE,
                'quantity' => 4,
                'sold_at' => now()->toDateString(),
                'total_paid' => 600000,
                'kurangi_stok' => true,
            ])
            ->assertHasNoActionErrors();

        $order = WhatsappOrder::query()->firstOrFail();
        $this->assertSame(4, $order->stock_deducted);
        $this->assertSame(6, $product->fresh()->stock);

        // Edit quantity 4 -> 6 -> stock 6 -> 4
        Livewire::test(ListWhatsappOrders::class)
            ->callTableAction('ubahPenjualan', $order, data: [
                'quantity' => 6,
                'total_paid' => 900000,
                'sold_at' => now()->toDateString(),
                'kurangi_stok' => true,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame(6, $order->fresh()->stock_deducted);
        $this->assertSame(4, $product->fresh()->stock);

        // Cancel -> stock restored 4 -> 10
        Livewire::test(ListWhatsappOrders::class)
            ->callTableAction('batalkanPenjualan', $order)
            ->assertHasNoTableActionErrors();

        $this->assertSame(0, $order->fresh()->stock_deducted);
        $this->assertSame(10, $product->fresh()->stock);

        // Pre-order (kurangi_stok = false) via modal leaves stock untouched
        $pending = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 3,
            'estimated_total' => 450000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        Livewire::test(WhatsappOrderConfirmationModal::class)
            ->call('startConfirmOrder', $pending->id)
            ->set('saleReduceStock', false)
            ->call('confirmOrder')
            ->assertHasNoErrors()
            ->assertSee('Stok Tas Stok Otomatis tidak dikurangi. Sisa stok 10 unit.');

        $this->assertSame(0, $pending->fresh()->stock_deducted);
        $this->assertSame(10, $product->fresh()->stock);

        // Insufficient stock clamps to 0 and reports actual deducted amount
        $product->update(['stock' => 2]);
        Livewire::test(ListWhatsappOrders::class)
            ->callAction('tambahPenjualan', data: [
                'product_id' => $product->id,
                'source' => WhatsappOrder::SOURCE_STORE,
                'quantity' => 5,
                'sold_at' => now()->toDateString(),
                'total_paid' => 750000,
                'kurangi_stok' => true,
            ])
            ->assertHasNoActionErrors();

        $clampedOrder = WhatsappOrder::query()->latest('id')->firstOrFail();
        $this->assertSame(2, $clampedOrder->stock_deducted);
        $this->assertSame(0, $product->fresh()->stock);
    }

    public function test_2_2_sales_csv_export_filters_date_range_totals_and_escapes_formulas(): void
    {
        $owner = User::factory()->create();
        $product = Product::factory()->create([
            'code' => 'BG100',
            'name_id' => 'Tas Ekspor CSV',
            'price' => 100000,
        ]);

        // Inside range with formula-like note
        WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 3,
            'estimated_total' => 300000,
            'total_paid' => 280000,
            'sold_at' => '2027-01-01',
            'sales_note' => '=SUM(A1:A2)',
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_STORE,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);

        // Outside range (must be excluded)
        WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 10,
            'estimated_total' => 1000000,
            'total_paid' => 900000,
            'sold_at' => '2026-12-01',
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_STORE,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);

        // Cancelled inside range (must be excluded)
        WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 5,
            'estimated_total' => 500000,
            'total_paid' => 500000,
            'sold_at' => '2027-01-01',
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_STORE,
            'status' => WhatsappOrder::STATUS_CANCELLED,
            'confirmed_at' => now(),
        ]);

        $this->actingAs($owner);

        $component = Livewire::test(ListWhatsappOrders::class)
            ->callAction('ekspor', data: [
                'dari' => '2027-01-01',
                'sampai' => '2027-01-01',
            ])
            ->assertHasNoActionErrors()
            ->assertFileDownloaded('penjualan-2027-01-01-sampai-2027-01-01.csv');

        $download = data_get($component->effects, 'download.content');
        $csv = base64_decode((string) $download);

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Tanggal;Kode;Produk;Jumlah;Estimasi;"Total Dibayar";Sumber;Catatan', $csv);
        $this->assertStringContainsString("2027-01-01;BG100;\"Tas Ekspor CSV\";3;300000;280000;Toko;'=SUM(A1:A2)", $csv);
        $this->assertStringContainsString('TOTAL;;;3;;280000;;', $csv);
        $this->assertStringNotContainsString('900000', $csv);
        $this->assertStringNotContainsString('500000', $csv);
    }

    public function test_2_3_and_2_4_meta_og_tags_sitemap_xml_robots_txt_and_error_views(): void
    {
        $product = Product::factory()->create([
            'slug' => 'tas-og-uji',
            'name_id' => 'Tas Meta OG',
            'description_id' => 'Deskripsi produk untuk pratinjau WhatsApp.',
            'is_active' => true,
        ]);
        $inactive = Product::factory()->create([
            'slug' => 'tas-nonaktif-sitemap',
            'is_active' => false,
        ]);
        ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/og-sample.jpg',
            'sort_order' => 0,
        ]);

        // Product page OG tags
        $this->get('/id/produk/'.$product->slug)
            ->assertOk()
            ->assertSee('property="og:title"', false)
            ->assertSee('Tas Meta OG', false)
            ->assertSee('Deskripsi produk untuk pratinjau WhatsApp.', false)
            ->assertSee('products/og-sample.jpg', false);

        // Homepage fallback OG image uses bagikan.jpg
        $this->assertFileExists(public_path('images/brand/bagikan.jpg'));
        $this->get('/id')
            ->assertOk()
            ->assertSee('images/brand/bagikan.jpg', false);

        // Sitemap XML includes active products & static routes in ID & EN, excludes inactive
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee('/id/produk/'.$product->slug, false)
            ->assertSee('/en/produk/'.$product->slug, false)
            ->assertSee('/id/testimoni', false)
            ->assertDontSee($inactive->slug, false);

        // robots.txt declares Sitemap
        $this->assertStringContainsString('Sitemap: https://balibelihandycraft.com/sitemap.xml', (string) file_get_contents(public_path('robots.txt')));

        // 404 page renders custom friendly view & 503 view compiles cleanly
        $this->get('/halaman-tidak-ada-uji-404')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('/id/produk', false);

        $view503 = view('errors.503')->render();
        $this->assertStringContainsString('Website sedang diperbarui', $view503);
    }

    public function test_2_5_owner_vs_admin_role_permissions_and_inactive_admin_access(): void
    {
        $owner = User::factory()->create(['name' => 'Pemilik Toko']);
        $admin = User::factory()->admin()->create(['name' => 'Admin Staf']);
        $inactiveAdmin = User::factory()->admin()->create(['is_active' => false]);

        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $cancelledOrder = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'estimated_total' => 150000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_CANCELLED,
        ]);

        // Inactive admin cannot access Filament panel
        $panel = Filament::getPanel('admin');
        $this->assertFalse($inactiveAdmin->canAccessPanel($panel));
        $this->actingAs($inactiveAdmin);
        $this->get('/admin')->assertForbidden();

        // Regular admin can access catalog/orders/visits, CANNOT access settings, users, activity logs, or delete
        $this->actingAs($admin);
        $this->get('/admin')->assertOk();
        $this->get('/admin/products')->assertOk();
        $this->get('/admin/whatsapp-orders')->assertOk();
        $this->get('/admin/visits')->assertOk();

        $this->assertFalse(ManageStoreSettings::canAccess());
        $this->assertFalse(ManageWholesaleSettings::canAccess());
        $this->assertFalse(UserResource::canAccess());
        $this->assertFalse(ActivityLogResource::canAccess());

        $this->get('/admin/manage-store-settings')->assertForbidden();
        $this->get('/admin/manage-wholesale-settings')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/activity-logs')->assertForbidden();

        $this->assertFalse(ProductResource::canDelete($product));
        $this->assertFalse(ProductResource::canDeleteAny());
        $this->assertFalse(TestimonialResource::canDeleteAny());
        $this->assertFalse(WhatsappOrderResource::canDelete($cancelledOrder));
        $this->assertFalse(WhatsappOrderResource::canDeleteAny());
        $this->assertFalse(VisitResource::canDeleteAny());

        Livewire::test(ListVisits::class)->assertActionHidden('deleteAll');
        Livewire::test(ListWhatsappOrders::class)->assertActionHidden('deleteAllCancelled');

        // Owner can access Akun Admin, Riwayat Aktivitas, Settings, create a new admin, and delete cancelled orders
        $this->actingAs($owner);
        $this->get('/admin/users')->assertOk();
        $this->get('/admin/activity-logs')->assertOk();
        $this->get('/admin/manage-store-settings')->assertOk();
        $this->assertTrue(WhatsappOrderResource::canDelete($cancelledOrder));

        Livewire::test(ManageUsers::class)
            ->callAction('create', data: [
                'name' => 'Admin Baru',
                'email' => 'admin.baru@example.test',
                'password' => 'RahasiaBaru2027!',
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();

        $created = User::query()->where('email', 'admin.baru@example.test')->firstOrFail();
        $this->assertTrue($created->is_admin);
        $this->assertSame(User::ROLE_ADMIN, $created->role);
        $this->assertTrue($created->is_active);

        // CreateAdminCommand resets user to active owner
        $inactiveAdmin->update(['role' => User::ROLE_ADMIN, 'is_active' => false]);
        $this->artisan('app:create-admin', [
            'email' => $inactiveAdmin->email,
            'name' => 'Pemilik Pulih',
            '--password' => 'PulihBaru2027!',
        ])->assertSuccessful();

        $inactiveAdmin->refresh();
        $this->assertSame(User::ROLE_OWNER, $inactiveAdmin->role);
        $this->assertTrue($inactiveAdmin->is_active);
    }

    public function test_2_6_activity_log_records_admin_changes_masks_passwords_ignores_guests_and_is_immutable(): void
    {
        $owner = User::factory()->create(['name' => 'Pemilik Uji']);
        $adminB = User::factory()->admin()->create(['name' => 'Admin B']);
        $product = Product::factory()->create(['name_id' => 'Tas Audit', 'price' => 150000, 'stock' => 10]);

        // Guest actions must NOT create activity logs
        WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'estimated_total' => 150000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);
        $this->assertDatabaseCount('activity_logs', 0);

        // Admin B changes product price -> logged under Admin B with formatted Rp values
        $this->actingAs($adminB);
        $product->update(['price' => 180000]);

        $priceLog = ActivityLog::query()->latest('id')->firstOrFail();
        $this->assertSame($adminB->id, $priceLog->user_id);
        $this->assertSame('Admin B', $priceLog->user_name);
        $this->assertSame('Mengubah', $priceLog->action);
        $this->assertSame('Product', $priceLog->subject_type);
        $this->assertSame('Tas Audit', $priceLog->subject_name);
        $this->assertContains('Harga: Rp 150.000 → Rp 180.000', $priceLog->ringkasan());

        // Owner changes setting & password -> password masked, setting logged
        $this->actingAs($owner);
        Setting::setValue('store_email', 'audit@balibelihandycraft.id');
        $adminB->update(['password' => 'KataSandiSangatRahasia!']);

        $passwordLog = ActivityLog::query()->where('subject_type', 'User')->latest('id')->firstOrFail();
        $this->assertContains('Kata Sandi: (rahasia) → (diganti)', $passwordLog->ringkasan());
        $this->assertStringNotContainsString('KataSandiSangatRahasia!', json_encode($passwordLog->details));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $owner->id,
            'subject_type' => 'Setting',
            'subject_id' => 'store_email',
        ]);

        // ActivityLog page renders changes for owner
        Livewire::test(ListActivityLogs::class)
            ->assertSee('Admin B')
            ->assertSee('Tas Audit')
            ->assertSee('Harga: Rp 150.000 → Rp 180.000');

        // ActivityLog is immutable (updating & deleting throw LogicException)
        try {
            $priceLog->update(['action' => 'Menghapus']);
            $this->fail('Expected LogicException on ActivityLog update.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        try {
            $priceLog->delete();
            $this->fail('Expected LogicException on ActivityLog delete.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }
    }

    public function test_3_1_to_3_4_menu_order_cart_icon_adaptive_testimonial_grid_date_and_id_pagination(): void
    {
        $t1 = Testimonial::query()->create([
            'buyer_name' => 'Pembeli Pertama',
            'buyer_role_id' => 'Gianyar',
            'rating' => 5,
            'content_id' => 'Satu testimoni tampil lebar.',
            'photos' => ['testimoni/contoh.webp'],
            'status' => Testimonial::STATUS_APPROVED,
            'is_active' => true,
        ]);

        $homeHtml = $this->get('/id')->assertOk()->getContent();
        $posProduk = strpos($homeHtml, route('products.index'));
        $posTestimoni = strpos($homeHtml, route('testimoni'));
        $posWholesale = strpos($homeHtml, route('wholesale'));

        $this->assertNotFalse($posProduk);
        $this->assertNotFalse($posTestimoni);
        $this->assertNotFalse($posWholesale);
        $this->assertTrue($posProduk < $posTestimoni && $posTestimoni < $posWholesale);

        // Cart icon + aria-label + single wide testimonial card with date
        $this->assertStringContainsString('aria-label="Keranjang"', $homeHtml);
        $this->assertStringContainsString('md:grid md:grid-cols-2', $homeHtml);
        $this->assertStringContainsString('<time datetime="'.$t1->created_at->toDateString().'">', $homeHtml);

        // Testimonial form does not preselect rating
        $this->get('/id/testimoni')
            ->assertOk()
            ->assertSee('Cerita Pembeli')
            ->assertSee('Pilih penilaian');

        // Cart page uses max-w-7xl width
        $this->get('/id/keranjang')
            ->assertOk()
            ->assertSee('max-w-7xl', false);

        // lang/id.json translates Laravel pagination strings
        $this->assertFileExists(lang_path('id.json'));
        app()->setLocale('id');
        $this->assertSame('Menampilkan', __('Showing'));
        $this->assertSame('Navigasi halaman', __('Pagination Navigation'));
    }

    public function test_review_fixes_preorder_manual_sale_inactive_modal_guard_self_edit_and_csv_bounds(): void
    {
        $owner = User::factory()->create(['name' => 'Pemilik Guard']);
        $inactiveAdmin = User::factory()->admin()->create(['is_active' => false]);
        $originalUpdatedAt = now()->subDays(5)->startOfSecond();

        $product = Product::factory()->create([
            'name_id' => 'Produk Guard Review',
            'price' => 120000,
            'stock' => 7,
            'stock_updated_at' => $originalUpdatedAt,
        ]);

        // Pre-order manual sale (kurangi_stok = false) does not touch stock or stock_updated_at
        $this->actingAs($owner);
        Livewire::test(ListWhatsappOrders::class)
            ->callAction('tambahPenjualan', data: [
                'product_id' => $product->id,
                'source' => WhatsappOrder::SOURCE_STORE,
                'quantity' => 3,
                'sold_at' => '2027-01-01',
                'total_paid' => 360000,
                'sales_note' => ' =SUM(B1:B2)',
                'kurangi_stok' => false,
            ])
            ->assertHasNoActionErrors();

        $product->refresh();
        $this->assertSame(7, $product->stock);
        $this->assertSame($originalUpdatedAt->toDateTimeString(), $product->stock_updated_at?->toDateTimeString());

        // CSV neutralizes leading-space formula injection and respects SQL upper bound
        WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'estimated_total' => 120000,
            'total_paid' => 120000,
            'sold_at' => '2027-01-02',
            'sales_note' => ' =SUM(C1:C2)',
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_STORE,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);
        WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'estimated_total' => 120000,
            'total_paid' => 120000,
            'sold_at' => '2027-01-10',
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_STORE,
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);

        $export = Livewire::test(ListWhatsappOrders::class)
            ->callAction('ekspor', data: [
                'dari' => '2027-01-01',
                'sampai' => '2027-01-05',
            ])
            ->assertHasNoActionErrors();

        $csv = base64_decode((string) data_get($export->effects, 'download.content'));
        $this->assertStringContainsString("'=SUM(B1:B2)", $csv);
        $this->assertStringContainsString("' =SUM(C1:C2)", $csv);
        $this->assertStringNotContainsString('2027-01-10', $csv);

        // Owner cannot demote or deactivate themselves via UserResource
        Livewire::test(ManageUsers::class)
            ->callTableAction('edit', $owner, data: [
                'name' => 'Pemilik Guard',
                'email' => $owner->email,
                'role' => User::ROLE_ADMIN,
                'is_active' => false,
            ])
            ->assertHasNoTableActionErrors();

        $owner->refresh();
        $this->assertSame(User::ROLE_OWNER, $owner->role);
        $this->assertTrue($owner->is_active);

        // Deactivated admin cannot confirm or cancel pending orders via WhatsappOrderConfirmationModal
        $pending = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'estimated_total' => 240000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        $this->actingAs($inactiveAdmin);
        Livewire::test(WhatsappOrderConfirmationModal::class)
            ->assertSet('isOpen', false)
            ->call('startConfirmOrder', $pending->id)
            ->assertSet('confirmingOrderId', null)
            ->call('cancelOrder', $pending->id);

        $this->assertSame(WhatsappOrder::STATUS_PENDING, $pending->fresh()->status);
        $this->assertSame(7, $product->fresh()->stock);
    }
}
