@extends('layouts.public')

@section('title', __('ui.keranjang') . ' — ' . __('ui.brand'))

@section('content')
    <section class="w-full bg-surface py-10 md:py-14">
        <div
            class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12"
            data-keranjang
            data-url="{{ route('keranjang.data', ['locale' => app()->getLocale()]) }}"
        >
            <div class="border-b border-accent pb-5 mb-6">
                <h1 class="font-display text-3xl sm:text-5xl text-on-surface">
                    {{ __('ui.keranjang') }}
                </h1>
            </div>

            <p data-gagal hidden role="alert" class="border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700 mb-6">
                {{ __('ui.keranjang_gagal') }}
            </p>

            <div data-kosong hidden class="py-10 text-center space-y-4">
                <p class="font-body text-base text-on-surface/80">
                    {{ __('ui.keranjang_kosong') }}
                </p>
                <a
                    href="{{ route('products.index') }}"
                    class="inline-flex items-center justify-center bg-primary text-on-primary px-6 py-3 rounded-sm font-label text-sm font-medium transition-opacity hover:opacity-90"
                >
                    {{ __('ui.home.cta_products') }}
                </a>
            </div>

            <form
                data-berisi
                hidden
                method="POST"
                target="_blank"
                rel="noopener noreferrer"
                action="{{ route('keranjang.pesan', ['locale' => app()->getLocale()]) }}"
            >
                @csrf
                <ul data-daftar class="divide-y divide-accent/60 border-b border-accent/60"></ul>

                <template>
                    <li class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5 py-5">
                        <div class="flex items-center gap-4 flex-1 min-w-0">
                            <img data-foto alt="" class="h-20 w-20 sm:h-24 sm:w-24 shrink-0 object-cover bg-surface-alt">
                            <div class="flex-1 min-w-0">
                                <a data-nama class="font-headline text-base sm:text-lg font-medium text-on-surface hover:text-primary transition-colors block"></a>
                                <p data-harga class="font-title text-sm sm:text-base text-on-surface/85 tabular-nums mt-0.5"></p>
                                <p data-stok hidden class="font-label text-xs sm:text-sm text-amber-700 mt-1">
                                    {{ __('ui.keranjang_stok') }} <span data-sisa class="tabular-nums font-medium"></span>
                                </p>
                                <p data-habis hidden class="font-label text-xs sm:text-sm text-red-700 mt-1">
                                    {{ __('ui.keranjang_habis') }}
                                    <a data-tanya target="_blank" rel="noopener noreferrer" class="underline hover:opacity-80">
                                        {{ __('ui.keranjang_tanya') }}
                                    </a>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-4 sm:gap-5">
                            <div class="flex items-stretch border border-accent bg-white">
                                <button
                                    data-kurang
                                    type="button"
                                    class="w-11 h-11 inline-flex items-center justify-center text-on-surface hover:bg-surface-alt disabled:opacity-40 cursor-pointer"
                                    aria-label="{{ __('ui.keranjang_kurang') }}"
                                >&minus;</button>
                                <input
                                    data-jumlah
                                    type="text"
                                    inputmode="numeric"
                                    maxlength="3"
                                    required
                                    aria-label="{{ __('ui.keranjang_jumlah') }}"
                                    class="h-11 w-14 border-x border-accent text-center font-body text-sm text-on-surface tabular-nums bg-white disabled:bg-surface-alt/60 disabled:text-on-surface/45 focus:outline-none"
                                >
                                <button
                                    data-tambah
                                    type="button"
                                    class="w-11 h-11 inline-flex items-center justify-center text-on-surface hover:bg-surface-alt disabled:opacity-40 cursor-pointer"
                                    aria-label="{{ __('ui.keranjang_tambah_satu') }}"
                                >+</button>
                            </div>

                            <button
                                data-hapus
                                type="button"
                                class="font-label text-sm text-primary underline underline-offset-4 decoration-accent hover:decoration-primary cursor-pointer"
                            >
                                {{ __('ui.keranjang_hapus') }}
                            </button>
                        </div>
                    </li>
                </template>

                <dl class="ml-auto mt-6 grid max-w-sm grid-cols-2 gap-y-2.5 gap-x-4 font-body text-sm sm:text-base text-on-surface">
                    <dt class="text-on-surface/80">{{ __('ui.keranjang_unit') }}</dt>
                    <dd data-unit class="text-right tabular-nums"></dd>
                    <dt class="text-on-surface/80">{{ __('ui.keranjang_subtotal') }}</dt>
                    <dd data-subtotal class="text-right tabular-nums"></dd>
                    <dt class="text-on-surface/80">{{ __('ui.keranjang_diskon') }}</dt>
                    <dd data-potongan class="text-right tabular-nums"></dd>
                    <dt class="font-semibold text-base sm:text-lg pt-1">{{ __('ui.keranjang_total') }}</dt>
                    <dd data-total class="text-right font-semibold text-base sm:text-lg tabular-nums pt-1"></dd>
                </dl>

                <div class="mt-8 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-4">
                    <button
                        data-kosongkan
                        type="button"
                        class="font-label text-sm text-primary underline underline-offset-4 decoration-accent hover:decoration-primary w-fit cursor-pointer"
                    >
                        {{ __('ui.keranjang_kosongkan') }}
                    </button>

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center bg-primary text-on-primary px-7 py-3.5 rounded-sm font-label text-sm font-medium transition-opacity hover:opacity-90 disabled:opacity-45 cursor-pointer"
                    >
                        {{ __('ui.keranjang_kirim') }}
                    </button>
                </div>

                <p class="mt-3 sm:text-right font-label text-xs text-primary leading-relaxed">
                    {{ __('ui.keranjang_catatan') }}
                </p>
            </form>
        </div>
    </section>
@endsection
