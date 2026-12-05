<header class="topbar">
    <button class="icon-btn d-lg-none" id="mobileToggle" aria-label="Ouvrir le menu">
        <i data-lucide="menu"></i>
    </button>

    <form class="search" action="{{ route('admin.products.index') }}" method="GET">
        <i data-lucide="search"></i>
        <input type="search" id="search" name="q" value="{{ request()->routeIs('admin.products.*') ? request('q') : '' }}"
               placeholder="Rechercher un produit…" autocomplete="off" aria-label="Rechercher un produit">
        <kbd>/</kbd>
        <div class="search-panel" id="searchPanel">
            <div class="sp-label">Rechercher dans</div>
            <a href="{{ route('admin.products.index') }}"><i data-lucide="package"></i>Produits</a>
            <a href="{{ route('admin.orders.index') }}"><i data-lucide="shopping-bag"></i>Commandes</a>
            <a href="{{ route('admin.reviews.index') }}"><i data-lucide="star"></i>Avis clients</a>
            <a href="{{ route('admin.accounting.index') }}"><i data-lucide="calculator"></i>Comptabilité</a>
        </div>
    </form>

    <div class="top-actions">
        <div class="dropdown d-none d-md-block">
            <button class="pill-btn" data-bs-toggle="dropdown">
                <i data-lucide="store"></i>{{ $settings->displayName() }}<i data-lucide="chevron-down"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('home') }}" target="_blank" rel="noopener">Voir la boutique</a></li>
                <li><a class="dropdown-item" href="{{ route('admin.settings.index') }}">Réglages</a></li>
            </ul>
        </div>

        <div class="dropdown d-none d-sm-block">
            <button class="icon-btn" data-bs-toggle="dropdown" title="Langue"><i data-lucide="globe"></i></button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="#">Français</a></li>
                <li><a class="dropdown-item" href="#">English</a></li>
                <li><a class="dropdown-item" href="#">Español</a></li>
            </ul>
        </div>

        <button class="icon-btn" id="themeToggle" title="Changer le thème"><i data-lucide="moon"></i></button>

        <div class="dropdown">
            <button class="icon-btn" data-bs-toggle="dropdown" title="Notifications">
                <i data-lucide="bell"></i>
                @if (($pendingOrdersCount ?? 0) + ($pendingReviewsCount ?? 0) > 0)
                    <span class="dot"></span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end notif">
                <div class="notif-head">Notifications <a href="{{ route('admin.orders.index') }}">Tout voir</a></div>
                <a class="notif-item {{ ($pendingOrdersCount ?? 0) > 0 ? 'unread' : '' }}" href="{{ route('admin.orders.index') }}">
                    <i data-lucide="shopping-bag"></i>
                    <div><b>{{ $pendingOrdersCount ?? 0 }} commande(s) en attente</b><small>À traiter</small></div>
                </a>
                <a class="notif-item {{ ($pendingReviewsCount ?? 0) > 0 ? 'unread' : '' }}" href="{{ route('admin.reviews.index') }}">
                    <i data-lucide="star"></i>
                    <div><b>{{ $pendingReviewsCount ?? 0 }} avis à modérer</b><small>En attente de validation</small></div>
                </a>
                <a class="notif-item" href="{{ route('admin.accounting.index') }}">
                    <i data-lucide="calculator"></i>
                    <div><b>Comptabilité</b><small>Entrées, sorties et bilan</small></div>
                </a>
            </div>
        </div>

        <div class="dropdown">
            <button class="avatar" data-bs-toggle="dropdown">{{ $adminInitials }}</button>
            <ul class="dropdown-menu dropdown-menu-end user-menu">
                <li class="um-head"><b>{{ $adminName }}</b><small>{{ $adminEmail }}</small></li>
                <li><a class="dropdown-item" href="{{ route('admin.settings.index') }}"><i data-lucide="settings"></i>Réglages</a></li>
                <li><a class="dropdown-item" href="{{ route('home') }}" target="_blank" rel="noopener"><i data-lucide="globe"></i>Voir la boutique</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i data-lucide="log-out"></i>Déconnexion
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
