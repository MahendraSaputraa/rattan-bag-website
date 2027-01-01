<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @unless (auth()->user()?->is_admin)
        <meta name="visit-ping-url" content="{{ route('visit.ping') }}">
    @endunless
    @hasSection('meta_extra')
        @yield('meta_extra')
    @endif
    <title>@yield('title', __('ui.brand') . ' — ' . __('ui.tagline'))</title>
    @include('partials.meta')
    <link rel="alternate" hreflang="id" href="{{ \App\Support\PublicHelper::switchLocaleUrl(request(), 'id') }}">
    <link rel="alternate" hreflang="en" href="{{ \App\Support\PublicHelper::switchLocaleUrl(request(), 'en') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-surface text-on-surface font-body antialiased min-h-screen flex flex-col">
    @php
        $currentLocale = app()->getLocale();
        $contactWaUrl = \App\Support\PublicHelper::whatsappUrl(__('ui.catalog.wa_general_message'));
    @endphp

    <header class="w-full border-b border-accent bg-surface sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12 py-4 flex items-center justify-between gap-6">
            <a href="{{ route('home') }}" class="inline-flex items-center shrink-0">
                <img src="{{ asset('images/brand/logo.png') }}" alt="{{ __('ui.brand') }}" class="h-10 sm:h-12 w-auto object-contain">
            </a>

            <nav aria-label="{{ __('ui.nav.navigation_title') }}" class="hidden lg:flex items-center gap-5 xl:gap-7">
                <a href="{{ route('home') }}" class="font-label text-sm font-medium pb-0.5 transition-colors {{ request()->routeIs('home') ? 'text-on-surface border-b border-primary' : 'text-on-surface/80 hover:text-primary' }}">
                    {{ __('ui.nav.home') }}
                </a>
                <a href="{{ route('about') }}" class="font-label text-sm font-medium pb-0.5 transition-colors {{ request()->routeIs('about') ? 'text-on-surface border-b border-primary' : 'text-on-surface/80 hover:text-primary' }}">
                    {{ __('ui.nav.about') }}
                </a>
                <a href="{{ route('products.index') }}" class="font-label text-sm font-medium pb-0.5 transition-colors {{ request()->routeIs('products.*') ? 'text-on-surface border-b border-primary' : 'text-on-surface/80 hover:text-primary' }}">
                    {{ __('ui.nav.products') }}
                </a>
                <a href="{{ route('testimoni') }}" class="font-label text-sm font-medium pb-0.5 transition-colors {{ request()->routeIs('testimoni') ? 'text-on-surface border-b border-primary' : 'text-on-surface/80 hover:text-primary' }}">
                    {{ __('ui.testimoni_menu') }}
                </a>
                <a href="{{ route('wholesale') }}" class="font-label text-sm font-medium pb-0.5 transition-colors {{ request()->routeIs('wholesale') ? 'text-on-surface border-b border-primary' : 'text-on-surface/80 hover:text-primary' }}">
                    {{ __('ui.nav.reseller') }}
                </a>
                <a href="{{ route('contact') }}" class="font-label text-sm font-medium pb-0.5 transition-colors {{ request()->routeIs('contact') ? 'text-on-surface border-b border-primary' : 'text-on-surface/80 hover:text-primary' }}">
                    {{ __('ui.nav.contact') }}
                </a>
            </nav>

            <div class="flex items-center gap-4">
                <div class="flex items-center gap-1.5 font-label text-xs sm:text-sm" aria-label="{{ __('ui.nav.language_title') }}">
                    <a href="{{ \App\Support\PublicHelper::switchLocaleUrl(request(), 'id') }}" class="{{ $currentLocale === 'id' ? 'text-on-surface font-semibold underline underline-offset-4 decoration-primary' : 'text-primary hover:text-on-surface' }}">ID</a>
                    <span class="text-accent" aria-hidden="true">/</span>
                    <a href="{{ \App\Support\PublicHelper::switchLocaleUrl(request(), 'en') }}" class="{{ $currentLocale === 'en' ? 'text-on-surface font-semibold underline underline-offset-4 decoration-primary' : 'text-primary hover:text-on-surface' }}">EN</a>
                </div>

                <a href="{{ route('keranjang') }}" aria-label="{{ __('ui.keranjang') }}" title="{{ __('ui.keranjang') }}" class="relative inline-flex h-11 w-11 shrink-0 items-center justify-center transition-colors {{ request()->routeIs('keranjang') ? 'text-primary' : 'text-on-surface hover:text-primary' }}">
                    <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 4h2l2.4 11h10.2L20 7H6"/>
                        <circle cx="9" cy="19.5" r="1.4"/>
                        <circle cx="16" cy="19.5" r="1.4"/>
                    </svg>
                    <span data-lencana-keranjang hidden class="absolute right-0 top-0 min-w-5 rounded-full bg-primary px-1 text-center text-xs leading-5 text-on-primary font-semibold tabular-nums"></span>
                </a>

                <a href="{{ $contactWaUrl }}" target="_blank" rel="noopener noreferrer" class="hidden sm:inline-flex items-center justify-center border border-primary text-primary px-4 py-2 rounded-sm font-label text-sm font-medium whitespace-nowrap transition-colors hover:bg-primary hover:text-on-primary">
                    {{ __('ui.nav.contact_us') }}
                </a>

                <button type="button" id="mobile-menu-toggle" aria-expanded="false" aria-controls="mobile-menu" class="lg:hidden inline-flex items-center justify-center border border-accent px-3 py-1.5 rounded-sm text-sm font-medium text-on-surface">
                    {{ __('ui.nav.menu') }}
                </button>
            </div>
        </div>

        <div id="mobile-menu" class="hidden lg:hidden border-t border-accent bg-surface px-5 py-4">
            <nav class="flex flex-col gap-3">
                <a href="{{ route('home') }}" class="font-label text-sm font-medium py-1 {{ request()->routeIs('home') ? 'text-primary' : 'text-on-surface' }}">{{ __('ui.nav.home') }}</a>
                <a href="{{ route('about') }}" class="font-label text-sm font-medium py-1 {{ request()->routeIs('about') ? 'text-primary' : 'text-on-surface' }}">{{ __('ui.nav.about') }}</a>
                <a href="{{ route('products.index') }}" class="font-label text-sm font-medium py-1 {{ request()->routeIs('products.*') ? 'text-primary' : 'text-on-surface' }}">{{ __('ui.nav.products') }}</a>
                <a href="{{ route('testimoni') }}" class="font-label text-sm font-medium py-1 {{ request()->routeIs('testimoni') ? 'text-primary' : 'text-on-surface' }}">{{ __('ui.testimoni_menu') }}</a>
                <a href="{{ route('wholesale') }}" class="font-label text-sm font-medium py-1 {{ request()->routeIs('wholesale') ? 'text-primary' : 'text-on-surface' }}">{{ __('ui.nav.reseller') }}</a>
                <a href="{{ route('contact') }}" class="font-label text-sm font-medium py-1 {{ request()->routeIs('contact') ? 'text-primary' : 'text-on-surface' }}">{{ __('ui.nav.contact') }}</a>
                <a href="{{ route('keranjang', ['locale' => $currentLocale]) }}" class="font-label text-sm font-medium py-1 inline-flex items-center gap-2 {{ request()->routeIs('keranjang') ? 'text-primary' : 'text-on-surface' }}">
                    <span>{{ __('ui.keranjang') }}</span>
                    <span data-lencana-keranjang hidden class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 rounded-full bg-primary text-on-primary text-xs font-semibold tabular-nums"></span>
                </a>
                <a href="{{ $contactWaUrl }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex items-center justify-center bg-primary text-on-primary px-4 py-2.5 rounded-sm font-label text-sm font-medium">
                    {{ __('ui.nav.contact_us') }}
                </a>
            </nav>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="w-full bg-footer text-on-footer py-10 md:py-12">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
            <div class="pb-8 border-b border-accent/40">
                <div class="mb-6">
                    <span class="font-display text-2xl md:text-3xl text-on-footer">{{ __('ui.brand') }}</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-8">
                    <div class="lg:col-span-3 flex flex-col gap-2">
                        <span class="font-label text-xs uppercase tracking-[2px] text-accent mb-1">{{ __('ui.nav.navigation_title') }}</span>
                        <a href="{{ route('home') }}" class="text-sm text-on-footer/90 hover:text-on-footer">{{ __('ui.nav.home') }}</a>
                        <a href="{{ route('about') }}" class="text-sm text-on-footer/90 hover:text-on-footer">{{ __('ui.nav.about') }}</a>
                        <a href="{{ route('products.index') }}" class="text-sm text-on-footer/90 hover:text-on-footer">{{ __('ui.nav.products') }}</a>
                        <a href="{{ route('wholesale') }}" class="text-sm text-on-footer/90 hover:text-on-footer">{{ __('ui.nav.reseller') }}</a>
                        <a href="{{ route('contact') }}" class="text-sm text-on-footer/90 hover:text-on-footer">{{ __('ui.nav.contact') }}</a>
                        <a href="{{ route('testimoni', ['locale' => $currentLocale]) }}" class="text-sm text-on-footer/90 hover:text-on-footer">{{ __('ui.testimoni_judul') }}</a>
                        <a href="{{ route('privacy') }}" class="text-sm text-on-footer/90 hover:text-on-footer">{{ __('ui.nav.privacy') }}</a>
                    </div>

                    <div class="lg:col-span-4 flex flex-col gap-2">
                        <span class="font-label text-xs uppercase tracking-[2px] text-accent mb-1">{{ __('ui.nav.contact') }}</span>
                        @php
                            $footerAddress = trim((string) \App\Models\Setting::getValue("store_address_{$currentLocale}", ''))
                                ?: trim((string) \App\Models\Setting::getValue('store_address_id', ''))
                                ?: __('ui.nav.address');
                            $footerEmail = trim((string) \App\Models\Setting::getValue('store_email', ''))
                                ?: __('ui.nav.email');
                            $footerHours = trim((string) \App\Models\Setting::getValue("store_hours_{$currentLocale}", ''))
                                ?: trim((string) \App\Models\Setting::getValue('store_hours_id', ''))
                                ?: __('ui.nav.hours');
                        @endphp
                        <p class="text-sm text-on-footer/90">{{ $footerAddress }}</p>
                        <p class="text-sm text-on-footer/90">{{ $footerEmail }}</p>
                    </div>

                    <div class="lg:col-span-3 flex flex-col gap-2">
                        <span class="font-label text-xs uppercase tracking-[2px] text-accent mb-1">{{ __('ui.nav.whatsapp_title') }}</span>
                        <a href="{{ $contactWaUrl }}" target="_blank" rel="noopener noreferrer" class="text-sm text-on-footer underline underline-offset-4 decoration-accent w-fit">
                            +{{ \App\Models\Setting::getValue('whatsapp_number', '6281238409120') }}
                        </a>
                        <span class="text-sm text-on-footer/75">{{ $footerHours }}</span>
                    </div>

                    <div class="lg:col-span-2 flex flex-col lg:items-end justify-start gap-2">
                        <span class="font-label text-xs uppercase tracking-[2px] text-accent mb-1">{{ __('ui.nav.language_title') }}</span>
                        <div class="flex items-center gap-2 text-sm">
                            <a href="{{ \App\Support\PublicHelper::switchLocaleUrl(request(), 'id') }}" class="{{ $currentLocale === 'id' ? 'text-on-footer font-semibold' : 'text-on-footer/70 hover:text-on-footer' }}">ID</a>
                            <span class="text-accent">/</span>
                            <a href="{{ \App\Support\PublicHelper::switchLocaleUrl(request(), 'en') }}" class="{{ $currentLocale === 'en' ? 'text-on-footer font-semibold' : 'text-on-footer/70 hover:text-on-footer' }}">EN</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                <p class="text-xs text-on-footer/80">
                    {{ __('ui.nav.copyright', ['year' => date('Y')]) }}
                </p>
            </div>
        </div>
    </footer>

    <div id="cookie-notice" role="region" aria-label="Cookie Notice" class="hidden fixed bottom-0 left-0 right-0 z-40 bg-footer text-on-footer border-t border-accent/40">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12 py-3.5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
            <div class="flex items-baseline gap-2 flex-wrap text-sm">
                <p class="text-on-footer/95">{{ __('ui.cookie.message') }}</p>
                <a href="{{ route('privacy') }}" class="text-on-footer underline underline-offset-4 decoration-accent whitespace-nowrap hover:opacity-80">
                    {{ __('ui.cookie.link') }}
                </a>
            </div>
            <button type="button" id="cookie-accept-btn" class="bg-accent text-on-surface px-5 py-2 rounded-sm font-label text-sm font-medium whitespace-nowrap hover:opacity-90 cursor-pointer">
                {{ __('ui.cookie.accept') }}
            </button>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggle = document.getElementById('mobile-menu-toggle');
            const menu = document.getElementById('mobile-menu');
            if (toggle && menu) {
                toggle.addEventListener('click', function () {
                    const expanded = toggle.getAttribute('aria-expanded') === 'true';
                    toggle.setAttribute('aria-expanded', String(!expanded));
                    menu.classList.toggle('hidden');
                });
            }

            const cookieBar = document.getElementById('cookie-notice');
            const acceptBtn = document.getElementById('cookie-accept-btn');
            if (cookieBar && acceptBtn) {
                try {
                    if (!localStorage.getItem('cookie_notice_accepted')) {
                        cookieBar.classList.remove('hidden');
                    }
                    acceptBtn.addEventListener('click', function () {
                        localStorage.setItem('cookie_notice_accepted', '1');
                        cookieBar.classList.add('hidden');
                    });
                } catch (e) {
                    cookieBar.classList.remove('hidden');
                }
            }
        });
    </script>
    @livewireScripts
    @stack('scripts')
</body>
</html>
