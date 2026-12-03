@php
    $storeName = $settings->displayName();
    $bannerUrl = $settings->bannerUrl();
    $bannerTitle = $settings->banner_title ?: 'L’art de recevoir, à la marocaine';
    $bannerSubtitle = $settings->banner_subtitle ?: 'Ustensiles de cuisine, vaisselle et électroménager sélectionnés avec exigence. Commandez en quelques clics, nous livrons partout au Maroc.';
    $bannerButtonText = $settings->banner_button_text ?: 'Découvrir la collection';

    $bannerLink = $settings->banner_button_link ?: route('products.index');
    if (! \Illuminate\Support\Str::startsWith($bannerLink, ['http://', 'https://', '/', '#'])) {
        $bannerLink = url($bannerLink);
    }
@endphp

<section id="accueil" class="hero {{ $bannerUrl ? 'hero--image' : 'hero--gradient' }}">
    <div class="hero__bg" @if ($bannerUrl) style="background-image: url('{{ $bannerUrl }}');" @endif aria-hidden="true"></div>
    <div class="hero__veil" aria-hidden="true"></div>

    {{-- Cercles décoratifs dorés --}}
    <div class="hero__orb hero__orb--one" aria-hidden="true"></div>
    <div class="hero__orb hero__orb--two" aria-hidden="true"></div>

    <div class="container hero__container">
        <div class="row align-items-center g-5">

            <div class="col-lg-7">
                <p class="hero__eyebrow reveal">
                    <span class="hero__eyebrow-line" aria-hidden="true"></span>
                    {{ $storeName }} · Maison de qualité
                </p>

                <h1 class="hero__title reveal">{{ $bannerTitle }}</h1>

                <p class="hero__subtitle reveal">{{ $bannerSubtitle }}</p>

                <div class="hero__actions reveal">
                    <a href="{{ $bannerLink }}" class="btn btn-or btn-lg">
                        {{ $bannerButtonText }}
                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('home') }}#promotions" class="btn btn-outline-ivory btn-lg">
                        Voir les promotions
                    </a>
                </div>

                <div class="hero__trust reveal">
                    <div class="hero__trust-item">
                        <i class="bi bi-star-fill" aria-hidden="true"></i>
                        <span>4,9/5 · clients satisfaits</span>
                    </div>
                    <div class="hero__trust-item">
                        <i class="bi bi-truck" aria-hidden="true"></i>
                        <span>Livraison au Maroc</span>
                    </div>
                    <div class="hero__trust-item">
                        <i class="bi bi-cash-coin" aria-hidden="true"></i>
                        <span>Paiement à la livraison</span>
                    </div>
                </div>
            </div>

            <div class="col-lg-5 d-none d-lg-block">
                {{-- Cube doré décoratif en rotation 3D (CSS uniquement) --}}
                <div class="hero__decor reveal">
                    <div class="hero-cube" aria-hidden="true">
                        <div class="hero-cube__face hero-cube__face--front"></div>
                        <div class="hero-cube__face hero-cube__face--back"></div>
                        <div class="hero-cube__face hero-cube__face--right"></div>
                        <div class="hero-cube__face hero-cube__face--left"></div>
                        <div class="hero-cube__face hero-cube__face--top"></div>
                        <div class="hero-cube__face hero-cube__face--bottom"></div>
                    </div>
                    <div class="hero__ring" aria-hidden="true"></div>
                    <div class="hero__ring hero__ring--small" aria-hidden="true"></div>
                </div>
            </div>

        </div>
    </div>

    <a href="#avantages" class="hero__scroll" aria-label="Descendre vers la suite">
        <span class="hero__scroll-line" aria-hidden="true"></span>
        <span>Découvrir</span>
    </a>
</section>
