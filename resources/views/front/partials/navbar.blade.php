@php
    $storeName = $settings->displayName();
    $waUrl = $settings->whatsappUrl();
    $links = [
        ['label' => 'Accueil', 'href' => route('home').'#accueil'],
        ['label' => 'Catégories', 'href' => route('home').'#categories'],
        ['label' => 'Promotions', 'href' => route('home').'#promotions'],
        ['label' => 'À propos', 'href' => route('home').'#a-propos'],
        ['label' => 'Contact', 'href' => route('home').'#contact'],
    ];
@endphp

<header class="store-header">
    <nav class="navbar navbar-expand-lg store-navbar" id="storeNavbar" aria-label="Navigation principale">
        <div class="container">

            {{-- Logo / nom de la boutique --}}
            <a class="navbar-brand store-brand" href="{{ route('home') }}">
                @if ($settings->logoUrl())
                    <img src="{{ $settings->logoUrl() }}" alt="{{ $storeName }}" class="store-brand__logo" width="150" height="44">
                @else
                    <span class="store-brand__text">{{ $storeName }}</span>
                    <span class="store-brand__dot" aria-hidden="true"></span>
                @endif
            </a>

            <div class="d-flex align-items-center gap-2 order-lg-3">
                @if ($waUrl)
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                       class="btn btn-whatsapp btn-sm d-none d-lg-inline-flex">
                        <i class="bi bi-whatsapp" aria-hidden="true"></i>
                        <span>WhatsApp</span>
                    </a>
                @endif

                <button class="navbar-toggler store-navbar__toggler" type="button"
                        data-bs-toggle="collapse" data-bs-target="#storeNav"
                        aria-controls="storeNav" aria-expanded="false" aria-label="Ouvrir le menu">
                    <span class="store-navbar__burger" aria-hidden="true"></span>
                </button>
            </div>

            <div class="collapse navbar-collapse order-lg-2" id="storeNav">
                <ul class="navbar-nav mx-lg-auto mb-2 mb-lg-0">
                    @foreach ($links as $link)
                        <li class="nav-item">
                            <a class="nav-link" href="{{ $link['href'] }}">{{ $link['label'] }}</a>
                        </li>
                    @endforeach
                    <li class="nav-item d-lg-none">
                        <a class="nav-link" href="{{ route('products.index') }}">Tous les produits</a>
                    </li>
                </ul>

                @if ($waUrl)
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                       class="btn btn-whatsapp d-lg-none mt-2">
                        <i class="bi bi-whatsapp" aria-hidden="true"></i>
                        <span>Commander sur WhatsApp</span>
                    </a>
                @endif
            </div>

        </div>
    </nav>
</header>
