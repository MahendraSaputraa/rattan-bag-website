@extends('layouts.public')

@section('title', __('ui.catalog.title') . ' — ' . __('ui.brand'))

@section('content')
    <section class="w-full bg-surface pt-10 pb-6 md:pt-12 md:pb-8">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12 flex flex-col items-start gap-3">
            <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium">
                {{ __('ui.catalog.eyebrow') }}
            </span>
            <h1 class="font-display text-3xl sm:text-5xl text-on-surface">
                {{ __('ui.catalog.title') }}
            </h1>
            <p class="font-body text-base sm:text-lg text-on-surface/85 max-w-2xl">
                {{ __('ui.catalog.subtitle') }}
            </p>
        </div>
    </section>

    <section class="w-full bg-surface pb-12 md:pb-16">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
            {{-- Quiet Search & Category Filter Toolbar --}}
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-5 border-b border-accent pb-5 mb-8">
                <form method="GET" action="{{ route('products.index') }}" class="flex items-center gap-3 w-full lg:w-80">
                    @if ($categorySlug !== '')
                        <input type="hidden" name="category" value="{{ $categorySlug }}">
                    @endif
                    <label for="search-produk" class="sr-only">{{ __('ui.catalog.search_placeholder') }}</label>
                    <input
                        id="search-produk"
                        name="search"
                        type="search"
                        value="{{ $search }}"
                        placeholder="{{ __('ui.catalog.search_placeholder') }}"
                        class="w-full border-0 border-b border-accent bg-transparent px-0 py-2 font-body text-base text-on-surface placeholder:text-primary/70 focus:border-primary focus:outline-none"
                    >
                    <button type="submit" class="border border-primary text-primary px-4 py-1.5 rounded-sm font-label text-sm font-medium hover:bg-primary hover:text-on-primary transition-colors cursor-pointer">
                        {{ __('ui.catalog.search_button') }}
                    </button>
                </form>

                <nav aria-label="Filter kategori" class="flex flex-wrap items-center gap-5">
                    <a
                        href="{{ route('products.index', array_filter(['search' => $search])) }}"
                        class="font-label text-sm font-medium pb-1 transition-colors {{ $categorySlug === '' ? 'text-on-surface border-b border-primary' : 'text-primary hover:text-on-surface' }}"
                    >
                        {{ __('ui.catalog.all_categories') }}
                    </a>
                    @foreach ($categories as $category)
                        <a
                            href="{{ route('products.index', array_filter(['category' => $category->slug, 'search' => $search])) }}"
                            class="font-label text-sm font-medium pb-1 transition-colors {{ $categorySlug === $category->slug ? 'text-on-surface border-b border-primary' : 'text-primary hover:text-on-surface' }}"
                        >
                            {{ $category->translated('name') }}
                        </a>
                    @endforeach
                </nav>
            </div>

            @if ($products->isEmpty())
                <div class="bg-surface-alt border border-accent/60 rounded-sm p-8 text-center">
                    <h2 class="font-headline text-xl text-on-surface mb-2">{{ __('ui.catalog.empty_title') }}</h2>
                    <p class="font-body text-sm text-on-surface/80 mb-5">{{ __('ui.catalog.empty_body') }}</p>
                    <a href="{{ route('products.index') }}" class="inline-flex items-center justify-center bg-primary text-on-primary px-5 py-2.5 rounded-sm font-label text-sm font-medium">
                        {{ __('ui.catalog.reset_filter') }}
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>

                @if ($products->hasPages())
                    <div class="mt-10 border-t border-accent pt-6">
                        {{ $products->links() }}
                    </div>
                @endif
            @endif
        </div>
    </section>

    <section class="w-full bg-surface-alt py-10 md:py-12">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12 flex flex-col items-start gap-4">
            <p class="font-headline text-2xl sm:text-3xl text-on-surface max-w-2xl">
                {{ __('ui.catalog.closing_title') }}
            </p>
            <a href="{{ \App\Support\PublicHelper::whatsappUrl(__('ui.catalog.wa_general_message')) }}" target="_blank" rel="noopener noreferrer" class="font-label text-sm font-medium text-primary border-b border-accent pb-1 hover:border-primary transition-colors">
                {{ __('ui.catalog.closing_cta') }}
            </a>
        </div>
    </section>
@endsection
