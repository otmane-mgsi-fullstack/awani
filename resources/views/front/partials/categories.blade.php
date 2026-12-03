@php
    $placeholder = 'https://placehold.co/600x600/F3EEE5/C9A24B?text=Awani';
@endphp

<section id="categories" class="section section--ivory">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="section-eyebrow reveal">Nos univers</p>
                <h2 class="section-title reveal">Trouvez la pièce qui vous ressemble</h2>
            </div>
            <a href="{{ route('products.index') }}" class="section-link reveal">
                Tous les produits
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        </div>

        @if ($categories->isEmpty())
            <div class="empty-state reveal">
                <i class="bi bi-grid" aria-hidden="true"></i>
                <p>Les catégories arrivent très bientôt.</p>
            </div>
        @else
            <div class="row g-3 g-lg-4">
                @foreach ($categories as $category)
                    <div class="col-6 col-md-4 col-lg-3">
                        <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                           class="category-card reveal">
                            <span class="category-card__media">
                                <img src="{{ $category->imageUrl() ?: $placeholder }}"
                                     alt="{{ $category->name }}"
                                     loading="lazy" width="600" height="600">
                            </span>
                            <span class="category-card__overlay"></span>
                            <span class="category-card__body">
                                <span class="category-card__name">{{ $category->name }}</span>
                                <span class="category-card__count">
                                    {{ $category->products_count }}
                                    {{ $category->products_count > 1 ? 'produits' : 'produit' }}
                                </span>
                            </span>
                            <span class="category-card__arrow" aria-hidden="true">
                                <i class="bi bi-arrow-up-right"></i>
                            </span>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
