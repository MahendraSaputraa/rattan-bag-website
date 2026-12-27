@extends('layouts.public')

@section('title', __('ui.privacy.title') . ' — ' . __('ui.brand'))

@section('content')
    <section class="w-full bg-surface pt-10 pb-8">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12 border-b border-accent pb-8">
            <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium block mb-3">
                {{ __('ui.privacy.eyebrow') }}
            </span>
            <h1 class="font-display text-3xl sm:text-5xl text-on-surface mb-3">
                {{ __('ui.privacy.title') }}
            </h1>
            <p class="font-label text-xs sm:text-sm text-primary">
                {{ __('ui.privacy.updated') }}
            </p>
        </div>
    </section>

    <section class="w-full bg-surface pb-12 md:pb-16">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                <aside class="lg:col-span-4 lg:sticky lg:top-24">
                    <nav aria-label="{{ __('ui.privacy.title') }}" class="flex flex-col items-start gap-2.5">
                        @foreach (__('ui.privacy.sections') as $section)
                            <a href="#{{ $section['id'] }}" class="font-label text-sm text-primary hover:text-on-surface border-b border-transparent hover:border-primary pb-0.5 transition-colors">
                                {{ $section['title'] }}
                            </a>
                        @endforeach
                    </nav>
                </aside>

                <div class="lg:col-span-8 max-w-2xl flex flex-col">
                    @php
                        $formattedOrderDays = app()->getLocale() === 'en'
                            ? number_format($orderRetentionDays, 0, '.', ',')
                            : number_format($orderRetentionDays, 0, ',', '.');
                    @endphp
                    @foreach (__('ui.privacy.sections') as $index => $section)
                        <article id="{{ $section['id'] }}" class="{{ $index > 0 ? 'border-t border-accent pt-7' : '' }} pb-7">
                            <h2 class="font-headline text-2xl text-on-surface mb-3">{{ $section['title'] }}</h2>
                            <p class="font-body text-base text-on-surface/90 leading-relaxed">
                                {{ str_replace([':days', ':order_days'], [(string) $retentionDays, $formattedOrderDays], $section['body']) }}
                            </p>
                            @if ($section['id'] === 'bagian-kontak')
                                <a href="{{ \App\Support\PublicHelper::whatsappUrl(__('ui.catalog.wa_general_message')) }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-block font-label text-sm font-medium text-primary border-b border-accent pb-0.5 hover:border-primary">
                                    {{ __('ui.contact.cta') }}
                                </a>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endsection
