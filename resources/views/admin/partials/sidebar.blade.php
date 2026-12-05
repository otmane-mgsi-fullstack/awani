@php
    $pendingOrdersCount = $pendingOrdersCount ?? 0;
    $pendingReviewsCount = $pendingReviewsCount ?? 0;
@endphp

<aside class="sidebar" id="sidebar">
    <div class="sb-top">
        <a class="brand-link" href="{{ route('admin.dashboard') }}">
            <span class="logo"><i data-lucide="shopping-bag"></i></span>
            <span class="brand">{{ $settings->displayName() }}</span>
        </a>
        <button class="sb-toggle d-none d-lg-grid" id="sbToggle" title="Réduire la barre latérale">
            <i data-lucide="panel-left-close"></i>
        </button>
    </div>

    <nav class="sb-scroll">
        <div class="sb-group">Principal</div>
        <a class="sb-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
           href="{{ route('admin.dashboard') }}" title="Tableau de bord">
            <i data-lucide="layout-dashboard"></i><span>Tableau de bord</span>
        </a>

        <div class="sb-group">Catalogue</div>
        <a class="sb-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}"
           href="{{ route('admin.products.index') }}" title="Produits">
            <i data-lucide="package"></i><span>Produits</span>
        </a>
        <a class="sb-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}"
           href="{{ route('admin.categories.index') }}" title="Catégories">
            <i data-lucide="layers"></i><span>Catégories</span>
        </a>
        <a class="sb-link {{ request()->routeIs('admin.brands.*') ? 'active' : '' }}"
           href="{{ route('admin.brands.index') }}" title="Marques">
            <i data-lucide="shield-check"></i><span>Marques</span>
        </a>

        <div class="sb-group">Stock</div>
        <a class="sb-link {{ request()->routeIs('admin.stock.*') ? 'active' : '' }}"
           href="{{ route('admin.stock.index') }}" title="Mouvements de stock">
            <i data-lucide="history"></i><span>Mouvements de stock</span>
        </a>
        <a class="sb-link {{ request()->routeIs('admin.purchases.*') ? 'active' : '' }}"
           href="{{ route('admin.purchases.index') }}" title="Achats fournisseurs">
            <i data-lucide="truck"></i><span>Achats</span>
        </a>

        <div class="sb-group">Ventes</div>
        <a class="sb-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}"
           href="{{ route('admin.orders.index') }}" title="Commandes">
            <i data-lucide="shopping-bag"></i><span>Commandes</span>
            @if ($pendingOrdersCount > 0)
                <em class="sb-badge">{{ $pendingOrdersCount }}</em>
            @endif
        </a>
        <a class="sb-link {{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}"
           href="{{ route('admin.reviews.index') }}" title="Avis clients">
            <i data-lucide="star"></i><span>Avis clients</span>
            @if ($pendingReviewsCount > 0)
                <em class="sb-badge">{{ $pendingReviewsCount }}</em>
            @endif
        </a>
        <a class="sb-link {{ request()->routeIs('admin.accounting.*') ? 'active' : '' }}"
           href="{{ route('admin.accounting.index') }}" title="Comptabilité">
            <i data-lucide="calculator"></i><span>Comptabilité</span>
        </a>

        <div class="sb-group">Configuration</div>
        <a class="sb-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}"
           href="{{ route('admin.settings.index') }}" title="Réglages">
            <i data-lucide="settings"></i><span>Réglages</span>
        </a>
        <a class="sb-link" href="{{ route('home') }}" target="_blank" rel="noopener" title="Voir la boutique">
            <i data-lucide="globe"></i><span>Voir la boutique</span>
        </a>
    </nav>

    <div class="sb-bottom">
        <div class="store-card">
            <span class="logo"><i data-lucide="store"></i></span>
            <div>
                <b>{{ $settings->displayName() }}</b>
                <small>{{ $settings->store_city ?: 'Boutique en ligne' }}</small>
            </div>
        </div>
        <a class="sb-link" href="#" title="Déconnexion">
            <i data-lucide="log-out"></i><span>Déconnexion</span>
        </a>
    </div>
</aside>
