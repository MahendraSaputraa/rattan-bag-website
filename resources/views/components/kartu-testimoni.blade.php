@props(['item', 'lebar' => false])
@php
    $isi = $item->translated('content');
    $kota = $item->translated('buyer_role');
    $foto = array_values(array_filter(is_array($item->photos) ? $item->photos : []));
    $rating = max(1, min(5, (int) $item->rating));
    $sejajar = $lebar && $foto !== [];
@endphp
<article class="flex h-full flex-col border border-accent/60 bg-white {{ $sejajar ? 'md:grid md:grid-cols-2' : '' }}">
    @if ($foto !== [])
        <div class="grid gap-1 {{ count($foto) > 1 ? 'grid-cols-2' : '' }}">
            @foreach ($foto as $f)
                @php
                    $fotoUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($f);
                @endphp
                <a href="{{ $fotoUrl }}" target="_blank" rel="noopener noreferrer" class="block overflow-hidden bg-surface-alt">
                    <img
                        src="{{ $fotoUrl }}"
                        loading="lazy"
                        alt="{{ __('ui.testimoni_foto') }}"
                        class="aspect-[4/3] w-full object-cover transition-transform duration-300 hover:scale-[1.02]"
                    >
                </a>
            @endforeach
        </div>
    @endif
    <div class="flex flex-1 flex-col p-6 {{ $sejajar ? 'md:justify-center md:p-12' : '' }}">
        <p class="text-primary text-sm tracking-widest" aria-label="{{ $rating }}/5">
            {{ str_repeat('★', $rating) }}{{ str_repeat('☆', 5 - $rating) }}
        </p>
        <p class="mt-3 font-body {{ $sejajar ? 'text-base md:text-xl' : 'flex-1 text-sm sm:text-base' }} text-on-surface/90 leading-relaxed whitespace-pre-line">{{ $isi }}</p>
        <div class="mt-5 pt-3 border-t border-accent/35">
            <p class="font-headline text-base font-semibold text-on-surface">{{ $item->buyer_name }}</p>
            <p class="font-label text-xs text-on-surface/70 mt-0.5">
                @if (filled($kota))
                    {{ $kota }} &middot;
                @endif
                <time datetime="{{ $item->created_at->toDateString() }}">{{ $item->created_at->translatedFormat('j F Y') }}</time>
            </p>
        </div>
    </div>
</article>
