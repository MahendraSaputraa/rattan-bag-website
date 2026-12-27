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

            <div class="grid gap-8 md:grid-cols-[340px_1fr] md:gap-12">
                <div class="relative h-80 md:h-auto overflow-hidden bg-surface-alt">
                    <img
                        src="{{ asset('images/brand/artisan-hands.webp') }}"
                        alt="{{ __('ui.about.title') }}"
                        class="absolute inset-0 h-full w-full object-cover object-[50%_15%]"
                    >
                </div>
                <div class="space-y-5 font-body text-base sm:text-lg text-on-surface/90 leading-relaxed">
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

    @if ($testimonials->isNotEmpty())
        <section class="w-full bg-surface py-10 md:py-14">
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
                        <article class="bg-surface-alt border border-accent/70 rounded-sm p-6 flex flex-col justify-between gap-4">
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
