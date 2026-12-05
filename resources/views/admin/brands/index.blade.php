@extends('admin.layout.app')

@section('title', 'Marques — '.$settings->displayName())

@section('content')
    @php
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
            <h1>Marques</h1>
            <p>Les fabricants et partenaires présents dans le catalogue.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <button class="btn-soft" id="brandExport" type="button">
                <i data-lucide="download"></i>Exporter CSV
            </button>
            <a class="btn-soft" href="{{ route('admin.products.index') }}">
                <i data-lucide="package"></i>Voir les produits
            </a>
            <a class="btn-dark-x" href="{{ route('admin.brands.create') }}">
                <i data-lucide="plus"></i>Nouvelle marque
            </a>
        </div>
    </div>

    <section class="row g-3 mb-3">
        <div class="col-6 col-xl-4">
            <div class="card-x ms-card">
                <span class="ico" style="background:#eef2fd"><i data-lucide="shield-check"></i></span>
                <div>
                    <small>Total marques</small>
                    <b>{{ number_format($stats['total'], 0, ',', ' ') }}</b>
                    <span class="ms-note">Références du catalogue</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-4">
            <div class="card-x ms-card">
                <span class="ico" style="background:#ecf6ef"><i data-lucide="badge-check"></i></span>
                <div>
                    <small>Marques actives</small>
                    <b>{{ number_format($stats['active'], 0, ',', ' ') }}</b>
                    <span class="ms-note up">{{ $stats['total'] > 0 ? round(($stats['active'] / $stats['total']) * 100) : 0 }} % du total</span>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card-x ms-card">
                <span class="ico" style="background:#fdf3ea"><i data-lucide="package"></i></span>
                <div>
                    <small>Produits référencés</small>
                    <b>{{ number_format($stats['products'], 0, ',', ' ') }}</b>
                    <span class="ms-note">Toutes marques confondues</span>
                </div>
            </div>
        </div>
    </section>

    <div class="card-x">
        <form method="GET" action="{{ route('admin.brands.index') }}">
            <div class="ord-filters" style="margin-top:0">
                <div class="search flex-grow-1">
                    <i data-lucide="search"></i>
                    <input type="search" name="q" value="{{ $q }}" placeholder="Rechercher une marque…" autocomplete="off" aria-label="Rechercher une marque">
                </div>
                <select class="sel-x" name="statut" aria-label="Filtrer par statut" onchange="this.form.submit()">
                    <option value="">Tous les statuts</option>
                    <option value="actives" @selected($status === 'actives')>Actives</option>
                    <option value="masquees" @selected($status === 'masquees')>Masquées</option>
                </select>
                <button class="btn-soft" type="submit"><i data-lucide="search"></i>Filtrer</button>
            </div>
        </form>

        <div class="row g-3" id="brandGrid">
            @forelse ($brands as $index => $brand)
                @php
                    $palette = $palettes[$index % count($palettes)];
                    $isActive = (bool) $brand->is_active;
                @endphp
                <div class="col-sm-6 col-xl-3"
                     data-status="{{ $isActive ? 'Active' : 'Hidden' }}"
                     data-name="{{ mb_strtolower($brand->name) }}">
                    <div class="cat-card">
                        @if ($brand->logoUrl())
                            <span class="cat-ico" style="overflow:hidden;background:{{ $palette[0] }}">
                                <img src="{{ $brand->logoUrl() }}" alt="{{ $brand->name }}"
                                     style="width:100%;height:100%;object-fit:contain">
                            </span>
                        @else
                            <span class="cat-ico" style="background:{{ $palette[0] }};color:{{ $palette[1] }}">
                                <i data-lucide="shield-check"></i>
                            </span>
                        @endif
                        <div class="cat-name">{{ $brand->name }}</div>
                        <div class="cat-count">
                            {{ $brand->products_count }} produit{{ $brand->products_count > 1 ? 's' : '' }}
                        </div>
                        <span class="badge-x {{ $isActive ? 's-Delivered' : 's-Refunded' }}">
                            {{ $isActive ? 'Active' : 'Masquée' }}
                        </span>
                        <div class="cat-actions">
                            <a class="icon-btn sm" href="{{ route('admin.products.index', ['marque' => $brand->slug]) }}"
                               title="Voir les produits de cette marque">
                                <i data-lucide="eye"></i>
                            </a>
                            <a class="icon-btn sm" href="{{ route('admin.brands.edit', $brand) }}"
                               title="Modifier la marque">
                                <i data-lucide="pencil"></i>
                            </a>
                            @if ($brand->description)
                                <button class="icon-btn sm" type="button"
                                        data-bs-toggle="tooltip" title="{{ $brand->description }}">
                                    <i data-lucide="file-text"></i>
                                </button>
                            @endif
                            <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}"
                                  onsubmit="return confirm('Supprimer cette marque ?')">
                                @csrf
                                @method('DELETE')
                                <button class="icon-btn sm" type="submit" title="Supprimer la marque">
                                    <i data-lucide="trash-2"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="text-center text-secondary py-5">
                        <i data-lucide="shield-check" style="width:32px;height:32px"></i>
                        <p class="mt-2 mb-0">Aucune marque ne correspond à ces filtres.</p>
                    </div>
                </div>
            @endforelse
        </div>

        <small class="text-secondary d-block mt-3" id="brandInfo">
            {{ $brands->count() }} marque{{ $brands->count() > 1 ? 's' : '' }} affichée{{ $brands->count() > 1 ? 's' : '' }}
        </small>

        @include('admin.partials.pagination', ['paginator' => $brands])
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var grid = document.getElementById('brandGrid');
        var info = document.getElementById('brandInfo');
        var search = document.querySelector('input[name="q"]');
        var status = document.querySelector('select[name="statut"]');
        var exportBtn = document.getElementById('brandExport');

        if (!grid || !info) {
            return;
        }

        function cards() {
            return Array.prototype.slice.call(grid.children).filter(function (el) {
                return el.matches('[data-status]');
            });
        }

        function applyLocal() {
            var query = (search ? search.value : '').trim().toLowerCase();
            var chosen = (status ? status.value : '');
            var visible = 0;

            cards().forEach(function (card) {
                var matchesQuery = !query || (card.dataset.name || '').indexOf(query) !== -1;
                var matchesStatus = !chosen
                    || (chosen === 'actives' && card.dataset.status === 'Active')
                    || (chosen === 'masquees' && card.dataset.status === 'Hidden');
                var show = matchesQuery && matchesStatus;
                card.classList.toggle('d-none', !show);
                if (show) {
                    visible++;
                }
            });

            info.textContent = 'Affichage de ' + visible + ' sur ' + cards().length + ' marques';
        }

        if (search) {
            search.addEventListener('input', function () {
                if (!status || !status.value) {
                    applyLocal();
                }
            });
        }

        if (exportBtn) {
            exportBtn.addEventListener('click', function () {
                var lines = ['Marque,Produits,Statut'];
                cards().filter(function (card) {
                    return !card.classList.contains('d-none');
                }).forEach(function (card) {
                    var name = card.querySelector('.cat-name').textContent.trim();
                    var count = card.querySelector('.cat-count').textContent.trim().replace(/\s*produits?/, '');
                    var label = card.querySelector('.badge-x').textContent.trim();
                    lines.push([name, count, label].join(','));
                });

                var blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
                var link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = 'marques-awani.csv';
                link.click();
                if (typeof window.showToast === 'function') {
                    window.showToast('Marques exportées vers marques-awani.csv');
                }
            });
        }
    });
</script>
@endpush
