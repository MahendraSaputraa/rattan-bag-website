<div class="bg-surface border border-accent rounded-sm p-6 sm:p-8">
    <div class="mb-6">
        <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium block mb-1">
            {{ __('ui.reseller.calc_eyebrow') }}
        </span>
        <h3 class="font-headline text-2xl text-on-surface">
            {{ __('ui.reseller.calc_title') }}
        </h3>
    </div>

    <form wire:submit="calculateEstimate" class="space-y-5">
        <div class="space-y-4">
            @foreach ($items as $index => $item)
                @php
                    $currentProductId = is_numeric($item['product_id'] ?? null) ? (int) $item['product_id'] : null;
                @endphp
                <div wire:key="calc-row-{{ $index }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 sm:gap-4 items-start">
                    <div class="{{ count($items) > 1 ? 'sm:col-span-7' : 'sm:col-span-8' }} flex flex-col gap-1.5">
                        @if ($index === 0)
                            <label for="calc-product-{{ $index }}" class="font-label text-sm font-medium text-on-surface">
                                {{ __('ui.reseller.select_product') }}
                            </label>
                        @endif
                        <select
                            id="calc-product-{{ $index }}"
                            wire:model.live="items.{{ $index }}.product_id"
                            class="w-full bg-surface border border-accent rounded-sm px-3 py-2.5 font-body text-sm sm:text-base text-on-surface focus:border-primary focus:outline-none"
                        >
                            @foreach ($products as $productOption)
                                @php
                                    $usedElsewhere = in_array($productOption->id, $selectedProductIds, true) && $productOption->id !== $currentProductId;
                                @endphp
                                <option value="{{ $productOption->id }}" @disabled($usedElsewhere)>
                                    {{ $productOption->translated('name', $locale) }}@if (filled($productOption->code)) ({{ $productOption->code }})@endif — {{ $productOption->formattedPrice() }}
                                </option>
                            @endforeach
                        </select>
                        @error("items.{$index}.product_id")
                            <span class="text-xs text-red-700">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="{{ count($items) > 1 ? 'sm:col-span-3' : 'sm:col-span-4' }} flex flex-col gap-1.5">
                        @if ($index === 0)
                            <label for="calc-qty-{{ $index }}" class="font-label text-sm font-medium text-on-surface">
                                {{ __('ui.reseller.quantity_label') }}
                            </label>
                        @endif
                        <input
                            id="calc-qty-{{ $index }}"
                            type="text"
                            inputmode="numeric"
                            wire:model.live.debounce.250ms="items.{{ $index }}.quantity"
                            class="w-full bg-surface border border-accent rounded-sm px-3 py-2.5 font-body text-sm sm:text-base text-on-surface tabular-nums focus:border-primary focus:outline-none"
                        >
                        @error("items.{$index}.quantity")
                            <span class="text-xs text-red-700">{{ $message }}</span>
                        @enderror
                    </div>

                    @if (count($items) > 1)
                        <div class="sm:col-span-2 flex flex-col gap-1.5">
                            @if ($index === 0)
                                <span class="hidden sm:block font-label text-sm font-medium text-transparent select-none" aria-hidden="true">&nbsp;</span>
                            @endif
                            <button
                                type="button"
                                wire:click="removeItem({{ $index }})"
                                class="w-full border border-accent text-primary px-3 py-2.5 rounded-sm font-label text-xs sm:text-sm font-medium hover:border-primary hover:text-on-surface transition-colors cursor-pointer"
                            >
                                {{ __('ui.reseller.remove_product') }}
                            </button>
                        </div>
                    @endif
                </div>
            @endforeach

            @if ($canAddMoreProducts)
                <div>
                    <button
                        type="button"
                        wire:click="addItem"
                        class="inline-flex items-center gap-1.5 border border-primary text-primary px-4 py-2 rounded-sm font-label text-sm font-medium hover:bg-primary hover:text-on-primary transition-colors cursor-pointer"
                    >
                        <span>+</span>
                        <span>{{ __('ui.reseller.add_product') }}</span>
                    </button>
                </div>
            @endif
        </div>

        @if ($estimate)
            @php
                $discountLabelClean = rtrim(rtrim(number_format($estimate['discount_percent'], 2, '.', ''), '0'), '.');
            @endphp
            <div class="border-t border-accent pt-5 flex flex-col gap-3">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs uppercase tracking-[1.5px] font-label text-primary font-medium">
                    <span>
                        @if ($estimate['is_reseller_tier'])
                            {{ __('ui.reseller.tier_reseller', ['discount' => $discountLabelClean]) }}
                        @else
                            {{ __('ui.reseller.tier_normal', ['normal_max' => $estimate['normal_max_qty']]) }}
                        @endif
                    </span>
                    <span class="tabular-nums">
                        {{ __('ui.reseller.total_units', ['qty' => $estimate['total_quantity']]) }}
                    </span>
                </div>

                @if (! $estimate['is_reseller_tier'] && $estimate['remaining_for_wholesale'] > 0)
                    <p class="font-body text-xs sm:text-sm text-primary bg-surface-alt/70 border border-accent/60 rounded-sm px-3 py-2">
                        {{ __('ui.reseller.remaining_hint', ['remaining' => $estimate['remaining_for_wholesale'], 'discount' => $discountLabelClean]) }}
                    </p>
                @endif

                @if (count($estimate['items']) === 1)
                    <div class="flex items-center justify-between text-sm sm:text-base">
                        <span class="text-on-surface/85">{{ __('ui.reseller.unit_price') }}</span>
                        <span class="font-medium text-on-surface tabular-nums">
                            Rp {{ number_format($estimate['items'][0]['unit_price'], 0, ',', '.') }}
                        </span>
                    </div>
                @else
                    <div class="flex flex-col gap-1.5 border-b border-accent/50 pb-3">
                        <span class="font-label text-xs uppercase tracking-[1.2px] text-primary">
                            {{ __('ui.reseller.item_breakdown') }}
                        </span>
                        @foreach ($estimate['items'] as $breakdownItem)
                            @php
                                $itemLabel = $breakdownItem['product_name'] . (filled($breakdownItem['product_code']) ? " ({$breakdownItem['product_code']})" : '');
                            @endphp
                            <div class="flex items-baseline justify-between gap-4 text-sm">
                                <span class="text-on-surface/85">
                                    {{ $itemLabel }} &times; {{ $breakdownItem['quantity'] }}
                                </span>
                                <span class="font-medium text-on-surface tabular-nums shrink-0">
                                    Rp {{ number_format($breakdownItem['normal_subtotal'], 0, ',', '.') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="flex items-center justify-between text-sm sm:text-base">
                    <span class="text-on-surface/85">{{ __('ui.reseller.subtotal') }}</span>
                    <span class="font-medium text-on-surface tabular-nums">
                        Rp {{ number_format($estimate['normal_subtotal'], 0, ',', '.') }}
                    </span>
                </div>

                <div class="flex items-center justify-between text-sm sm:text-base {{ $estimate['is_reseller_tier'] ? 'text-primary' : 'text-on-surface/50' }}">
                    <span>
                        {{ __('ui.reseller.discount_label', ['discount' => $discountLabelClean]) }}
                    </span>
                    <span class="font-medium tabular-nums">
                        @if ($estimate['discount_amount'] > 0)
                            - Rp {{ number_format($estimate['discount_amount'], 0, ',', '.') }}
                        @else
                            Rp 0
                        @endif
                    </span>
                </div>

                <div class="border-t border-accent pt-3 mt-1 flex items-baseline justify-between">
                    <span class="font-headline text-xl text-on-surface">{{ __('ui.reseller.total_estimate') }}</span>
                    <span class="font-headline text-2xl text-on-surface tabular-nums">
                        Rp {{ number_format($estimate['total_estimate'], 0, ',', '.') }}
                    </span>
                </div>
            </div>
        @endif

        <div class="flex flex-col items-start gap-3 pt-1">
            <button
                type="button"
                wire:click="proceedToWhatsapp"
                data-whatsapp-url="{{ $whatsappUrl }}"
                class="w-full inline-flex items-center justify-center bg-primary text-on-primary px-6 py-3.5 rounded-sm font-label text-sm font-medium transition-opacity hover:opacity-90 cursor-pointer"
            >
                {{ __('ui.reseller.cta_whatsapp') }}
            </button>
            <p class="font-label text-xs text-primary leading-relaxed">
                {{ __('ui.reseller.disclaimer') }}
            </p>
        </div>
    </form>
</div>

@script
<script>
    $wire.on('open-whatsapp-url', (event) => {
        const url = event?.url || event?.[0]?.url;
        if (!url) {
            return;
        }
        const popup = window.open(url, '_blank', 'noopener,noreferrer');
        if (!popup) {
            window.location.href = url;
        }
    });
</script>
@endscript
