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
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
            <div class="sm:col-span-8 flex flex-col gap-1.5">
                <label for="calc-product" class="font-label text-sm font-medium text-on-surface">
                    {{ __('ui.reseller.select_product') }}
                </label>
                <select
                    id="calc-product"
                    wire:model.live="productId"
                    class="w-full bg-surface border border-accent rounded-sm px-3 py-2.5 font-body text-sm sm:text-base text-on-surface focus:border-primary focus:outline-none"
                >
                    @foreach ($products as $item)
                        <option value="{{ $item->id }}">
                            {{ $item->translated('name', $locale) }}@if (filled($item->code)) ({{ $item->code }})@endif — {{ $item->formattedPrice() }}
                        </option>
                    @endforeach
                </select>
                @error('productId')
                    <span class="text-xs text-red-700">{{ $message }}</span>
                @enderror
            </div>

            <div class="sm:col-span-4 flex flex-col gap-1.5">
                <label for="calc-qty" class="font-label text-sm font-medium text-on-surface">
                    {{ __('ui.reseller.quantity_label') }}
                </label>
                <input
                    id="calc-qty"
                    type="text"
                    inputmode="numeric"
                    wire:model.live.debounce.250ms="quantity"
                    class="w-full bg-surface border border-accent rounded-sm px-3 py-2.5 font-body text-sm sm:text-base text-on-surface tabular-nums focus:border-primary focus:outline-none"
                >
                @error('quantity')
                    <span class="text-xs text-red-700">{{ $message }}</span>
                @enderror
            </div>
        </div>

        @if ($estimate)
            <div class="border-t border-accent pt-5 flex flex-col gap-3">
                <div class="flex items-center justify-between text-xs uppercase tracking-[1.5px] font-label text-primary font-medium">
                    <span>
                        @if ($estimate['is_reseller_tier'])
                            {{ __('ui.reseller.tier_reseller', ['discount' => rtrim(rtrim(number_format($estimate['discount_percent'], 2, '.', ''), '0'), '.')]) }}
                        @else
                            {{ __('ui.reseller.tier_normal', ['min_qty' => $estimate['min_qty_threshold']]) }}
                        @endif
                    </span>
                </div>

                <div class="flex items-center justify-between text-sm sm:text-base">
                    <span class="text-on-surface/85">{{ __('ui.reseller.unit_price') }}</span>
                    <span class="font-medium text-on-surface tabular-nums">
                        Rp {{ number_format($estimate['unit_price'], 0, ',', '.') }}
                    </span>
                </div>

                <div class="flex items-center justify-between text-sm sm:text-base">
                    <span class="text-on-surface/85">{{ __('ui.reseller.subtotal') }}</span>
                    <span class="font-medium text-on-surface tabular-nums">
                        Rp {{ number_format($estimate['normal_subtotal'], 0, ',', '.') }}
                    </span>
                </div>

                <div class="flex items-center justify-between text-sm sm:text-base {{ $estimate['is_reseller_tier'] ? 'text-primary' : 'text-on-surface/50' }}">
                    <span>
                        {{ __('ui.reseller.discount_label', ['discount' => rtrim(rtrim(number_format($estimate['discount_percent'], 2, '.', ''), '0'), '.')]) }}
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
