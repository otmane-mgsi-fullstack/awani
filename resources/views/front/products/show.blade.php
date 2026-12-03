@extends('layouts.store')

@section('title', $product->meta_title ?: ($product->name.' — '.$settings->displayName()))
@section('meta_description', $product->meta_description ?: ($product->short_description ?: 'Découvrez '.$product->name.' sur '.$settings->displayName().'.'))

@section('content')
    @php
        $orderFormEnabled = $settings->order_form_enabled;
        $outOfStock = $product->isOutOfStock();
        $detailImages = $product->images;
        $mainImage = $product->imageUrl();
    @endphp

    <section class="product-detail">
        <div class="container">
            <nav aria-label="Fil d’Ariane">
                <ol class="breadcrumb page-head__breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Accueil</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Produits</a></li>
                    @if ($product->category)
                        <li class="breadcrumb-item">
                            <a href="{{ route('products.index', ['category' => $product->category->slug]) }}">
                                {{ $product->category->name }}
                            </a>
                        </li>
                    @endif
                    <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
                </ol>
            </nav>

            <div class="row g-4 g-lg-5">
                {{-- Galerie --}}
                <div class="col-lg-6">
                    <div class="product-gallery">
                        <div class="product-gallery__main">
                            <img id="productMainImage" src="{{ $mainImage }}"
                                 alt="{{ $product->name }}" width="800" height="800">
                            @if ($product->discount_percent)
                                <span class="badge-promo">-{{ $product->discount_percent }}%</span>
                            @endif
                            @if ($outOfStock)
                                <span class="badge-out">Rupture</span>
                            @endif
                        </div>

                        @if ($detailImages->count() > 1)
                            <div class="product-gallery__thumbs">
                                @foreach ($detailImages as $image)
                                    <button type="button" class="product-gallery__thumb"
                                            data-gallery-src="{{ $image->url() }}"
                                            aria-label="Voir l’image {{ $loop->iteration }}">
                                        <img src="{{ $image->url() }}" alt="" loading="lazy" width="120" height="120">
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Informations --}}
                <div class="col-lg-6">
                    <div class="product-info">
                        <p class="product-info__brand">
                            {{ $product->brand?->name ?: 'Awani' }}
                            @if ($product->category)
                                <span>· {{ $product->category->name }}</span>
                            @endif
                        </p>

                        <h1 class="product-info__title">{{ $product->name }}</h1>

                        <div class="product-info__prices">
                            <span class="price-new price-new--lg">{{ $product->priceFormatted() }}</span>
                            @if ($product->compare_price && $product->compare_price > $product->price)
                                <span class="price-old">{{ $product->comparePriceFormatted() }}</span>
                                <span class="badge-promo">Économisez {{ $product->discount_percent }}%</span>
                            @endif
                        </div>

                        <p class="product-info__stock">
                            @if ($outOfStock)
                                <span class="stock-out"><i class="bi bi-x-circle" aria-hidden="true"></i> Rupture de stock</span>
                            @elseif ($product->isLowStock())
                                <span class="stock-low">
                                    <i class="bi bi-star-fill" aria-hidden="true"></i>
                                    Plus que {{ $product->stock_quantity }} en stock
                                </span>
                            @else
                                <span class="stock-ok"><i class="bi bi-check2-circle" aria-hidden="true"></i> En stock</span>
                            @endif
                        </p>

                        @if ($product->short_description)
                            <p class="product-info__excerpt">{{ $product->short_description }}</p>
                        @endif

                        <div class="product-info__actions">
                            @if ($orderFormEnabled)
                                @if ($outOfStock)
                                    <button type="button" class="btn btn-order btn-lg" disabled>Rupture de stock</button>
                                @else
                                    <button type="button" class="btn btn-order btn-lg"
                                            data-bs-toggle="modal" data-bs-target="#orderModal"
                                            data-product-id="{{ $product->id }}"
                                            data-product-slug="{{ $product->slug }}"
                                            data-product-name="{{ $product->name }}"
                                            data-product-price="{{ $product->price }}"
                                            data-product-stock="{{ $product->stock_quantity }}"
                                            data-product-image="{{ $mainImage }}">
                                        Commander
                                    </button>
                                @endif
                            @else
                                @if ($outOfStock)
                                    <button type="button" class="btn btn-order btn-lg" disabled>Rupture de stock</button>
                                @else
                                    <a href="{{ $product->whatsappOrderUrl() }}" target="_blank" rel="noopener"
                                       class="btn btn-whatsapp btn-lg">
                                        <i class="bi bi-whatsapp" aria-hidden="true"></i>
                                        Commander sur WhatsApp
                                    </a>
                                @endif
                            @endif

                            <a href="{{ route('home') }}#nouveautes" class="btn btn-details btn-lg">Continuer mes achats</a>
                        </div>

                        <dl class="product-info__meta">
                            @if ($product->sku)
                                <div><dt>Référence</dt><dd>{{ $product->sku }}</dd></div>
                            @endif
                            <div><dt>Livraison</dt><dd>Partout au Maroc</dd></div>
                            <div><dt>Paiement</dt><dd>À la livraison</dd></div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Description --}}
    @if ($product->description)
        <section class="section section--cream">
            <div class="container">
                <div class="row">
                    <div class="col-lg-8">
                        <h2 class="section-title">Description</h2>
                        <div class="product-description">{!! nl2br(e($product->description)) !!}</div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Avis approuvés --}}
    @if ($product->approvedReviews->isNotEmpty())
        <section class="section section--ivory">
            <div class="container">
                <h2 class="section-title mb-4">Avis clients</h2>
                <div class="row g-3 g-lg-4">
                    @foreach ($product->approvedReviews as $review)
                        <div class="col-md-6 col-lg-4">
                            <article class="review-card">
                                <div class="review-card__stars" role="img" aria-label="Note : {{ $review->rating }} sur 5">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <i class="bi {{ $i <= $review->rating ? 'bi-star-fill' : 'bi-star' }}" aria-hidden="true"></i>
                                    @endfor
                                </div>
                                <p class="review-card__comment">« {{ $review->comment }} »</p>
                                <footer class="review-card__footer">
                                    <span class="review-card__avatar">{{ $review->initial() }}</span>
                                    <span class="review-card__author">{{ $review->author_name }}</span>
                                </footer>
                            </article>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Produits associés --}}
    @if ($related->isNotEmpty())
        <section class="section section--cream">
            <div class="container">
                <div class="section-head">
                    <div>
                        <p class="section-eyebrow">À découvrir aussi</p>
                        <h2 class="section-title">Dans la même catégorie</h2>
                    </div>
                </div>
                <div class="row g-3 g-lg-4">
                    @foreach ($related as $relatedProduct)
                        <div class="col-6 col-lg-3">
                            @include('front.partials.product-card', ['product' => $relatedProduct])
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
