@php
    $latestCategoryIds = $latestProducts->pluck('category_id')->unique();
    $activeCategories = $categories->filter(
        fn ($category) => $latestCategoryIds->contains($category->id)
    );
@endphp

<section id="nouveautes" class="section section--ivory">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="section-eyebrow reveal">Nouveautés</p>
                <h2 class="section-title reveal">Tout juste arrivé à la maison</h2>
            </div>
            <a href="{{ route('products.index') }}" class="section-link reveal">
                Voir tout
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        </div>

        @if ($latestProducts->isEmpty())
            <div class="empty-state reveal">
                <i class="bi bi-box-seam" aria-hidden="true"></i>
                <p>Aucun produit pour le moment. La boutique ouvre bientôt.</p>
            </div>
        @else
            {{-- Filtre par catégorie, sans rechargement de page --}}
            <div class="product-filters reveal" role="group" aria-label="Filtrer les produits par catégorie">
                <button type="button" class="product-filter is-active" data-product-filter="all">
                    Tout
                </button>
                @foreach ($activeCategories as $category)
                    <button type="button" class="product-filter" data-product-filter="{{ $category->id }}">
                        {{ $category->name }}
                    </button>
                @endforeach
            </div>

            <div class="row g-3 g-lg-4" id="latestGrid">
                @foreach ($latestProducts as $product)
                    <div class="col-6 col-lg-3" data-product-item data-category="{{ $product->category_id }}">
                        @include('front.partials.product-card', ['product' => $product])
                    </div>
                @endforeach
            </div>

            <p class="filter-empty" id="filterEmpty" hidden>
                Aucun produit dans cette catégorie pour le moment.
            </p>

            <div class="text-center mt-5 reveal">
                <a href="{{ route('products.index') }}" class="btn btn-noir btn-lg">
                    Voir tous les produits
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        @endif
    </div>
</section>
