@php
    $storeName = $settings->displayName();
@endphp

<section id="promotions" class="section section--dark promos">
    <div class="promos__glow" aria-hidden="true"></div>

    <div class="container position-relative">
        <div class="section-head section-head--dark">
            <div>
                <p class="section-eyebrow section-eyebrow--gold reveal">Offres limitées</p>
                <h2 class="section-title section-title--ivory reveal">Les promotions du moment</h2>
            </div>
            <a href="{{ route('products.index') }}" class="section-link section-link--gold reveal">
                Toute la boutique
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        </div>

        @if ($promoProducts->isEmpty())
            <div class="empty-state empty-state--dark reveal">
                <i class="bi bi-tag" aria-hidden="true"></i>
                <p>Aucune promotion en ce moment chez {{ $storeName }}. Toute la collection reste disponible.</p>
                <a href="{{ route('products.index') }}" class="btn btn-outline-ivory">Découvrir les produits</a>
            </div>
        @else
            <div class="row g-3 g-lg-4">
                @foreach ($promoProducts as $product)
                    <div class="col-6 col-lg-3">
                        @include('front.partials.product-card', ['product' => $product, 'dark' => true])
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
