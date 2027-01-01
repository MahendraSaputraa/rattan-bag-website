@extends('layouts.public')

@section('title', $product->translated('name') . ' — ' . __('ui.brand'))
@section('deskripsi', \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($product->translated('description')), 150))
@if ($product->images->isNotEmpty())
    @section('gambar', url($product->images->first()->url()))
@endif

@section('content')
    @php
        $gallery = $product->images->map(fn ($img) => $img->url())->values()->all();
        if (empty($gallery)) {
            $gallery = [asset('images/brand/product-sample-1.png')];
        }
        $outOfStock = $product->isOutOfStock();
    @endphp

    <section class="w-full bg-surface pt-6 pb-12 md:pt-8 md:pb-14">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
            {{-- Breadcrumb --}}
            <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-2 font-label text-xs sm:text-sm text-primary">
                <a href="{{ route('products.index') }}" class="hover:text-on-surface transition-colors">{{ __('ui.nav.products') }}</a>
                @if ($product->category)
                    <span class="text-accent" aria-hidden="true">/</span>
                    <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="hover:text-on-surface transition-colors">
                        {{ $product->category->translated('name') }}
                    </a>
                @endif
                <span class="text-accent" aria-hidden="true">/</span>
                <span class="text-on-surface">{{ $product->translated('name') }}@if (filled($product->code)) ({{ $product->code }})@endif</span>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                {{-- Gallery --}}
                <div class="lg:col-span-7 flex flex-col gap-3">
                    <div class="aspect-[4/5] w-full overflow-hidden bg-surface-alt">
                        <img
                            id="main-product-image"
                            src="{{ $gallery[0] }}"
                            alt="{{ $product->translated('name') }}"
                            class="w-full h-full object-cover {{ $outOfStock ? 'opacity-75' : '' }}"
                        >
                    </div>

                    @if (count($gallery) > 1)
                        <div class="grid grid-cols-4 gap-3">
                            @foreach ($gallery as $index => $url)
                                <button
                                    type="button"
                                    data-gallery-src="{{ $url }}"
                                    class="gallery-thumb aspect-[4/5] w-full overflow-hidden bg-surface-alt border p-0 cursor-pointer {{ $index === 0 ? 'border-primary' : 'border-transparent hover:border-accent' }}"
                                >
                                    <img src="{{ $url }}" alt="{{ $product->translated('name') }} - {{ $index + 1 }}" class="w-full h-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Sticky Product Info --}}
                <div class="lg:col-span-5 lg:sticky lg:top-24 flex flex-col items-start gap-4">
                    @if ($product->category || filled($product->code))
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            @if ($product->category)
                                <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium">
                                    {{ $product->category->translated('name') }}
                                </span>
                            @endif
                            @if ($product->category && filled($product->code))
                                <span class="font-label text-xs text-accent" aria-hidden="true">·</span>
                            @endif
                            @if (filled($product->code))
                                <span class="font-label text-xs uppercase tracking-wide text-primary/80">
                                    {{ $product->code }}
                                </span>
                            @endif
                        </div>
                    @endif

                    <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl text-on-surface leading-tight">
                        {{ $product->translated('name') }}
                    </h1>

                    <div class="flex flex-col gap-1">
                        <div class="flex items-baseline gap-3 flex-wrap">
                            <span class="font-title text-xl sm:text-2xl font-medium tabular-nums {{ $outOfStock ? 'line-through text-on-surface/55' : 'text-on-surface' }}">
                                {{ $product->formattedPrice() }}
                            </span>

                            @if ($outOfStock)
                                <span class="font-label text-sm sm:text-base font-semibold text-red-600">
                                    {{ __('ui.catalog.out_of_stock') }}
                                </span>
                            @endif
                        </div>

                        @if (! $outOfStock)
                            <span class="font-body text-sm text-primary font-medium">
                                {{ __('ui.catalog.in_stock', ['stock' => $product->stock]) }}
                            </span>
                        @endif

                        @if ($product->stock_updated_at)
                            <span class="font-label text-xs text-on-surface/65">
                                {{ __('ui.catalog.stock_updated', ['time' => $product->stock_updated_at->translatedFormat('d M Y H:i')]) }}
                            </span>
                        @endif
                    </div>

                    <div class="font-body text-base text-on-surface/90 leading-relaxed pt-1">
                        {!! nl2br(e($product->translated('description'))) !!}
                    </div>

                    @php
                        $formattedWeight = $product->formattedWeight();
                        $leadTime = $product->translated('preorder_lead_time');
                        if (! filled($leadTime)) {
                            $loc = app()->getLocale();
                            $leadTime = trim((string) \App\Models\Setting::getValue("wholesale_lead_time_{$loc}", ''))
                                ?: trim((string) \App\Models\Setting::getValue('wholesale_lead_time_id', ''));
                        }
                    @endphp
                    @if ($formattedWeight || filled($leadTime))
                        <div class="w-full border-t border-b border-accent/60 py-3 flex flex-col gap-2 text-sm">
                            @if ($formattedWeight)
                                <div class="flex items-baseline justify-between gap-4">
                                    <span class="font-label text-primary">{{ __('ui.catalog.weight_label') }}</span>
                                    <span class="font-body font-medium text-on-surface tabular-nums">
                                        {{ $formattedWeight }}
                                        <span class="text-xs font-normal text-on-surface/65">({{ __('ui.catalog.weight_note') }})</span>
                                    </span>
                                </div>
                            @endif
                            @if (filled($leadTime))
                                <div class="flex items-baseline justify-between gap-4">
                                    <span class="font-label text-primary">{{ __('ui.catalog.lead_time_label') }}</span>
                                    <span class="font-body font-medium text-on-surface">{{ $leadTime }}</span>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="w-full pt-2 flex flex-col gap-3">
                        @if ($outOfStock)
                            <a
                                href="{{ $whatsappProductUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="w-full inline-flex items-center justify-center bg-primary text-on-primary px-6 py-3.5 rounded-sm font-label text-sm font-medium transition-opacity hover:opacity-90"
                            >
                                {{ __('ui.catalog.ask_whatsapp') }}
                            </a>
                        @else
                            <button
                                type="button"
                                data-tambah-keranjang="{{ $product->id }}"
                                data-berhasil="{{ __('ui.keranjang_berhasil') }}"
                                class="w-full inline-flex items-center justify-center border border-primary text-primary px-6 py-3.5 rounded-sm font-label text-sm font-medium transition-colors hover:bg-primary hover:text-on-primary cursor-pointer"
                            >
                                {{ __('ui.keranjang_tambah') }}
                            </button>

                            <form
                                method="POST"
                                action="{{ route('whatsapp.order', ['locale' => app()->getLocale(), 'product' => $product->slug]) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="w-full"
                            >
                                @csrf
                                <button
                                    type="submit"
                                    class="w-full inline-flex items-center justify-center bg-primary text-on-primary px-6 py-3.5 rounded-sm font-label text-sm font-medium transition-opacity hover:opacity-90 cursor-pointer"
                                >
                                    {{ __('ui.catalog.order_whatsapp') }}
                                </button>
                            </form>
                        @endif

                        <p class="font-label text-xs text-primary leading-relaxed">
                            {{ __('ui.catalog.stock_disclaimer') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Narasi Budaya --}}
    <section class="w-full bg-surface-alt py-10 md:py-14">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
            @php
                // Foto kedua sesuai urutan di tab Galeri Foto
                $fotoCerita = $product->images->values()->get(1);
            @endphp

            <div class="grid gap-8 md:grid-cols-[2fr_3fr]">
                <div class="relative h-72 md:h-auto overflow-hidden bg-surface">
                    @if ($fotoCerita)
                        <img
                            src="{{ $fotoCerita->url() }}"
                            alt=""
                            loading="lazy"
                            class="absolute inset-0 h-full w-full object-cover"
                        >
                    @else
                        <img
                            src="{{ asset('images/brand/artisan-hands.webp') }}"
                            alt=""
                            loading="lazy"
                            class="absolute inset-0 h-full w-full object-cover object-[50%_20%]"
                        >
                    @endif
                </div>
                <div class="flex flex-col items-start gap-4">
                    <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium">
                        {{ __('ui.catalog.narrative_eyebrow') }}
                    </span>
                    <h2 class="font-headline text-2xl sm:text-3xl text-on-surface">
                        {{ __('ui.catalog.narrative_heading') }}
                    </h2>
                    <div class="font-body text-base text-on-surface/90 leading-relaxed">
                        {!! nl2br(e($product->translated('cultural_narrative'))) !!}
                    </div>
                    <div class="border-t border-accent pt-4 mt-2 w-full">
                        <h3 class="font-headline text-lg text-on-surface mb-1">{{ __('ui.catalog.care_heading') }}</h3>
                        <p class="font-body text-sm text-on-surface/85 leading-relaxed">{{ __('ui.catalog.care_body') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Produk Lainnya --}}
    @if ($relatedProducts->isNotEmpty())
        <section class="w-full bg-surface py-10 md:py-14">
            <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
                <div class="flex items-baseline justify-between mb-6 md:mb-8 border-b border-accent pb-4">
                    <h2 class="font-headline text-2xl sm:text-3xl text-on-surface">{{ __('ui.catalog.related_title') }}</h2>
                    <a href="{{ route('products.index') }}" class="font-label text-sm font-medium text-primary border-b border-accent pb-0.5 hover:border-primary">
                        {{ __('ui.home.view_all') }}
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
                    @foreach ($relatedProducts as $related)
                        <x-product-card :product="$related" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const mainImg = document.getElementById('main-product-image');
        const thumbs = document.querySelectorAll('.gallery-thumb');
        thumbs.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const src = btn.getAttribute('data-gallery-src');
                if (mainImg && src) {
                    mainImg.src = src;
                }
                thumbs.forEach(function (t) {
                    t.classList.remove('border-primary');
                    t.classList.add('border-transparent');
                });
                btn.classList.remove('border-transparent');
                btn.classList.add('border-primary');
            });
        });
    });
</script>
@endpush
