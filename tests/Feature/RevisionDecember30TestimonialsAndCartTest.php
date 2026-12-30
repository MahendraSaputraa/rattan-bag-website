<?php

namespace Tests\Feature;

use App\Filament\Resources\TestimonialResource;
use App\Filament\Resources\TestimonialResource\Pages\ListTestimonials;
use App\Filament\Resources\WhatsappOrderResource\Pages\ListWhatsappOrders;
use App\Filament\Support\FormPenjualan;
use App\Livewire\Admin\WhatsappOrderConfirmationModal;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\WhatsappOrder;
use App\Support\FotoTestimoni;
use Filament\Forms\Components\Field;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class RevisionDecember30TestimonialsAndCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_part_1_sales_note_helper_text_is_removed_from_form_and_dashboard_modal(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::factory()->create(['name_id' => 'Tas Uji Catatan']);
        $order = WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'estimated_total' => 300000,
            'locale' => 'id',
            'source' => WhatsappOrder::SOURCE_DETAIL,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        $this->actingAs($admin);

        $lw = Livewire::test(ListWhatsappOrders::class);

        foreach ([FormPenjualan::isian(), FormPenjualan::isianManual()] as $fields) {
            $schema = Schema::make($lw->instance())->components($fields);
            $salesNoteField = $schema->getComponent('sales_note');
            $totalPaidField = $schema->getComponent('total_paid');

            $this->assertNotNull($salesNoteField);
            $this->assertNotNull($totalPaidField);
            $this->assertNull($salesNoteField->getChildSchema(Field::BELOW_CONTENT_SCHEMA_KEY));
            $this->assertCount(1, $totalPaidField->getChildSchema(Field::BELOW_CONTENT_SCHEMA_KEY)->getComponents());
        }

        Livewire::test(WhatsappOrderConfirmationModal::class)
            ->call('startConfirmOrder', $order->id)
            ->assertSee('Catatan (opsional)')
            ->assertDontSee('Jangan isi nama atau nomor telepon pembeli');
    }

    public function test_part_2_customer_testimonial_submission_photo_processing_moderation_and_cleanup(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name_id' => 'Tas Ata Kendang',
            'is_active' => true,
        ]);
        $inactiveProduct = Product::factory()->create([
            'category_id' => $category->id,
            'is_active' => false,
        ]);

        // Honeypot silently succeeds without storing a row
        $this->post('/id/testimoni', [
            'website' => 'https://spam.example.com',
            'name' => 'Spam Bot',
            'rating' => 5,
            'content' => 'Ini spam otomatis dari bot.',
            'consent' => '1',
        ])->assertRedirect()->assertSessionHas('terkirim', true);

        $this->assertDatabaseCount('testimonials', 0);

        // Missing consent rejected
        $this->post('/id/testimoni', [
            'name' => 'Putu',
            'rating' => 5,
            'content' => 'Anyamannya sangat rapi dan kuat.',
        ])->assertSessionHasErrors(['consent']);

        // 5 photos rejected
        $fivePhotos = [
            UploadedFile::fake()->image('p1.jpg', 400, 300),
            UploadedFile::fake()->image('p2.jpg', 400, 300),
            UploadedFile::fake()->image('p3.jpg', 400, 300),
            UploadedFile::fake()->image('p4.jpg', 400, 300),
            UploadedFile::fake()->image('p5.jpg', 400, 300),
        ];
        $this->post('/id/testimoni', [
            'name' => 'Putu',
            'rating' => 5,
            'content' => 'Anyamannya sangat rapi dan kuat.',
            'photos' => $fivePhotos,
            'consent' => '1',
        ])->assertSessionHasErrors(['photos']);

        // Non-image rejected & > 5MB rejected & inactive product rejected
        $this->post('/id/testimoni', [
            'name' => 'Putu',
            'rating' => 5,
            'product_id' => $inactiveProduct->id,
            'content' => 'Anyamannya sangat rapi dan kuat.',
            'photos' => [UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')],
            'consent' => '1',
        ])->assertSessionHasErrors(['product_id', 'photos.0']);

        $this->post('/id/testimoni', [
            'name' => 'Putu',
            'rating' => 5,
            'content' => 'Anyamannya sangat rapi dan kuat.',
            'photos' => [UploadedFile::fake()->image('huge.jpg', 500, 500)->size(5200)],
            'consent' => '1',
        ])->assertSessionHasErrors(['photos.0']);

        // Valid submission with 4 photos (one oversized 2400x1200 to test resizing to max 1600)
        $fourPhotos = [
            UploadedFile::fake()->image('big.jpg', 2400, 1200),
            UploadedFile::fake()->image('two.png', 800, 600),
            UploadedFile::fake()->image('three.jpg', 600, 600),
            UploadedFile::fake()->image('four.png', 500, 400),
        ];

        $this->from('/id/testimoni')
            ->post('/id/testimoni', [
                'name' => 'Kadek Sari',
                'city' => 'Denpasar',
                'product_id' => $product->id,
                'rating' => 5,
                'content' => 'Tas rotannya halus, rapi, dan pengiriman cepat.',
                'photos' => $fourPhotos,
                'consent' => '1',
            ])
            ->assertRedirect(route('testimoni', ['locale' => 'id']).'#tulis-testimoni')
            ->assertSessionHas('terkirim', true);

        $testimonial = Testimonial::query()->firstOrFail();
        $this->assertSame('Kadek Sari', $testimonial->buyer_name);
        $this->assertSame('Denpasar', $testimonial->buyer_role_id);
        $this->assertSame($product->id, $testimonial->product_id);
        $this->assertSame(Testimonial::STATUS_PENDING, $testimonial->status);
        $this->assertNotNull($testimonial->consented_at);
        $this->assertCount(4, $testimonial->photos);

        foreach ($testimonial->photos as $storedPath) {
            $this->assertStringStartsWith('testimoni/', $storedPath);
            $this->assertStringEndsWith('.webp', $storedPath);
            Storage::disk('public')->assertExists($storedPath);
        }

        // First photo resized to 1600x800
        $firstBinary = Storage::disk('public')->get($testimonial->photos[0]);
        $info = getimagesizefromstring($firstBinary);
        $this->assertNotFalse($info);
        $this->assertSame(1600, $info[0]);
        $this->assertSame(800, $info[1]);

        // Pending testimonial must NOT appear on Home, Testimoni page, or About page
        $this->get('/id')->assertOk()->assertDontSee('Kadek Sari');
        $this->get('/id/testimoni')->assertOk()->assertDontSee('Kadek Sari');
        $this->get('/id/tentang-kami')->assertOk()->assertDontSee('Kadek Sari');

        // Admin navigation badge shows 1 pending
        $this->assertSame('1', TestimonialResource::getNavigationBadge());

        // Admin approves testimonial
        $this->actingAs($admin);
        Livewire::test(ListTestimonials::class)
            ->assertTableActionVisible('setujui', $testimonial)
            ->assertTableActionVisible('tolak', $testimonial)
            ->callTableAction('setujui', $testimonial)
            ->assertHasNoTableActionErrors();

        $this->assertSame(Testimonial::STATUS_APPROVED, $testimonial->fresh()->status);
        $this->assertNull(TestimonialResource::getNavigationBadge());

        // Approved testimonial appears on Home right after Produk Terbaru (and NOT duplicated at bottom)
        auth()->logout();
        $homeHtml = $this->get('/id')->assertOk()->getContent();
        $posLatest = strpos($homeHtml, 'Produk Terbaru');
        $posTesti = strpos($homeHtml, 'Testimoni Pembeli');
        $posStory = strpos($homeHtml, 'Setiap tas lahir dari kesabaran tangan');
        $this->assertNotFalse($posLatest);
        $this->assertNotFalse($posTesti);
        $this->assertNotFalse($posStory);
        $this->assertTrue($posLatest < $posTesti && $posTesti < $posStory);
        $this->assertSame(1, substr_count($homeHtml, 'Kadek Sari'));
        $this->assertStringContainsString('Lihat semua testimoni', $homeHtml);

        $this->get('/id/testimoni')
            ->assertOk()
            ->assertSee('Kadek Sari')
            ->assertSee('Denpasar')
            ->assertSee('Tas rotannya halus, rapi, dan pengiriman cepat.');

        // Admin rejects -> disappears from public pages
        $this->actingAs($admin);
        Livewire::test(ListTestimonials::class)
            ->callTableAction('tolak', $testimonial)
            ->assertHasNoTableActionErrors();

        $this->assertSame(Testimonial::STATUS_REJECTED, $testimonial->fresh()->status);

        auth()->logout();
        $this->get('/id')->assertOk()->assertDontSee('Kadek Sari');
        $this->get('/id/testimoni')->assertOk()->assertDontSee('Kadek Sari');

        // Deleting testimonial also deletes all stored photos
        $storedPhotos = $testimonial->photos;
        $testimonial->delete();
        foreach ($storedPhotos as $storedPath) {
            Storage::disk('public')->assertMissing($storedPath);
        }
    }

    public function test_part_2_english_testimonial_and_corrupt_photo_guard(): void
    {
        Storage::fake('public');

        $this->from('/en/testimoni')
            ->post('/en/testimoni', [
                'name' => 'Sarah Miller',
                'city' => 'Melbourne',
                'rating' => 4,
                'content' => 'Beautiful handwoven bag with natural aroma.',
                'consent' => '1',
            ])
            ->assertRedirect(route('testimoni', ['locale' => 'en']).'#tulis-testimoni')
            ->assertSessionHas('terkirim', true);

        $t = Testimonial::query()->firstOrFail();
        $this->assertSame('Melbourne', $t->buyer_role_en);
        $this->assertSame('Beautiful handwoven bag with natural aroma.', $t->content_en);
        $t->update(['status' => Testimonial::STATUS_APPROVED]);

        $this->get('/en/testimoni')
            ->assertOk()
            ->assertSee('Customer Testimonials')
            ->assertSee('Sarah Miller')
            ->assertSee('Melbourne')
            ->assertSee('Beautiful handwoven bag with natural aroma.');

        // Corrupt image throws clean exception in FotoTestimoni
        $corrupt = UploadedFile::fake()->createWithContent('bad.jpg', 'not-a-real-image-binary');
        $this->expectException(\RuntimeException::class);
        FotoTestimoni::simpan($corrupt);
    }

    public function test_part_3_cart_pages_buttons_data_endpoint_and_whatsapp_checkout_with_wholesale_and_stock_guards(): void
    {
        Setting::setValue('whatsapp_number', '6281238409120');
        Setting::setValue('reseller_min_qty', '10');
        Setting::setValue('reseller_discount_percent', '20');

        $category = Category::factory()->create();
        $prodA = Product::factory()->create([
            'category_id' => $category->id,
            'code' => 'BG1103AT',
            'slug' => 'tas-kendang',
            'name_id' => 'Tas Anyaman Ata Kendang Batok',
            'name_en' => 'Kendang Ata Woven Bag',
            'price' => 150000,
            'stock' => 10,
            'is_active' => true,
        ]);
        $prodB = Product::factory()->create([
            'category_id' => $category->id,
            'code' => 'KT01AT',
            'slug' => 'kotak-tisu',
            'name_id' => 'Kotak Tisu Bulat Anyaman Ata',
            'name_en' => 'Round Ata Tissue Box',
            'price' => 100000,
            'stock' => 3,
            'is_active' => true,
        ]);
        $prodOut = Product::factory()->outOfStock()->create([
            'category_id' => $category->id,
            'code' => 'HB01AT',
            'slug' => 'tas-habis',
            'name_id' => 'Tas Stok Habis',
            'price' => 200000,
            'is_active' => true,
        ]);
        $prodHidden = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 200000,
            'stock' => 5,
            'is_active' => false,
        ]);

        // Detail page shows Add to Cart only when stock > 0, header shows Cart link, footer shows Testimonials
        $this->get('/id/produk/'.$prodA->slug)
            ->assertOk()
            ->assertSee('data-tambah-keranjang="'.$prodA->id.'"', false)
            ->assertSee('Tambah ke Keranjang')
            ->assertSee('Pesan via WhatsApp')
            ->assertSee('data-lencana-keranjang', false)
            ->assertSee('/id/testimoni', false);

        $this->get('/id/produk/'.$prodOut->slug)
            ->assertOk()
            ->assertDontSee('data-tambah-keranjang', false);

        // Cart pages render in ID & EN
        $this->get('/id/keranjang')
            ->assertOk()
            ->assertSee('Keranjang')
            ->assertSee('data-keranjang', false);

        $this->get('/en/keranjang')
            ->assertOk()
            ->assertSee('Cart')
            ->assertSee('Order via WhatsApp');

        // /keranjang/data returns active products only (including out-of-stock so UI marks it habis)
        $response = $this->getJson("/id/keranjang/data?ids={$prodA->id},{$prodB->id},{$prodOut->id},{$prodHidden->id},invalid,999999");
        $response->assertOk()
            ->assertJsonPath('min', 10)
            ->assertJsonPath('diskon', 20)
            ->assertJsonCount(3, 'produk');

        $idsReturned = collect($response->json('produk'))->pluck('id')->all();
        $this->assertContains($prodA->id, $idsReturned);
        $this->assertContains($prodB->id, $idsReturned);
        $this->assertContains($prodOut->id, $idsReturned);
        $this->assertNotContains($prodHidden->id, $idsReturned);

        // Checkout with 9 combined units (< 10) -> NO wholesale discount (6*150k + 3*100k = 1.200.000)
        $res9 = $this->post('/id/keranjang/pesan', [
            'items' => [
                $prodA->id => 6,
                $prodB->id => 3,
                $prodOut->id => 5, // out of stock -> must be ignored!
                $prodHidden->id => 5, // hidden -> must be ignored!
            ],
        ]);
        $res9->assertRedirect();
        $location9 = (string) $res9->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/6281238409120?text=', $location9);
        $decoded9 = rawurldecode(substr($location9, strpos($location9, '?text=') + 6));
        $this->assertStringContainsString('Tas Anyaman Ata Kendang Batok (BG1103AT) x 6', $decoded9);
        $this->assertStringContainsString('Kotak Tisu Bulat Anyaman Ata (KT01AT) x 3', $decoded9);
        $this->assertStringNotContainsString('Tas Stok Habis', $decoded9);
        $this->assertStringContainsString('Estimasi total: Rp 1.200.000', $decoded9);

        $this->assertDatabaseCount('whatsapp_orders', 2);
        $this->assertDatabaseHas('whatsapp_orders', [
            'product_id' => $prodA->id,
            'quantity' => 6,
            'estimated_total' => 900000,
            'source' => WhatsappOrder::SOURCE_CART,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);
        $this->assertDatabaseHas('whatsapp_orders', [
            'product_id' => $prodB->id,
            'quantity' => 3,
            'estimated_total' => 300000,
            'source' => WhatsappOrder::SOURCE_CART,
            'status' => WhatsappOrder::STATUS_PENDING,
        ]);

        // Checkout with 10 combined units (6 + 4 = 10 -> 20% discount: 1.300.000 * 0.8 = 1.040.000)
        WhatsappOrder::query()->delete();
        $res10 = $this->post('/id/keranjang/pesan', [
            'items' => [
                $prodA->id => 6,
                $prodB->id => 4,
            ],
        ]);
        $res10->assertRedirect();
        $location10 = (string) $res10->headers->get('Location');
        $decoded10 = rawurldecode(substr($location10, strpos($location10, '?text=') + 6));
        $this->assertStringContainsString('Estimasi total: Rp 1.040.000', $decoded10);

        $this->assertSame(1040000, (int) WhatsappOrder::query()->sum('estimated_total'));
        $this->assertDatabaseHas('whatsapp_orders', [
            'product_id' => $prodA->id,
            'quantity' => 6,
            'estimated_total' => 720000,
            'source' => WhatsappOrder::SOURCE_CART,
        ]);
        $this->assertDatabaseHas('whatsapp_orders', [
            'product_id' => $prodB->id,
            'quantity' => 4,
            'estimated_total' => 320000,
            'source' => WhatsappOrder::SOURCE_CART,
        ]);

        // Submitting only out-of-stock product redirects back to /keranjang without creating order
        $beforeCount = WhatsappOrder::query()->count();
        $this->post('/id/keranjang/pesan', [
            'items' => [$prodOut->id => 2],
        ])->assertRedirect('/id/keranjang');
        $this->assertSame($beforeCount, WhatsappOrder::query()->count());

        // Validation rejects invalid quantities
        $this->post('/id/keranjang/pesan', [
            'items' => [$prodA->id => 1000],
        ])->assertSessionHasErrors(['items.'.$prodA->id]);

        // Admin table displays Keranjang label & filters by source=keranjang
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        $cartOrders = WhatsappOrder::query()->where('source', WhatsappOrder::SOURCE_CART)->get();

        Livewire::test(ListWhatsappOrders::class)
            ->filterTable('source', WhatsappOrder::SOURCE_CART)
            ->assertCanSeeTableRecords($cartOrders)
            ->assertSee('Keranjang');
    }

    public function test_privacy_policy_includes_exact_testimonial_and_cart_paragraphs_in_both_languages(): void
    {
        $this->get('/id/kebijakan-privasi')
            ->assertOk()
            ->assertSee('Bila Anda mengirim testimoni, kami menyimpan nama yang ditampilkan, kota, produk, penilaian, isi testimoni, foto, dan waktu Anda memberi izin. Data ini ditampilkan setelah disetujui admin. Anda dapat meminta penghapusannya kapan saja melalui WhatsApp.')
            ->assertSee('Isi keranjang disimpan di browser Anda, bukan di basis data kami. Saat Anda memesan, produk, jumlah, dan estimasi harganya tercatat tanpa nama atau nomor telepon Anda.')
            ->assertDontSee('tidak memiliki fitur akun pengguna, keranjang belanja');

        $this->get('/en/kebijakan-privasi')
            ->assertOk()
            ->assertSee('If you submit a testimonial, we store your display name, city, product, rating, testimonial, photos, and the time you gave consent. It is shown after admin approval. You may ask us to delete it at any time via WhatsApp.')
            ->assertSee('Your cart is stored in your browser, not in our database. When you order, the products, quantities, and estimated price are recorded without your name or phone number.')
            ->assertDontSee('no user accounts, shopping carts');
    }

    public function test_review_edge_cases_leading_zero_cart_keys_json_checkout_get_fallback_and_photo_cleanup(): void
    {
        Storage::fake('public');
        Setting::setValue('whatsapp_number', '6281238409120');
        Setting::setValue('reseller_min_qty', '10');
        Setting::setValue('reseller_discount_percent', '20');

        $product = Product::factory()->create([
            'price' => 150000,
            'stock' => 5,
            'is_active' => true,
        ]);
        $outOfStock = Product::factory()->outOfStock()->create([
            'price' => 100000,
            'is_active' => true,
        ]);

        // Leading-zero key like "01" must not cause HTTP 500
        $leadingZeroKey = '0'.$product->id;
        $this->post('/id/keranjang/pesan', [
            'items' => [$leadingZeroKey => 2],
        ])->assertRedirect('/id/keranjang');
        $this->assertDatabaseCount('whatsapp_orders', 0);

        // GET /keranjang/pesan fallback redirects cleanly instead of 405
        $this->get('/id/keranjang/pesan')->assertRedirect('/id/keranjang');

        // JSON checkout returns 200 with wa.me URL
        $this->postJson('/id/keranjang/pesan', [
            'items' => [$product->id => 2],
        ])->assertOk()->assertJsonPath('url', fn (string $url): bool => str_starts_with($url, 'https://wa.me/6281238409120?text='));

        // JSON checkout with only out-of-stock item returns 422 { empty: true }
        $this->postJson('/id/keranjang/pesan', [
            'items' => [$outOfStock->id => 2],
        ])->assertStatus(422)->assertJsonPath('empty', true);

        // Testimonial::updated deletes orphaned photo when admin removes one of two photos
        $photo1 = FotoTestimoni::simpan(UploadedFile::fake()->image('keep.jpg', 400, 300));
        $photo2 = FotoTestimoni::simpan(UploadedFile::fake()->image('remove.jpg', 400, 300));
        $testimonial = Testimonial::query()->create([
            'buyer_name' => 'Uji Hapus Foto Parsial',
            'rating' => 5,
            'content_id' => 'Isi testimoni uji hapus sebagian foto.',
            'photos' => [$photo1, $photo2],
            'status' => Testimonial::STATUS_APPROVED,
            'is_active' => true,
        ]);

        $testimonial->update(['photos' => [$photo1]]);
        Storage::disk('public')->assertExists($photo1);
        Storage::disk('public')->assertMissing($photo2);

        // When 2nd uploaded photo fails processing, 1st already-saved photo is rolled back
        Storage::disk('public')->delete($photo1);
        $validImg = UploadedFile::fake()->image('good.jpg', 300, 300);
        // Valid 1x1 JPEG header with truncated corrupt body passes Laravel image/mimes check or fails GD decode
        $corruptPng = UploadedFile::fake()->createWithContent('corrupt.png', "\x89PNG\r\n\x1a\n"."\x00\x00\x00\rIHDR\x00\x00\x00\x01\x00\x00\x00\x01\x08\x02\x00\x00\x00\x90wS\xde");

        $this->post('/id/testimoni', [
            'name' => 'Uji Rollback',
            'rating' => 5,
            'content' => 'Uji rollback foto pertama bila foto kedua rusak.',
            'photos' => [$validImg, $corruptPng],
            'consent' => '1',
        ])->assertSessionHasErrors(['photos']);

        $this->assertSame([], Storage::disk('public')->allFiles('testimoni'));
    }
}
