@props(['product'])

@php
    $imageUrl = $product->primaryImage
        ? $product->primaryImage->url()
        : asset('images/brand/product-sample-1.png');
    $outOfStock = $product->isOutOfStock();
@endphp

<a href="{{ route('products.show', ['product' => $product->slug]) }}" class="group block focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary">
    <div class="aspect-[4/5] w-full overflow-hidden bg-surface-alt rounded-none mb-3 relative">
        <img
            src="{{ $imageUrl }}"
            alt="{{ $product->translated('name') }}"
            loading="lazy"
            class="w-full h-full object-cover transition-transform duration-300 ease-out group-hover:scale-[1.02] {{ $outOfStock ? 'opacity-65' : '' }}"
        >
    </div>
    @if ($product->category || filled($product->code))
        <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 mb-1">
            @if ($product->category)
                <p class="font-label text-xs uppercase tracking-[1.5px] text-primary">
                    {{ $product->category->translated('name') }}
                </p>
            @endif
            @if ($product->category && filled($product->code))
                <span class="font-label text-xs text-accent" aria-hidden="true">·</span>
            @endif
            @if (filled($product->code))
                <span class="font-label text-xs text-primary/80 tracking-wide">{{ $product->code }}</span>
            @endif
        </div>
    @endif
    <h3 class="font-body text-base sm:text-lg text-on-surface mb-1 group-hover:text-primary transition-colors">
        {{ $product->translated('name') }}
    </h3>
    <div class="flex items-baseline gap-3">
        <span class="font-title text-sm sm:text-base font-medium tabular-nums {{ $outOfStock ? 'line-through text-on-surface/55' : 'text-on-surface' }}">
            {{ $product->formattedPrice() }}
        </span>
        @if ($outOfStock)
            <span class="font-label text-xs sm:text-sm font-semibold text-red-600">
                {{ __('ui.catalog.out_of_stock') }}
            </span>
        @endif
    </div>
</a>
