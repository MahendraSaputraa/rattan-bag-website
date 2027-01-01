@php
    $judul = html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES) ?: __('ui.brand');
    $ringkas = html_entity_decode(trim($__env->yieldContent('deskripsi')), ENT_QUOTES) ?: __('ui.meta_deskripsi');
    $gambar = trim($__env->yieldContent('gambar')) ?: asset('images/brand/bagikan.jpg');
@endphp
<meta name="description" content="{{ $ringkas }}">
<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ __('ui.brand') }}">
<meta property="og:title" content="{{ $judul }}">
<meta property="og:description" content="{{ $ringkas }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ $gambar }}">
