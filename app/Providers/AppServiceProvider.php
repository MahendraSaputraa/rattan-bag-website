<?php

namespace App\Providers;

use App\Livewire\Admin\WhatsappOrderConfirmationModal;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('visit-ping', function (Request $request) {
            $key = $request->session()->get('visit_token') ?: $request->ip();

            return Limit::perMinute(12)->by((string) $key);
        });

        RateLimiter::for('whatsapp-order', function (Request $request) {
            $sessionId = $request->hasSession() ? $request->session()->getId() : '';
            $key = $sessionId !== '' ? $sessionId : $request->ip();

            return Limit::perMinute(20)->by((string) $key);
        });

        Livewire::component('admin.whatsapp-order-confirmation-modal', WhatsappOrderConfirmationModal::class);
    }
}
