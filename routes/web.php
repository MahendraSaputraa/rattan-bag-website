<?php

use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\ProductController;
use App\Http\Controllers\Public\WhatsappOrderController;
use App\Http\Controllers\VisitPingController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $locale = session('locale', 'id');

    if (! in_array($locale, ['id', 'en'], true)) {
        $locale = 'id';
    }

    return redirect()->to('/'.$locale);
});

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
        Route::get('/kebijakan-privasi', [PageController::class, 'privacy'])->name('privacy');
    });

Route::prefix('{locale}')
    ->whereIn('locale', ['id', 'en'])
    ->middleware(['set.locale'])
    ->group(function () {
        Route::post('/pesan/{product:slug}', [WhatsappOrderController::class, 'store'])
            ->middleware(['throttle:whatsapp-order'])
            ->name('whatsapp.order');
        Route::get('/pesan/{product:slug}', [WhatsappOrderController::class, 'redirectLegacy'])
            ->name('whatsapp.order.legacy');
    });
