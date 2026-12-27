@extends('layouts.public')

@section('title', __('ui.brand') . ' — ' . __('ui.tagline'))

@section('content')
    {{-- Hero Section (Compact & Balanced per client feedback) --}}
    <section class="w-full bg-surface border-b border-accent/40">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12 py-8 md:py-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center min-h-[380px] lg:min-h-[420px]">
                <div class="lg:col-span-7 flex flex-col items-start gap-4">
                    <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium">
                        {{ __('ui.home.eyebrow') }}
                    </span>
                    <h1 class="font-display text-4xl sm:text-5xl lg:text-6xl leading-[1.08] tracking-tight text-on-surface">
                        <span class="block">{{ __('ui.home.hero_title_line1') }}</span>
                        <span class="block">{{ __('ui.home.hero_title_line2') }}</span>
                    </h1>
                    <div class="font-body text-base sm:text-lg text-on-surface/90 max-w-xl leading-relaxed space-y-2">
                        <p>{{ __('ui.home.hero_subtitle_p1') }}</p>
                        <p>{{ __('ui.home.hero_subtitle_p2') }}</p>
                    </div>
                    <div class="pt-2 flex flex-wrap items-center gap-5">
                        <a href="{{ route('products.index') }}" class="inline-flex items-center justify-center bg-primary text-on-primary px-6 py-3 rounded-sm font-label text-sm font-medium transition-opacity hover:opacity-90">
                            {{ __('ui.home.cta_products') }}
                        </a>
                        <a href="{{ route('wholesale') }}" class="inline-block font-label text-sm font-medium text-primary border-b border-accent pb-0.5 hover:border-primary transition-colors">
                            {{ __('ui.home.cta_reseller') }}
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-5 relative">
                    <div class="relative max-w-md mx-auto lg:ml-auto lg:mr-0">
                        <div class="aspect-[4/3] w-full overflow-hidden bg-surface-alt">
                            <img src="{{ asset('images/brand/hero-rattan.webp') }}" alt="{{ __('ui.home.hero_title') }}" class="w-full h-full object-cover">
                        </div>
                        <div class="hidden sm:block absolute -left-4 -bottom-4 w-24 sm:w-28 aspect-square overflow-hidden bg-surface-alt border-4 border-surface">
                            <img src="{{ asset('images/brand/weave-closeup.webp') }}" alt="Detail anyaman batang ata" class="w-full h-full object-cover">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Produk Favorit (Opsional - dipilih admin, maksimal 6) --}}
    @if ($favoriteProducts->isNotEmpty())
        <section class="w-full bg-surface py-10 md:py-14 border-b border-accent/40">
            <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
                <div class="flex flex-wrap items-baseline justify-between gap-4 mb-6 md:mb-8 border-b border-accent pb-4">
                    <h2 class="font-headline text-2xl sm:text-3xl lg:text-4xl text-on-surface">
                        {{ __('ui.home.favorite_title') }}
                    </h2>
                    <a href="{{ route('products.index') }}" class="font-label text-sm font-medium text-primary border-b border-accent pb-0.5 hover:border-primary transition-colors">
                        {{ __('ui.home.view_all') }}
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
                    @foreach ($favoriteProducts as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Produk Paling Banyak Dibeli (Otomatis dari pesanan Jadi Beli, maks 3 produk) --}}
    @if ($bestSellingProducts->isNotEmpty())
        <section class="w-full bg-surface py-10 md:py-14 border-b border-accent/40">
            <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
                <div class="flex flex-wrap items-baseline justify-between gap-4 mb-6 md:mb-8 border-b border-accent pb-4">
                    <h2 class="font-headline text-2xl sm:text-3xl lg:text-4xl text-on-surface">
                        {{ __('ui.home.best_sellers_title') }}
                    </h2>
                    <a href="{{ route('products.index') }}" class="font-label text-sm font-medium text-primary border-b border-accent pb-0.5 hover:border-primary transition-colors">
                        {{ __('ui.home.view_all') }}
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
                    @foreach ($bestSellingProducts as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Produk Terbaru (6 Produk - FR-03) --}}
    <section class="w-full bg-surface py-10 md:py-14">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
            <div class="flex flex-wrap items-baseline justify-between gap-4 mb-6 md:mb-8 border-b border-accent pb-4">
                <h2 class="font-headline text-2xl sm:text-3xl lg:text-4xl text-on-surface">
                    {{ __('ui.home.latest_title') }}
                </h2>
                <a href="{{ route('products.index') }}" class="font-label text-sm font-medium text-primary border-b border-accent pb-0.5 hover:border-primary transition-colors">
                    {{ __('ui.home.view_all') }}
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
                @foreach ($latestProducts as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </div>
    </section>

    {{-- Story & Process Band (Compact Rhythm) --}}
    <section class="w-full bg-surface-alt py-10 md:py-14">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center mb-10">
                <div class="lg:col-span-4">
                    <div class="aspect-[4/3] w-full max-w-sm mx-auto lg:mx-0 overflow-hidden bg-surface">
                        <img src="{{ asset('images/brand/artisan-hands.webp') }}" alt="{{ __('ui.home.story_title') }}" loading="lazy" class="w-full h-full object-cover object-[50%_20%]">
                    </div>
                </div>
                <div class="lg:col-span-8 flex flex-col items-start gap-4">
                    <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium">
                        {{ __('ui.home.story_eyebrow') }}
                    </span>
                    <h2 class="font-headline text-2xl sm:text-3xl text-on-surface leading-snug">
                        {{ __('ui.home.story_title') }}
                    </h2>
                    <p class="font-body text-base text-on-surface/90 leading-relaxed max-w-2xl">
                        {{ __('ui.home.story_body') }}
                    </p>
                    <a href="{{ route('about') }}" class="font-label text-sm font-medium text-primary border-b border-accent pb-0.5 hover:border-primary transition-colors">
                        {{ __('ui.home.story_link') }}
                    </a>
                </div>
            </div>

            <div class="border-t border-accent pt-8">
                <h3 class="font-headline text-xl sm:text-2xl text-on-surface mb-6">
                    {{ __('ui.home.process_title') }}
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 md:gap-8">
                    @foreach (__('ui.home.steps') as $step)
                        <div class="flex flex-col gap-2">
                            <span class="font-display text-3xl text-primary">{{ $step['num'] }}</span>
                            <h4 class="font-headline text-lg text-on-surface">{{ $step['title'] }}</h4>
                            <p class="font-body text-sm sm:text-base text-on-surface/85 leading-relaxed">{{ $step['desc'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Quote Band --}}
    <section class="w-full bg-footer text-on-footer py-10 md:py-12">
        <div class="max-w-4xl mx-auto px-5 sm:px-8 text-center">
            <blockquote class="font-headline text-xl sm:text-2xl lg:text-3xl leading-relaxed text-on-footer">
                {{ __('ui.home.quote') }}
            </blockquote>
        </div>
    </section>

    {{-- Reseller Teaser --}}
    <section class="w-full bg-surface py-10 md:py-14">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-6 flex flex-col items-start gap-4">
                    <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium">
                        {{ __('ui.home.reseller_eyebrow') }}
                    </span>
                    <h2 class="font-headline text-2xl sm:text-3xl lg:text-4xl text-on-surface leading-tight">
                        <span class="block">{{ __('ui.home.reseller_title_line1') }}</span>
                        <span class="block">{{ __('ui.home.reseller_title_line2', ['min_qty' => $resellerMinQty]) }}</span>
                    </h2>
                    <p class="font-body text-base text-on-surface/90 max-w-xl leading-relaxed">
                        <span class="block">{{ __('ui.home.reseller_body_line1') }}</span>
                        <span class="block">{{ __('ui.home.reseller_body_line2') }}</span>
                    </p>
                    <a href="{{ route('wholesale') }}" class="inline-flex items-center justify-center bg-primary text-on-primary px-6 py-3 rounded-sm font-label text-sm font-medium transition-opacity hover:opacity-90">
                        {{ __('ui.home.reseller_cta') }}
                    </a>
                </div>
                <div class="lg:col-span-6">
                    <div class="aspect-[16/10] w-full overflow-hidden bg-surface-alt">
                        <img src="{{ asset('images/brand/workshop-wide.webp') }}" alt="{{ __('ui.home.reseller_eyebrow') }}" loading="lazy" class="w-full h-full object-cover object-[50%_20%]">
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($testimonials->isNotEmpty())
        <section class="w-full bg-surface-alt py-10 md:py-14 border-t border-accent/40">
            <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
                <div class="flex flex-col items-start gap-2 mb-8">
                    <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium">
                        {{ __('ui.testimonials.eyebrow') }}
                    </span>
                    <h2 class="font-headline text-2xl sm:text-3xl text-on-surface">
                        {{ __('ui.testimonials.title') }}
                    </h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($testimonials as $testimonial)
                        <article class="bg-surface border border-accent/70 rounded-sm p-6 flex flex-col justify-between gap-4">
                            <div>
                                <div class="text-primary text-sm mb-3 tracking-widest" aria-label="{{ $testimonial->rating }}/5">
                                    {{ str_repeat('★', $testimonial->rating) }}{{ str_repeat('☆', max(0, 5 - $testimonial->rating)) }}
                                </div>
                                <p class="font-body text-sm sm:text-base text-on-surface/90 leading-relaxed">
                                    “{{ $testimonial->translated('content') }}”
                                </p>
                            </div>
                            <div class="border-t border-accent/50 pt-3">
                                <p class="font-headline text-base text-on-surface">{{ $testimonial->buyer_name }}</p>
                                @if (filled($testimonial->translated('buyer_role')))
                                    <p class="font-label text-xs text-primary">{{ $testimonial->translated('buyer_role') }}</p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
