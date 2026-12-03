@php
    /** @var \App\Models\Product $product */
    $dark = $dark ?? false;
    $orderFormEnabled = $settings->order_form_enabled;
    $outOfStock = $product->isOutOfStock();
    $detailUrl = route('products.show', $product);
@endphp

<article class="product-card reveal {{ $dark ? 'product-card--dark' : '' }}"
         data-category="{{ $product->category_id }}">
    <div class="product-card__inner">

        {{-- Visuel --}}
        <div class="product-card__media">
            <a href="{{ $detailUrl }}" class="product-card__image-link" tabindex="-1" aria-hidden="true">
                <img src="{{ $product->imageUrl() }}"
                     alt="{{ $product->name }}"
                     loading="lazy" width="600" height="600">
            </a>

            <div class="product-card__badges">
                @if ($product->discount_percent)
                    <span class="badge-promo">-{{ $product->discount_percent }}%</span>
                @elseif ($product->isNew())
                    <span class="badge-new">Nouveau</span>
                @endif

                @if ($outOfStock)
                    <span class="badge-out">Rupture</span>
                @endif
            </div>
        </div>

        {{-- Contenu --}}
        <div class="product-card__body">
            <p class="product-card__brand">
                {{ $product->brand?->name ?: ($product->category?->name ?: 'Awani') }}
            </p>

            <h3 class="product-card__title">
                <a href="{{ $detailUrl }}">{{ $product->name }}</a>
            </h3>

            <div class="product-card__prices">
                <span class="price-new">{{ $product->priceFormatted() }}</span>
                @if ($product->compare_price && $product->compare_price > $product->price)
                    <span class="price-old">{{ $product->comparePriceFormatted() }}</span>
                @endif
            </div>

            <p class="product-card__stock">
                @if ($outOfStock)
                    <span class="stock-out"><i class="bi bi-x-circle" aria-hidden="true"></i> Indisponible</span>
                @elseif ($product->isLowStock())
                    <span class="stock-low">
                        <i class="bi bi-star-fill" aria-hidden="true"></i>
                        Plus que {{ $product->stock_quantity }} en stock
                    </span>
                @else
                    <span class="stock-ok"><i class="bi bi-check2-circle" aria-hidden="true"></i> En stock</span>
                @endif
            </p>

            <div class="product-card__actions">
                @if ($orderFormEnabled)
                    @if ($outOfStock)
                        <button type="button" class="btn btn-order" disabled>Rupture de stock</button>
                    @else
                        <button type="button"
                                class="btn btn-order"
                                data-bs-toggle="modal"
                                data-bs-target="#orderModal"
                                data-product-id="{{ $product->id }}"
                                data-product-slug="{{ $product->slug }}"
                                data-product-name="{{ $product->name }}"
                                data-product-price="{{ $product->price }}"
                                data-product-stock="{{ $product->stock_quantity }}"
                                data-product-image="{{ $product->imageUrl() }}">
                            Commander
                        </button>
                    @endif
                @else
                    @if ($outOfStock)
                        <button type="button" class="btn btn-order" disabled>Rupture de stock</button>
                    @else
                        <a href="{{ $product->whatsappOrderUrl() }}" target="_blank" rel="noopener"
                           class="btn btn-whatsapp">
                            <i class="bi bi-whatsapp" aria-hidden="true"></i>
                            Commander sur WhatsApp
                        </a>
                    @endif
                @endif

                <a href="{{ $detailUrl }}" class="btn btn-details">
                    Détails
                </a>
            </div>
        </div>

    </div>
</article>
