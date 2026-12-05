@extends('admin.layout.app')

@section('title', 'Produits — '.$settings->displayName())

@section('content')
    <div class="page-head">
        <div>
            <h1>Produits</h1>
            <p>Catalogue, prix et niveaux de stock.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <button class="btn-soft" id="exportBtn" type="button">
                <i data-lucide="download"></i>Exporter CSV
            </button>
            <a class="btn-soft" href="{{ route('admin.stock.index') }}">
                <i data-lucide="history"></i>Mouvements de stock
            </a>
            <a class="btn-dark-x" href="{{ route('admin.products.create') }}">
                <i data-lucide="plus"></i>Nouveau produit
            </a>
            <a class="btn-soft" href="{{ route('products.index') }}" target="_blank" rel="noopener">
                <i data-lucide="globe"></i>Voir la boutique
            </a>
        </div>
    </div>

    <section class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#eef2fd"><i data-lucide="package"></i></span>
                <div><small>Total produits</small><b>{{ number_format($stats['total'], 0, ',', ' ') }}</b><span class="ms-note">Dans le catalogue</span></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#ecf6ef"><i data-lucide="badge-check"></i></span>
                <div><small>Produits actifs</small><b>{{ number_format($stats['active'], 0, ',', ' ') }}</b><span class="ms-note up">{{ $stats['total'] > 0 ? round(($stats['active'] / $stats['total']) * 100) : 0 }} % du catalogue</span></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#fdf3ea"><i data-lucide="triangle-alert"></i></span>
                <div><small>Stock faible</small><b>{{ number_format($stats['low'], 0, ',', ' ') }}</b><span class="ms-note down">À réapprovisionner</span></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#fee2e2"><i data-lucide="circle-x"></i></span>
                <div><small>Rupture de stock</small><b>{{ number_format($stats['out'], 0, ',', ' ') }}</b><span class="ms-note down">Stock épuisé</span></div>
            </div>
        </div>
    </section>

    <div class="card-x">
        <div class="tabs">
            <a class="{{ $status === '' ? 'on' : '' }}"
               href="{{ route('admin.products.index', array_merge(request()->except(['page', 'statut']), ['statut' => ''])) }}">
                Tous<em>{{ $stats['total'] }}</em>
            </a>
            <a class="{{ $status === 'actifs' ? 'on' : '' }}"
               href="{{ route('admin.products.index', array_merge(request()->except(['page', 'statut']), ['statut' => 'actifs'])) }}">
                Actifs<em>{{ $stats['active'] }}</em>
            </a>
            <a class="{{ $status === 'faible' ? 'on' : '' }}"
               href="{{ route('admin.products.index', array_merge(request()->except(['page', 'statut']), ['statut' => 'faible'])) }}">
                Stock faible<em>{{ $stats['low'] }}</em>
            </a>
            <a class="{{ $status === 'rupture' ? 'on' : '' }}"
               href="{{ route('admin.products.index', array_merge(request()->except(['page', 'statut']), ['statut' => 'rupture'])) }}">
                Rupture<em>{{ $stats['out'] }}</em>
            </a>
        </div>

        <form method="GET" action="{{ route('admin.products.index') }}">
            <input type="hidden" name="statut" value="{{ $status }}">

            <div class="ord-filters">
                <div class="search flex-grow-1">
                    <i data-lucide="search"></i>
                    <input type="search" name="q" value="{{ $q }}" placeholder="Rechercher par nom ou SKU…" aria-label="Rechercher un produit">
                </div>
                <select class="sel-x" name="categorie" aria-label="Filtrer par catégorie" onchange="this.form.submit()">
                    <option value="">Toutes les catégories</option>
                    @foreach ($categories as $categoryOption)
                        <option value="{{ $categoryOption->slug }}" @selected($category === $categoryOption->slug)>
                            {{ $categoryOption->name }}
                        </option>
                    @endforeach
                </select>
                <select class="sel-x" name="marque" aria-label="Filtrer par marque" onchange="this.form.submit()">
                    <option value="">Toutes les marques</option>
                    @foreach ($brands as $brandOption)
                        <option value="{{ $brandOption->slug }}" @selected($brand === $brandOption->slug)>
                            {{ $brandOption->name }}
                        </option>
                    @endforeach
                </select>
                <select class="sel-x" name="tri" aria-label="Trier les produits" onchange="this.form.submit()">
                    <option value="recent" @selected($sort === 'recent')>Plus récents</option>
                    <option value="prix_asc" @selected($sort === 'prix_asc')>Prix croissant</option>
                    <option value="prix_desc" @selected($sort === 'prix_desc')>Prix décroissant</option>
                    <option value="stock_asc" @selected($sort === 'stock_asc')>Stock croissant</option>
                    <option value="nom" @selected($sort === 'nom')>Nom (A → Z)</option>
                </select>
                <button class="btn-soft" type="submit"><i data-lucide="search"></i>Filtrer</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table-x" id="productsTable">
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Catégorie</th>
                        <th>Prix</th>
                        <th>Stock</th>
                        <th>Statut</th>
                        <th>Ventes</th>
                        <th><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php
                            $productStatus = $product->stock_quantity <= 0
                                ? 'Rupture'
                                : ($product->isLowStock() ? 'Stock faible' : ($product->is_active ? 'Actif' : 'Inactif'));
                            $badgeClass = match ($productStatus) {
                                'Actif' => 's-Delivered',
                                'Stock faible' => 's-Low',
                                'Rupture' => 's-Critical',
                                default => 's-Refunded',
                            };
                            $stockPercent = min(100, (int) round(($product->stock_quantity / max(1, $product->low_stock_threshold * 4)) * 100));
                            $stockColor = $product->stock_quantity <= 0 ? '#ef4444' : ($product->isLowStock() ? '#f59e0b' : '#10b981');
                            $mainImage = $product->mainImage();
                        @endphp
                        <tr data-cat="{{ $product->category?->name ?? '—' }}"
                            data-status="{{ $productStatus }}"
                            data-price="{{ $product->price }}"
                            data-stock="{{ $product->stock_quantity }}">
                            <td>
                                <div class="cust">
                                    <span class="thumb" style="background:#eef2fd;color:#374151;overflow:hidden">
                                        @if ($mainImage)
                                            <img src="{{ $mainImage->url() }}" alt="{{ $product->name }}"
                                                 style="width:100%;height:100%;object-fit:cover">
                                        @else
                                            <i data-lucide="package"></i>
                                        @endif
                                    </span>
                                    <div>
                                        <a href="{{ route('products.show', $product) }}" target="_blank" rel="noopener" class="oid">
                                            <b>{{ $product->name }}</b>
                                        </a>
                                        <small class="d-block text-secondary">SKU {{ $product->sku }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $product->category?->name ?? '—' }}</td>
                            <td><b>{{ number_format($product->price, 2, ',', ' ') }} {{ $settings->currencySymbol() }}</b></td>
                            <td>
                                <div class="bar" style="width:80px"><i style="width:{{ $stockPercent }}%;background:{{ $stockColor }}"></i></div>
                                <small class="d-block text-secondary">{{ $product->stock_quantity }} en stock</small>
                            </td>
                            <td><span class="badge-x {{ $badgeClass }}">{{ $productStatus }}</span></td>
                            <td>{{ number_format((int) ($product->sales_count ?? 0), 0, ',', ' ') }}</td>
                            <td class="text-end">
                                <a class="icon-btn sm" href="{{ route('admin.stock.product', $product) }}" title="Historique du stock">
                                    <i data-lucide="history"></i>
                                </a>
                                <a class="icon-btn sm" href="{{ route('admin.stock.create', ['produit' => $product->id]) }}" title="Ajuster le stock">
                                    <i data-lucide="plus-minus"></i>
                                </a>
                                <a class="icon-btn sm" href="{{ route('admin.products.edit', $product) }}" title="Modifier le produit">
                                    <i data-lucide="pencil"></i>
                                </a>
                                <a class="icon-btn sm" href="{{ route('products.show', $product) }}" target="_blank" rel="noopener" title="Voir la fiche">
                                    <i data-lucide="eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-4">
                                Aucun produit ne correspond à ces filtres.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('admin.partials.pagination', ['paginator' => $products])
    </div>
@endsection
