@extends('layouts.public')

@section('title', __('ui.nav.about') . ' — ' . __('ui.brand'))

@section('content')
    <section class="w-full bg-surface py-10 md:py-14">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
            <div class="flex flex-col items-start gap-3 mb-8">
                <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium">
                    {{ __('ui.about.eyebrow') }}
                </span>
                <h1 class="font-display text-3xl sm:text-5xl lg:text-6xl text-on-surface max-w-3xl leading-tight">
                    {{ __('ui.about.title') }}
                </h1>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                <div class="lg:col-span-5">
                    <div class="aspect-[4/5] w-full overflow-hidden bg-surface-alt">
                        <img src="{{ asset('images/brand/artisan-hands.png') }}" alt="{{ __('ui.about.title') }}" class="w-full h-full object-cover">
                    </div>
                </div>
                <div class="lg:col-span-7 flex flex-col gap-5 font-body text-base sm:text-lg text-on-surface/90 leading-relaxed">
                    <p>{{ __('ui.about.p1') }}</p>
                    <p>{{ __('ui.about.p2') }}</p>
                    <p>{{ __('ui.about.p3') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Two Core Values (FR-08) --}}
    <section class="w-full bg-surface pb-10 md:pb-14">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
            <div class="border-t border-b border-accent py-8 md:py-10">
                <h2 class="sr-only">{{ __('ui.about.values_title') }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="md:border-r md:border-accent md:pr-8 flex flex-col gap-3">
                        <h3 class="font-headline text-2xl sm:text-3xl text-on-surface">{{ __('ui.about.value1_title') }}</h3>
                        <p class="font-body text-base text-on-surface/90 leading-relaxed">{{ __('ui.about.value1_body') }}</p>
                    </div>
                    <div class="flex flex-col gap-3">
                        <h3 class="font-headline text-2xl sm:text-3xl text-on-surface">{{ __('ui.about.value2_title') }}</h3>
                        <p class="font-body text-base text-on-surface/90 leading-relaxed">{{ __('ui.about.value2_body') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Kemitraan Reseller (Placeholder untuk Phase 4 Livewire Calculator) --}}
    <section id="kemitraan-reseller" class="w-full bg-surface-alt py-10 md:py-14">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
            @php
                $discountClean = rtrim(rtrim(number_format($resellerDiscount, 2, '.', ''), '0'), '.');
            @endphp
            <div class="max-w-2xl flex flex-col items-start gap-3 mb-8">
                <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium">
                    {{ __('ui.reseller.eyebrow') }}
                </span>
                <h2 class="font-headline text-3xl sm:text-4xl text-on-surface">
                    {{ __('ui.reseller.title') }}
                </h2>
                <p class="font-body text-base text-on-surface/90 leading-relaxed">
                    {{ __('ui.reseller.intro') }}
                </p>
                <p class="font-body text-base font-medium text-on-surface">
                    {{ __('ui.reseller.rule_summary', [
                        'min_qty' => $resellerMinQty,
                        'next_qty' => $resellerMinQty + 1,
                        'discount' => $discountClean,
                    ]) }}
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
                <div class="lg:col-span-6 flex flex-col gap-5">
                    @foreach (__('ui.reseller.steps') as $index => $step)
                        <div class="border-t {{ $loop->last ? 'border-b py-5' : 'pt-5' }} border-accent flex items-baseline gap-5">
                            <span class="font-display text-2xl sm:text-3xl text-primary shrink-0">{{ $step['num'] }}</span>
                            <div class="flex flex-col gap-1">
                                <h3 class="font-headline text-lg sm:text-xl text-on-surface">{{ $step['title'] }}</h3>
                                <p class="font-body text-sm sm:text-base text-on-surface/85 leading-relaxed">
                                    {{ str_replace(':min_qty', (string) $resellerMinQty, $step['desc']) }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="lg:col-span-6">
                    <livewire:reseller-calculator />
                </div>
            </div>
        </div>
    </section>
@endsection
