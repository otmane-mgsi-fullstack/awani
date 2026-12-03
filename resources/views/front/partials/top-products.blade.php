@php
    $placeholder = 'https://placehold.co/600x600/F3EEE5/C9A24B?text=Awani';
@endphp

<section id="top-produits" class="section section--cream">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="section-eyebrow reveal">La sélection Awani</p>
                <h2 class="section-title reveal">Nos pièces les plus désirées</h2>
            </div>
            <a href="{{ route('products.index') }}" class="section-link reveal">
                Voir la boutique
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        </div>

        @if ($topProducts->isEmpty())
            <div class="empty-state reveal">
                <i class="bi bi-bag" aria-hidden="true"></i>
                <p>Notre sélection est en préparation. Revenez très vite.</p>
                <a href="{{ route('products.index') }}" class="btn btn-outline-noir">Parcourir les produits</a>
            </div>
        @else
            <div class="row g-3 g-lg-4">
                @foreach ($topProducts as $product)
                    <div class="col-6 col-lg-3">
                        @include('front.partials.product-card', ['product' => $product])
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
