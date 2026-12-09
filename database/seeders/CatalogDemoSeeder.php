<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class CatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'tas-bulat' => ['name_id' => 'Tas Bulat', 'name_en' => 'Round Bags'],
            'tas-selempang' => ['name_id' => 'Tas Selempang', 'name_en' => 'Crossbody Bags'],
            'tas-tangan' => ['name_id' => 'Tas Tangan', 'name_en' => 'Handbags'],
            'clutch' => ['name_id' => 'Clutch', 'name_en' => 'Clutches'],
        ];

        $categoryModels = [];
        foreach ($categories as $slug => $names) {
            $categoryModels[$slug] = Category::query()->updateOrCreate(
                ['slug' => $slug],
                $names
            );
        }

        $products = [
            [
                'category' => 'tas-bulat',
                'slug' => 'tas-ata-bulat-klasik',
                'code' => 'BBH-001',
                'name_id' => 'Tas Ata Bulat Klasik',
                'name_en' => 'Classic Round Ata Bag',
                'description_id' => 'Tas selempang bulat berdiameter 20 cm yang dianyam rapat dari batang ata pilihan dan dilapisi kain katun lembut di bagian dalam. Ringan dibawa untuk perjalanan singkat maupun kegiatan sehari-hari.',
                'description_en' => 'A 20 cm round crossbody bag tightly handwoven from selected ata reed and lined with soft cotton fabric inside. Lightweight for short trips and daily outings.',
                'cultural_narrative_id' => 'Untuk menyelesaikan satu Tas Ata Bulat Klasik, seorang perajin membutuhkan waktu sekitar tiga hingga empat hari kerja penuh. Setiap batang ata dibelah halus terlebih dahulu agar ketebalannya seragam sebelum dianyam dari titik tengah lingkaran dan diasapi di atas bara sabut kelapa.',
                'cultural_narrative_en' => 'To complete one Classic Round Ata Bag, an artisan spends three to four full days. Each ata stem is carefully split for even thickness before being woven from the center outward and smoked naturally over coconut husks.',
                'price' => 185000,
                'stock' => 12,
            ],
            [
                'category' => 'tas-tangan',
                'slug' => 'tas-jinjing-anyaman-lontar',
                'code' => 'BBH-002',
                'name_id' => 'Tas Jinjing Anyaman Lontar',
                'name_en' => 'Lontar Woven Tote Bag',
                'description_id' => 'Tas jinjing berstruktur persegi dengan kombinasi anyaman rotan dan serat lontar alami. Muat untuk buku catatan, dompet panjang, dan perlengkapan harian.',
                'description_en' => 'A structured square tote combining handwoven rattan and natural lontar palm fibers. Spacious enough for a notebook, long wallet, and daily essentials.',
                'cultural_narrative_id' => 'Anyaman lontar telah lama menjadi bagian dari kehidupan masyarakat Bali Timur. Perajin keluarga kami memadukan pola anyaman lurus yang kokoh dengan pegangan rotan lentur agar nyaman dijinjing sepanjang hari.',
                'cultural_narrative_en' => 'Lontar weaving has long been part of daily life in East Bali. Our family artisans pair sturdy linear weaves with flexible rattan handles for comfortable all-day carrying.',
                'price' => 265000,
                'stock' => 8,
            ],
            [
                'category' => 'clutch',
                'slug' => 'tas-kotak-anyam-halus',
                'code' => 'BBH-003',
                'name_id' => 'Tas Kotak Anyam Halus',
                'name_en' => 'Fine Woven Box Clutch',
                'description_id' => 'Tas genggam berbentuk kotak dengan pengait kayu alami dan anyaman ata berkerapatan tinggi. Cocok untuk acara santai sore maupun jamuan formal.',
                'description_en' => 'A box-shaped clutch with a natural wooden clasp and high-density ata weaving. Suited for relaxed afternoons and formal gatherings alike.',
                'cultural_narrative_id' => 'Motif anyaman halus ini menuntut ketelitian tinggi agar sudut kotak tetap tegas tanpa patah. Pengasapan sabut kelapa memberi rona cokelat madu yang makin matang seiring waktu.',
                'cultural_narrative_en' => 'This fine weave requires patient precision so each box corner stays crisp without snapping. Coconut-husk smoking gives it a warm honey-brown patina that deepens with age.',
                'price' => 240000,
                'stock' => 0,
            ],
            [
                'category' => 'tas-tangan',
                'slug' => 'keranjang-pantai-lebar',
                'code' => 'BBH-004',
                'name_id' => 'Keranjang Pantai Lebar',
                'name_en' => 'Wide Beach Basket',
                'description_id' => 'Tas keranjang berkapasitas besar dengan pegangan anyaman tinggi. Ideal untuk membawa handuk, tabir surya, dan barang belanjaan dari pasar lokal.',
                'description_en' => 'A generous basket bag with tall woven handles. Ideal for carrying towels, sunscreen, or fresh produce from the local market.',
                'cultural_narrative_id' => 'Terinspirasi dari keranjang tradisional pengangkut hasil bumi di pedesaan Bali, bentuknya yang terbuka memudahkan penyimpanan sekaligus menonjolkan keindahan serat rotan tua.',
                'cultural_narrative_en' => 'Inspired by traditional harvest baskets in Balinese villages, its open silhouette offers effortless storage while celebrating mature rattan fibers.',
                'price' => 290000,
                'stock' => 6,
            ],
            [
                'category' => 'tas-selempang',
                'slug' => 'tas-selempang-oval',
                'code' => 'BBH-005',
                'name_id' => 'Tas Selempang Oval',
                'name_en' => 'Oval Crossbody Bag',
                'description_id' => 'Tas selempang berbentuk oval dengan motif anyaman geometris dan tali kulit sintetis ramah lingkungan.',
                'description_en' => 'An oval crossbody bag featuring geometric weaving patterns and a comfortable strap.',
                'cultural_narrative_id' => 'Bentuk oval yang seimbang terinspirasi dari lekuk daun kelapa yang melengkung lembut tertiup angin pantai Bali.',
                'cultural_narrative_en' => 'Its balanced oval silhouette draws inspiration from coconut fronds curving gently in Bali’s coastal breeze.',
                'price' => 210000,
                'stock' => 0,
            ],
            [
                'category' => 'tas-selempang',
                'slug' => 'tas-selempang-anyam-senja',
                'code' => 'BBH-006',
                'name_id' => 'Tas Selempang Anyam Senja',
                'name_en' => 'Dusk Weave Sling Bag',
                'description_id' => 'Tas selempang berukuran sedang dengan warna cokelat panggang yang hangat dan kompartemen dalam berpenutup serut.',
                'description_en' => 'A medium-sized sling bag in warm roasted brown tones with a drawstring cotton inner pouch.',
                'cultural_narrative_id' => 'Proses pengasapan dua tahap menghasilkan warna senja yang lebih pekat, menghadirkan karakter tenang dan kokoh pada setiap helaian rotan.',
                'cultural_narrative_en' => 'A two-stage smoking process creates a richer dusk hue, bringing quiet strength and warmth to every woven strand.',
                'price' => 275000,
                'stock' => 15,
            ],
            [
                'category' => 'tas-tangan',
                'slug' => 'ransel-rotan-harian',
                'code' => 'BBH-007',
                'name_id' => 'Ransel Rotan Harian',
                'name_en' => 'Daily Rattan Backpack',
                'description_id' => 'Ransel rotan ringan dengan penutup lipat dan tali bahu yang dapat disesuaikan untuk perjalanan harian.',
                'description_en' => 'A lightweight rattan backpack with a fold-over flap and adjustable shoulder straps for everyday travel.',
                'cultural_narrative_id' => 'Menggabungkan kepraktisan desain modern dengan teknik ikat rotan warisan turun-temurun yang menjaga rangka tas tetap tegak.',
                'cultural_narrative_en' => 'Blends modern everyday practicality with heritage rattan binding techniques that keep the bag frame naturally upright.',
                'price' => 325000,
                'stock' => 5,
            ],
            [
                'category' => 'clutch',
                'slug' => 'clutch-rotan-pipih',
                'code' => 'BBH-008',
                'name_id' => 'Clutch Rotan Pipih',
                'name_en' => null,
                'description_id' => 'Clutch tipis dan ringkas untuk menyimpan ponsel, kartu, dan kunci saat berjalan santai.',
                'description_en' => null,
                'cultural_narrative_id' => 'Dianyam dari sisa bilahan ata pilihan agar tidak ada bahan alam dari bengkel kami yang terbuang sia-sia.',
                'cultural_narrative_en' => null,
                'price' => 175000,
                'stock' => 10,
            ],
        ];

        foreach ($products as $item) {
            $category = $categoryModels[$item['category']];
            Product::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'category_id' => $category->id,
                    'code' => $item['code'],
                    'name_id' => $item['name_id'],
                    'name_en' => $item['name_en'],
                    'description_id' => $item['description_id'],
                    'description_en' => $item['description_en'],
                    'cultural_narrative_id' => $item['cultural_narrative_id'],
                    'cultural_narrative_en' => $item['cultural_narrative_en'],
                    'price' => $item['price'],
                    'stock' => $item['stock'],
                    'stock_updated_at' => now(),
                    'is_active' => true,
                ]
            );
        }
    }
}
