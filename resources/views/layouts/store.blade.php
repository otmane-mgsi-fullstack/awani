@php
    $storeName = $settings->displayName();
    $metaTitle = $settings->meta_title ?: $storeName.' — Ustensiles & Électroménager';
    $metaDescription = $settings->meta_description ?: 'Awani, votre boutique marocaine d’ustensiles de cuisine, vaisselle et électroménager. Commandez facilement, un produit à la fois.';
    $ogImage = $settings->bannerUrl() ?: 'https://placehold.co/1200x630/111111/C9A24B?text='.urlencode($storeName);
@endphp
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111111">

    {{-- SEO --}}
    <title>@yield('title', $metaTitle)</title>
    <meta name="description" content="@yield('meta_description', $metaDescription)">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Open Graph --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $storeName }}">
    <meta property="og:locale" content="fr_MA">
    <meta property="og:title" content="@yield('og_title', $metaTitle)">
    <meta property="og:description" content="@yield('og_description', $metaDescription)">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">

    {{-- Favicon --}}
    <link rel="icon" href="{{ $settings->faviconUrl() ?: asset('favicon.ico') }}">

    {{-- Polices --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    {{-- Bootstrap & icônes --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    {{-- Styles du thème --}}
    <link href="{{ asset('css/store.css') }}?v=1.0" rel="stylesheet">

    @stack('head')
</head>
<body class="@yield('body_class', 'store-body')">

<a class="skip-link" href="#contenu">Aller au contenu</a>

@include('front.partials.announcement')
@include('front.partials.navbar')

<main id="contenu">
    @yield('content')
</main>

@include('front.partials.footer')

@if ($settings->order_form_enabled)
    @include('front.partials.order-modal')
@endif

{{-- Bootstrap JS (modale, collapse) --}}
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

{{-- Scripts du thème --}}
<script src="{{ asset('js/store.js') }}?v=1.0" defer></script>

@stack('scripts')
</body>
</html>
