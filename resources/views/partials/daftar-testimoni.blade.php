@php
    $jumlah = $daftar->count();
    $kolom = match (true) {
        $jumlah === 1 => '',
        $jumlah === 2 => 'md:grid-cols-2',
        default => 'md:grid-cols-2 lg:grid-cols-3',
    };
@endphp
<div class="grid items-stretch gap-6 md:gap-8 {{ $kolom }}">
    @foreach ($daftar as $item)
        <x-kartu-testimoni :item="$item" :lebar="$jumlah === 1" />
    @endforeach
</div>
