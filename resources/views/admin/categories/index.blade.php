@extends('admin.layout.app')

@section('title', 'Catégories — '.$settings->displayName())

@section('content')
    @php
        $icons = ['layers', 'coffee', 'shopping-bag', 'lamp-desk', 'sparkles', 'package', 'backpack'];
        $palettes = [
            ['#eef2fd', '#4338ca'],
            ['#fce7f3', '#be185d'],
            ['#ecf6ef', '#047857'],
            ['#fef3c7', '#b45309'],
            ['#f6eff6', '#6d28d9'],
            ['#fee2e2', '#b91c1c'],
            ['#dbeafe', '#1d4ed8'],
        ];
    @endphp

    <div class="page-head">
        <div>
            <h1>Catégories</h1>
            <p>Organisez le catalogue en rayons faciles à parcourir.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn-soft" href="{{ route('admin.products.index') }}">
                <i data-lucide="package"></i>Voir les produits
            </a>
            <a class="btn-dark-x" href="{{ route('admin.categories.create') }}">
                <i data-lucide="plus"></i>Nouvelle catégorie
            </a>
        </div>
    </div>

    <section class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#eef2fd"><i data-lucide="layers"></i></span>
                <div>
                    <small>Total catégories</small>
                    <b>{{ number_format($stats['total'], 0, ',', ' ') }}</b>
                    <span class="ms-note">Rayons du catalogue</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#ecf6ef"><i data-lucide="badge-check"></i></span>
                <div>
                    <small>Catégories actives</small>
                    <b>{{ number_format($stats['active'], 0, ',', ' ') }}</b>
                    <span class="ms-note up">{{ $stats['total'] > 0 ? round(($stats['active'] / $stats['total']) * 100) : 0 }} % du total</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#fdf3ea"><i data-lucide="package"></i></span>
                <div>
                    <small>Produits classés</small>
                    <b>{{ number_format($stats['categorized'], 0, ',', ' ') }} / {{ number_format($stats['products'], 0, ',', ' ') }}</b>
                    <span class="ms-note">{{ $stats['products'] > 0 ? round(($stats['categorized'] / $stats['products']) * 100) : 0 }} % de couverture</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#f6eff6"><i data-lucide="trophy"></i></span>
                <div>
                    <small>Catégorie phare</small>
                    <b>{{ $topCategory?->name ?? '—' }}</b>
                    <span class="ms-note up">{{ (int) ($topCategory?->products_count ?? 0) }} produit{{ (int) ($topCategory?->products_count ?? 0) > 1 ? 's' : '' }}</span>
                </div>
            </div>
        </div>
    </section>

    <div class="card-x">
        <div class="ord-filters" style="margin-top:0">
            <div class="search flex-grow-1">
                <i data-lucide="search"></i>
                <input type="text" id="catSearch" placeholder="Rechercher une catégorie…" autocomplete="off" aria-label="Rechercher une catégorie">
            </div>
            <select class="sel-x" id="statusFilter" aria-label="Filtrer par statut">
                <option value="">Tous les statuts</option>
                <option value="Active">Actives</option>
                <option value="Hidden">Masquées</option>
            </select>
        </div>

        <div class="row g-3" id="catGrid">
            @forelse ($categories as $index => $category)
                @php
                    $palette = $palettes[$index % count($palettes)];
                    $icon = $icons[$index % count($icons)];
                    $isActive = (bool) $category->is_active;
                @endphp
                <div class="col-sm-6 col-xl-3"
                     data-status="{{ $isActive ? 'Active' : 'Hidden' }}"
                     data-name="{{ mb_strtolower($category->name) }}">
                    <div class="cat-card">
                        @if ($category->imageUrl())
                            <span class="cat-ico" style="overflow:hidden;background:{{ $palette[0] }}">
                                <img src="{{ $category->imageUrl() }}" alt="{{ $category->name }}"
                                     style="width:100%;height:100%;object-fit:cover">
                            </span>
                        @else
                            <span class="cat-ico" style="background:{{ $palette[0] }};color:{{ $palette[1] }}">
                                <i data-lucide="{{ $icon }}"></i>
                            </span>
                        @endif
                        <div class="cat-name">{{ $category->name }}</div>
                        <div class="cat-count">
                            {{ $category->products_count }} produit{{ $category->products_count > 1 ? 's' : '' }}
                        </div>
                        <span class="badge-x {{ $isActive ? 's-Delivered' : 's-Refunded' }}">
                            {{ $isActive ? 'Active' : 'Masquée' }}
                        </span>
                        <div class="cat-actions">
                            <a class="icon-btn sm" href="{{ route('admin.products.index', ['categorie' => $category->slug]) }}"
                               title="Voir les produits de cette catégorie">
                                <i data-lucide="eye"></i>
                            </a>
                            <a class="icon-btn sm" href="{{ route('admin.categories.edit', $category) }}"
                               title="Modifier la catégorie">
                                <i data-lucide="pencil"></i>
                            </a>
                            <a class="icon-btn sm" href="{{ route('products.index', ['category' => $category->slug]) }}"
                               target="_blank" rel="noopener" title="Voir sur la boutique">
                                <i data-lucide="globe"></i>
                            </a>
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
                                  onsubmit="return confirm('Supprimer cette catégorie ?')">
                                @csrf
                                @method('DELETE')
                                <button class="icon-btn sm" type="submit" title="Supprimer la catégorie">
                                    <i data-lucide="trash-2"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="text-center text-secondary py-5">
                        <i data-lucide="layers" style="width:32px;height:32px"></i>
                        <p class="mt-2 mb-0">Aucune catégorie n’est encore enregistrée.</p>
                    </div>
                </div>
            @endforelse
        </div>

        <small class="text-secondary d-block mt-3" id="catInfo">
            {{ $categories->count() }} catégorie{{ $categories->count() > 1 ? 's' : '' }} affichée{{ $categories->count() > 1 ? 's' : '' }}
        </small>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var grid = document.getElementById('catGrid');
        var info = document.getElementById('catInfo');

        if (grid && info) {
            info.textContent = 'Affichage de ' + grid.querySelectorAll(':scope > div').length + ' catégories';
        }
    });
</script>
@endpush
