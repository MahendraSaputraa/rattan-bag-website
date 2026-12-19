@extends('layouts.public')

@section('title', __('ui.nav.reseller') . ' — ' . __('ui.brand'))

@section('content')
    @php
        $discountClean = rtrim(rtrim(number_format($resellerDiscount, 2, '.', ''), '0'), '.');
        $normalMaxQty = max(1, $resellerMinQty - 1);
    @endphp

    <section class="w-full bg-surface py-10 md:py-14 border-b border-accent/40">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
            <div class="max-w-3xl flex flex-col items-start gap-3 mb-10">
                <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium">
                    {{ __('ui.reseller.eyebrow') }}
                </span>
                <h1 class="font-display text-3xl sm:text-5xl lg:text-6xl text-on-surface leading-tight">
                    {{ __('ui.reseller.title') }}
                </h1>
                <p class="font-body text-base sm:text-lg text-on-surface/90 leading-relaxed">
                    {{ __('ui.reseller.intro') }}
                </p>
                <p class="font-body text-base font-medium text-on-surface">
                    {{ __('ui.reseller.rule_summary', [
                        'normal_max' => $normalMaxQty,
                        'min_qty' => $resellerMinQty,
                        'discount' => $discountClean,
                    ]) }}
                </p>
                @if ($wholesaleAllowMix)
                    <div class="mt-1 inline-flex flex-col gap-1 border-l-2 border-primary pl-3">
                        <span class="font-label text-xs uppercase tracking-[1.5px] text-primary font-semibold">
                            {{ __('ui.reseller.mix_models_badge') }}
                        </span>
                        @if (filled($wholesaleMixNote))
                            <p class="font-body text-sm text-on-surface/85">{{ $wholesaleMixNote }}</p>
                        @endif
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-6 border-t border-accent pt-8">
                @foreach (__('ui.reseller.steps') as $step)
                    @php
                        $stepDesc = str_replace([':min_qty', ':lead_time'], [(string) $resellerMinQty, $wholesaleLeadTime], $step['desc']);
                    @endphp
                    <div class="border-b border-accent/60 pb-6 flex items-baseline gap-5">
                        <span class="font-display text-2xl sm:text-3xl text-primary shrink-0">{{ $step['num'] }}</span>
                        <div class="flex flex-col gap-1">
                            <h2 class="font-headline text-lg sm:text-xl text-on-surface">{{ $step['title'] }}</h2>
                            <p class="font-body text-sm sm:text-base text-on-surface/85 leading-relaxed">
                                {{ $stepDesc }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="w-full bg-surface-alt py-10 md:py-14">
        <div class="max-w-5xl mx-auto px-5 sm:px-8 lg:px-12">
            <livewire:reseller-calculator />
        </div>
    </section>
@endsection
