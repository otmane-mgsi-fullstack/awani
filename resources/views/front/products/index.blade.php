@extends('layouts.store')

@section('title', 'Tous les produits — '.$settings->displayName())
@section('meta_description', 'Découvrez tous les ustensiles, la vaisselle et l’électroménager de '.$settings->displayName().'. Commande simple, livraison au Maroc.')

@section('content')
    <section class="page-head">
        <div class="container">
            <nav aria-label="Fil d’Ariane">
                <ol class="breadcrumb page-head__breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Accueil</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Produits</li>
                </ol>
            </nav>
            <h1 class="page-head__title">Toute la collection</h1>
            <p class="page-head__text">Ustensiles, vaisselle et électroménager sélectionnés pour votre maison.</p>
        </div>
    </section>

    <section class="section section--ivory pt-4">
        <div class="container">
            <div class="catalog-toolbar">
                <div class="catalog-chips">
                    <a href="{{ route('products.index') }}"
                       class="product-filter {{ request('category') ? '' : 'is-active' }}">Tout</a>
                    @foreach ($categories as $category)
                        <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                           class="product-filter {{ request('category') === $category->slug ? 'is-active' : '' }}">
                            {{ $category->name }}
                        </a>
                    @endforeach
                </div>

                <form action="{{ route('products.index') }}" method="GET" class="catalog-search" role="search">
                    @if (request('category'))
                        <input type="hidden" name="category" value="{{ request('category') }}">
                    @endif
                    <label for="catalogSearch" class="visually-hidden">Rechercher un produit</label>
                    <input type="search" id="catalogSearch" name="q" value="{{ request('q') }}"
                           class="form-control" placeholder="Rechercher…">
                    <button type="submit" class="btn btn-noir" aria-label="Rechercher">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </button>
                </form>
            </div>

            @if ($products->isEmpty())
                <div class="empty-state">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <p>Aucun produit ne correspond à votre recherche.</p>
                    <a href="{{ route('products.index') }}" class="btn btn-outline-noir">Voir tous les produits</a>
                </div>
            @else
                <div class="row g-3 g-lg-4">
                    @foreach ($products as $product)
                        <div class="col-6 col-lg-3">
                            @include('front.partials.product-card', ['product' => $product])
                        </div>
                    @endforeach
                </div>

                <div class="mt-5 d-flex justify-content-center">
                    {{ $products->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </section>
@endsection
