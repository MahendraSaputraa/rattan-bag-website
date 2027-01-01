@extends('layouts.public')

@section('title', __('ui.testimoni_judul') . ' — ' . __('ui.brand'))

@section('content')
    <section class="w-full bg-surface pt-10 pb-8">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
            <div class="border-b border-accent pb-6">
                <span class="font-label text-xs uppercase tracking-[2px] text-primary font-medium block mb-3">
                    {{ __('ui.testimoni_kecil') }}
                </span>
                <h1 class="font-display text-3xl sm:text-5xl text-on-surface">
                    {{ __('ui.testimoni_judul') }}
                </h1>
            </div>
        </div>
    </section>

    <section class="w-full bg-surface pb-12 md:pb-14">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-12">
            @if ($testimoni->isNotEmpty())
                @include('partials.daftar-testimoni', ['daftar' => $testimoni])

                @if ($testimoni->hasPages())
                    <div class="mt-10">
                        {{ $testimoni->links() }}
                    </div>
                @endif
            @else
                <p class="font-body text-base text-on-surface/75">
                    {{ __('ui.testimoni_kosong') }}
                </p>
            @endif
        </div>
    </section>

    <section id="tulis-testimoni" class="w-full bg-surface-alt py-12 md:py-16 border-t border-accent/40">
        <div class="max-w-3xl mx-auto px-5 sm:px-8 lg:px-12">
            <div class="bg-surface border border-accent/70 p-6 sm:p-8 md:p-10">
                <h2 class="font-headline text-2xl sm:text-3xl text-on-surface mb-6">
                    {{ __('ui.testimoni_tulis') }}
                </h2>

                @if (session('terkirim'))
                    <div role="status" class="border border-primary/40 bg-surface-alt px-5 py-4 font-body text-sm sm:text-base text-on-surface">
                        {{ __('ui.testimoni_terima_kasih') }}
                    </div>
                @else
                    <form
                        method="POST"
                        enctype="multipart/form-data"
                        action="{{ route('testimoni.simpan', ['locale' => app()->getLocale()]) }}"
                        class="grid gap-5"
                    >
                        @csrf
                        <input
                            type="text"
                            name="website"
                            class="hidden"
                            tabindex="-1"
                            autocomplete="off"
                            aria-hidden="true"
                        >

                        @if ($errors->any())
                            <ul role="alert" class="border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700 space-y-1 list-disc list-inside">
                                @foreach ($errors->all() as $e)
                                    <li>{{ $e }}</li>
                                @endforeach
                            </ul>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <label class="block font-label text-sm font-medium text-on-surface">
                                <span>{{ __('ui.testimoni_nama') }} <span class="text-red-600">*</span></span>
                                <input
                                    type="text"
                                    name="name"
                                    value="{{ old('name') }}"
                                    required
                                    maxlength="80"
                                    class="mt-1.5 w-full border border-accent bg-white px-3.5 py-2.5 font-body text-sm text-on-surface focus:border-primary focus:outline-none"
                                >
                            </label>

                            <label class="block font-label text-sm font-medium text-on-surface">
                                <span>{{ __('ui.testimoni_kota') }}</span>
                                <input
                                    type="text"
                                    name="city"
                                    value="{{ old('city') }}"
                                    maxlength="80"
                                    class="mt-1.5 w-full border border-accent bg-white px-3.5 py-2.5 font-body text-sm text-on-surface focus:border-primary focus:outline-none"
                                >
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <label class="block font-label text-sm font-medium text-on-surface">
                                <span>{{ __('ui.testimoni_produk') }}</span>
                                <select
                                    name="product_id"
                                    class="mt-1.5 w-full border border-accent bg-white px-3.5 py-2.5 font-body text-sm text-on-surface focus:border-primary focus:outline-none"
                                >
                                    <option value="">{{ __('ui.testimoni_pilih_produk') }}</option>
                                    @foreach ($produk as $p)
                                        <option value="{{ $p->id }}" @selected((string) old('product_id') === (string) $p->id)>
                                            {{ $p->translated('name') }}
                                        </option>
                                    @endforeach
                                </select>
                            </label>

                            <label class="block font-label text-sm font-medium text-on-surface">
                                <span>{{ __('ui.testimoni_nilai') }} <span class="text-red-600">*</span></span>
                                <select
                                    name="rating"
                                    required
                                    class="mt-1.5 w-full border border-accent bg-white px-3.5 py-2.5 font-body text-sm text-primary focus:border-primary focus:outline-none"
                                >
                                    <option value="" disabled @selected(! old('rating'))>{{ __('ui.testimoni_pilih') }}</option>
                                    @for ($i = 5; $i >= 1; $i--)
                                        <option value="{{ $i }}" @selected((string) old('rating') === (string) $i)>
                                            {{ str_repeat('★', $i) }} ({{ $i }}/5)
                                        </option>
                                    @endfor
                                </select>
                            </label>
                        </div>

                        <label class="block font-label text-sm font-medium text-on-surface">
                            <span>{{ __('ui.testimoni_isi') }} <span class="text-red-600">*</span></span>
                            <textarea
                                name="content"
                                required
                                minlength="10"
                                maxlength="1000"
                                rows="5"
                                class="mt-1.5 w-full border border-accent bg-white px-3.5 py-2.5 font-body text-sm text-on-surface focus:border-primary focus:outline-none"
                            >{{ old('content') }}</textarea>
                        </label>

                        <label class="block font-label text-sm font-medium text-on-surface">
                            <span>{{ __('ui.testimoni_unggah') }}</span>
                            <input
                                type="file"
                                name="photos[]"
                                multiple
                                accept="image/jpeg,image/png,image/webp"
                                class="mt-1.5 block w-full border border-accent bg-white px-3.5 py-2.5 font-body text-sm text-on-surface file:mr-4 file:border-0 file:bg-surface-alt file:px-3 file:py-1.5 file:font-label file:text-xs file:font-medium file:text-on-surface hover:file:bg-accent/40"
                            >
                        </label>

                        <label class="flex items-start gap-3 font-body text-sm text-on-surface/90 cursor-pointer">
                            <input
                                type="checkbox"
                                name="consent"
                                value="1"
                                @checked(old('consent'))
                                required
                                class="mt-0.5 h-4 w-4 border-accent text-primary focus:ring-primary"
                            >
                            <span>{{ __('ui.testimoni_izin') }}</span>
                        </label>

                        <div class="pt-1">
                            <button
                                type="submit"
                                class="inline-flex items-center justify-center bg-primary text-on-primary px-6 py-3 rounded-sm font-label text-sm font-medium transition-opacity hover:opacity-90 cursor-pointer"
                            >
                                {{ __('ui.testimoni_kirim') }}
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </section>
@endsection
