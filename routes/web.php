<?php

use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\ProductController;
use App\Http\Controllers\Public\WhatsappOrderController;
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\VisitPingController;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $locale = session('locale', 'id');

    if (! in_array($locale, ['id', 'en'], true)) {
        $locale = 'id';
    }

    return redirect()->to('/'.$locale);
});

Route::get('/sitemap.xml', function () {
    $jalur = collect(['', '/tentang-kami', '/produk', '/testimoni', '/wholesale', '/kontak'])
        ->merge(Product::query()->active()->pluck('slug')->map(fn (string $slug): string => "/produk/{$slug}"));

    $isi = $jalur
        ->flatMap(fn (string $j): array => [url("id{$j}"), url("en{$j}")])
        ->map(fn (string $url): string => '<url><loc>'.e($url).'</loc></url>')
        ->implode('');

    return response('<?xml version="1.0" encoding="UTF-8"?>'
        .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$isi.'</urlset>')
        ->header('Content-Type', 'application/xml');
})->name('sitemap');

Route::post('/visit/ping', [VisitPingController::class, 'store'])
    ->middleware(['throttle:visit-ping'])
    ->name('visit.ping');

Route::prefix('{locale}')
    ->whereIn('locale', ['id', 'en'])
    ->middleware(['set.locale', 'track.visit'])
    ->group(function () {
        Route::get('/', [HomeController::class, 'index'])->name('home');
        Route::get('/tentang-kami', [PageController::class, 'about'])->name('about');
        Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
        Route::get('/produk/{product:slug}', [ProductController::class, 'show'])->name('products.show');
        Route::get('/wholesale', [PageController::class, 'wholesale'])->name('wholesale');
        Route::get('/kontak', [PageController::class, 'contact'])->name('contact');
        Route::get('/testimoni', [TestimonialController::class, 'index'])->name('testimoni');
        Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang');
        Route::get('/kebijakan-privasi', [PageController::class, 'privacy'])->name('privacy');
    });

Route::prefix('{locale}')
    ->whereIn('locale', ['id', 'en'])
    ->middleware(['set.locale'])
    ->group(function () {
        Route::post('/testimoni', [TestimonialController::class, 'store'])
            ->middleware('throttle:10,60')
            ->name('testimoni.simpan');
        Route::get('/keranjang/data', [KeranjangController::class, 'data'])
            ->middleware('throttle:60,1')
            ->name('keranjang.data');
        Route::post('/keranjang/pesan', [KeranjangController::class, 'pesan'])
            ->middleware('throttle:10,1')
            ->name('keranjang.pesan');
        Route::get('/keranjang/pesan', [KeranjangController::class, 'redirectPesan'])
            ->name('keranjang.pesan.legacy');
        Route::post('/pesan/{product:slug}', [WhatsappOrderController::class, 'store'])
            ->middleware(['throttle:whatsapp-order'])
            ->name('whatsapp.order');
        Route::get('/pesan/{product:slug}', [WhatsappOrderController::class, 'redirectLegacy'])
            ->name('whatsapp.order.legacy');
    });
