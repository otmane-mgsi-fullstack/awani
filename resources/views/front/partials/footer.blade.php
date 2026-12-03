@php
    $storeName = $settings->displayName();
    $waUrl = $settings->whatsappUrl();
    $socials = array_filter([
        'facebook' => $settings->facebook_url,
        'instagram' => $settings->instagram_url,
        'tiktok' => $settings->tiktok_url,
    ]);
@endphp

<footer class="store-footer" id="footer">
    <div class="container">
        <div class="row gy-5">

            {{-- Identité --}}
            <div class="col-lg-4">
                <a class="store-footer__brand" href="{{ route('home') }}">
                    @if ($settings->logoUrl())
                        <img src="{{ $settings->logoUrl() }}" alt="{{ $storeName }}" class="store-footer__logo" width="150" height="44">
                    @else
                        <span class="store-footer__name">{{ $storeName }}</span>
                    @endif
                </a>
                <p class="store-footer__text">
                    {{ $settings->footer_text ?: 'Des ustensiles et de l’électroménager choisis avec soin pour sublimer votre quotidien, à la marocaine.' }}
                </p>

                @if ($socials)
                    <div class="store-footer__socials">
                        @foreach ($socials as $network => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($network) }}">
                                <i class="bi bi-{{ $network }}" aria-hidden="true"></i>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Liens --}}
            <div class="col-6 col-lg-2">
                <h3 class="store-footer__title">Boutique</h3>
                <ul class="store-footer__links">
                    <li><a href="{{ route('home') }}#categories">Catégories</a></li>
                    <li><a href="{{ route('home') }}#top-produits">Sélection</a></li>
                    <li><a href="{{ route('home') }}#promotions">Promotions</a></li>
                    <li><a href="{{ route('products.index') }}">Tous les produits</a></li>
                </ul>
            </div>

            {{-- Aide --}}
            <div class="col-6 col-lg-2">
                <h3 class="store-footer__title">La maison</h3>
                <ul class="store-footer__links">
                    <li><a href="{{ route('home') }}#a-propos">À propos</a></li>
                    <li><a href="{{ route('home') }}#avis">Avis clients</a></li>
                    <li><a href="{{ route('home') }}#contact">Nous trouver</a></li>
                    @if ($waUrl)
                        <li><a href="{{ $waUrl }}" target="_blank" rel="noopener">WhatsApp</a></li>
                    @endif
                </ul>
            </div>

            {{-- Contact --}}
            <div class="col-lg-4">
                <h3 class="store-footer__title">Contact</h3>
                <ul class="store-footer__contact">
                    @if ($settings->store_address || $settings->store_city)
                        <li>
                            <i class="bi bi-geo-alt" aria-hidden="true"></i>
                            <span>{{ trim($settings->store_address.' '.$settings->store_city) }}</span>
                        </li>
                    @endif
                    @if ($settings->store_phone)
                        <li>
                            <i class="bi bi-telephone" aria-hidden="true"></i>
                            <a href="tel:{{ preg_replace('/\s+/', '', $settings->store_phone) }}">{{ $settings->store_phone }}</a>
                        </li>
                    @endif
                    @if ($settings->store_email)
                        <li>
                            <i class="bi bi-envelope" aria-hidden="true"></i>
                            <a href="mailto:{{ $settings->store_email }}">{{ $settings->store_email }}</a>
                        </li>
                    @endif
                    @if ($settings->opening_hours)
                        <li>
                            <i class="bi bi-clock" aria-hidden="true"></i>
                            <span>{{ $settings->opening_hours }}</span>
                        </li>
                    @endif
                </ul>
            </div>

        </div>

        <div class="store-footer__bottom">
            <p>&copy; {{ now()->year }} {{ $storeName }}. Tous droits réservés.</p>
            <p class="store-footer__note">
                <i class="bi bi-shield-check" aria-hidden="true"></i>
                Paiement à la livraison partout au Maroc
            </p>
        </div>
    </div>
</footer>

{{-- Bouton retour en haut --}}
<button type="button" class="back-to-top" id="backToTop" aria-label="Retour en haut">
    <i class="bi bi-arrow-up" aria-hidden="true"></i>
</button>
