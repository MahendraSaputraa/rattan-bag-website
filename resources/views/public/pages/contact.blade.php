@extends('layouts.public')

@section('title', __('ui.nav.contact') . ' — ' . __('ui.brand'))

@section('content')
    @php
        $waUrl = \App\Support\PublicHelper::whatsappUrl(__('ui.catalog.wa_general_message'));
    @endphp

    <section class="w-full bg-surface py-10 md:py-14">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                <div class="lg:col-span-6 flex flex-col items-start gap-4">
                    <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium">
                        {{ __('ui.contact.eyebrow') }}
                    </span>
                    <h1 class="font-display text-4xl sm:text-5xl lg:text-6xl text-on-surface">
                        {{ __('ui.contact.title') }}
                    </h1>
                    <p class="font-body text-base sm:text-lg text-on-surface/90 max-w-xl leading-relaxed">
                        {{ __('ui.contact.subtitle') }}
                    </p>
                    <div class="pt-2 flex flex-col items-start gap-2">
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center bg-primary text-on-primary px-7 py-3.5 rounded-sm font-label text-sm font-medium transition-opacity hover:opacity-90">
                            {{ __('ui.contact.cta') }}
                        </a>
                        <p class="font-label text-xs text-primary">{{ __('ui.contact.reply_note') }}</p>
                    </div>
                </div>
                <div class="lg:col-span-6">
                    <div class="aspect-[4/3] w-full overflow-hidden bg-surface-alt">
                        <img src="{{ asset('images/brand/workshop-wide.png') }}" alt="{{ __('ui.contact.title') }}" class="w-full h-full object-cover">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="w-full bg-surface-alt py-10 md:py-12">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="md:border-r md:border-accent md:pr-6 flex flex-col gap-2">
                    <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium">{{ __('ui.contact.address_label') }}</span>
                    <p class="font-body text-base text-on-surface">{{ $storeAddress }}</p>
                    <p class="font-body text-sm text-on-surface/75">{{ __('ui.contact.address_note') }}</p>
                    @if (filled($storeMapsUrl))
                        <a href="{{ $storeMapsUrl }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-flex items-center font-label text-xs font-medium text-primary border-b border-accent pb-0.5 w-fit hover:border-primary transition-colors">
                            {{ __('ui.contact.maps_cta') }} &rarr;
                        </a>
                    @endif
                </div>
                <div class="md:border-r md:border-accent md:pr-6 flex flex-col gap-2">
                    <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium">{{ __('ui.contact.hours_label') }}</span>
                    <p class="font-body text-base text-on-surface tabular-nums">{{ $storeHours }}</p>
                    <p class="font-body text-sm text-on-surface/75">{{ __('ui.contact.hours_note') }}</p>
                </div>
                <div class="flex flex-col gap-2">
                    <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium">{{ __('ui.contact.connect_label') }}</span>
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="font-body text-base text-on-surface border-b border-accent pb-0.5 w-fit hover:border-primary tabular-nums">
                        WhatsApp: +{{ $whatsappNumber }}
                    </a>
                    <span class="font-body text-sm text-on-surface/80">{{ $storeEmail }}</span>
                </div>
            </div>

            @if (filled($storeMapsEmbedUrl))
                <div class="mt-8 pt-8 border-t border-accent/60">
                    <h2 class="font-headline text-xl text-on-surface mb-4">{{ __('ui.contact.maps_heading') }}</h2>
                    <div class="aspect-[16/7] w-full overflow-hidden rounded-sm border border-accent bg-surface">
                        <iframe
                            src="{{ $storeMapsEmbedUrl }}"
                            class="w-full h-full border-0"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen
                        ></iframe>
                    </div>
                </div>
            @endif
        </div>
    </section>

    <section class="w-full bg-surface py-10 md:py-12">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12 flex flex-col items-start gap-4">
            <p class="font-headline text-2xl sm:text-3xl text-on-surface max-w-2xl">
                {{ __('ui.contact.reseller_prompt', ['min_qty' => $resellerMinQty]) }}
            </p>
            <a href="{{ route('about') }}#kemitraan-wholesale" class="font-label text-sm font-medium text-primary border-b border-accent pb-1 hover:border-primary transition-colors">
                {{ __('ui.contact.reseller_link') }}
            </a>
        </div>
    </section>
@endsection
