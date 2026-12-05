@extends('admin.layout.app')

@section('title', 'Mouvements de stock — '.$settings->displayName())

@section('content')
    <div class="page-head">
        <div>
            <h1>Mouvements de stock</h1>
            <p>Historique des entrées et sorties de produits, avec solde après chaque opération.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <button class="btn-soft" id="stockExport" type="button">
                <i data-lucide="download"></i>Exporter CSV
            </button>
            <a class="btn-dark-x" href="{{ route('admin.stock.create') }}">
                <i data-lucide="plus"></i>Nouveau mouvement
            </a>
        </div>
    </div>

    @include('admin.partials.errors')

    <section class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#ecf6ef"><i data-lucide="arrow-down-to-line"></i></span>
                <div><small>Entrées</small><b>{{ number_format($stats['entries'], 0, ',', ' ') }}</b><span class="ms-note up">unités reçues</span></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#fee2e2"><i data-lucide="arrow-up-from-line"></i></span>
                <div><small>Sorties</small><b>{{ number_format($stats['exits'], 0, ',', ' ') }}</b><span class="ms-note down">unités sorties</span></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#eef2fd"><i data-lucide="history"></i></span>
                <div><small>Mouvements</small><b>{{ number_format($stats['movements'], 0, ',', ' ') }}</b><span class="ms-note">toutes origines</span></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#fdf3ea"><i data-lucide="package"></i></span>
                <div><small>Produits en stock</small><b>{{ number_format($stats['products'], 0, ',', ' ') }}</b><span class="ms-note">stock &gt; 0</span></div>
            </div>
        </div>
    </section>

    <div class="card-x">
        <form method="GET" action="{{ route('admin.stock.index') }}" class="ord-filters">
            <div class="search flex-grow-1">
                <i data-lucide="search"></i>
                <input type="search" name="q" value="{{ $q }}" placeholder="Produit, référence ou note…" aria-label="Rechercher un mouvement">
            </div>
            <select class="sel-x" name="produit" aria-label="Filtrer par produit" onchange="this.form.submit()">
                <option value="">Tous les produits</option>
                @foreach ($products as $option)
                    <option value="{{ $option->id }}" @selected((int) $product === $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
            <select class="sel-x" name="sens" aria-label="Filtrer par sens" onchange="this.form.submit()">
                <option value="">Entrées et sorties</option>
                <option value="in" @selected($direction === 'in')>Entrées</option>
                <option value="out" @selected($direction === 'out')>Sorties</option>
            </select>
            <select class="sel-x" name="motif" aria-label="Filtrer par motif" onchange="this.form.submit()">
                <option value="">Tous les motifs</option>
                @foreach (\App\Models\StockMovement::REASONS as $key => $label)
                    <option value="{{ $key }}" @selected($reason === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn-soft" type="submit"><i data-lucide="search"></i>Filtrer</button>
        </form>

        <div class="table-responsive">
            <table class="table-x" id="stockTable">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Produit</th>
                        <th>Type</th>
                        <th>Motif</th>
                        <th class="text-end">Quantité</th>
                        <th class="text-end">Solde</th>
                        <th>Référence</th>
                        <th><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr data-direction="{{ $movement->direction }}">
                            <td class="text-secondary">
                                {{ $movement->occurred_at->locale('fr')->translatedFormat('j M Y, H:i') }}
                            </td>
                            <td>
                                <b>{{ $movement->product_name }}</b>
                                @if ($movement->product)
                                    <small class="d-block text-secondary">{{ $movement->product->sku }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge-x {{ $movement->isIn() ? 's-Delivered' : 's-Critical' }}">
                                    {{ $movement->directionLabel() }}
                                </span>
                            </td>
                            <td>{{ $movement->reasonLabel() }}</td>
                            <td class="text-end">
                                <b class="{{ $movement->isIn() ? 'text-success' : 'text-danger' }}">
                                    {{ $movement->isIn() ? '+' : '−' }}{{ number_format($movement->quantity, 0, ',', ' ') }}
                                </b>
                            </td>
                            <td class="text-end">{{ number_format($movement->balance_after, 0, ',', ' ') }}</td>
                            <td class="text-secondary">
                                {{ $movement->reference ?: '—' }}
                                @if ($movement->note)
                                    <small class="d-block">{{ \Illuminate\Support\Str::limit($movement->note, 45) }}</small>
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($movement->product)
                                    <a class="icon-btn sm" href="{{ route('admin.stock.product', $movement->product) }}"
                                       title="Historique du produit"><i data-lucide="history"></i></a>
                                @endif
                                @if ($movement->isEditable())
                                    <a class="icon-btn sm" href="{{ route('admin.stock.edit', $movement) }}" title="Modifier">
                                        <i data-lucide="pencil"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.stock.destroy', $movement) }}" class="d-inline"
                                          onsubmit="return confirm('Annuler ce mouvement et régulariser le stock ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="icon-btn sm text-danger" type="submit" title="Annuler">
                                            <i data-lucide="trash-2"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-secondary py-5">
                                <i data-lucide="history" style="width:32px;height:32px"></i>
                                <p class="mt-2 mb-0">Aucun mouvement de stock pour ces filtres.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('admin.partials.pagination', ['paginator' => $movements])
    </div>
@endsection

@push('scripts')
<script>
    document.getElementById('stockExport')?.addEventListener('click', function () {
        var lines = ['Date,Produit,Type,Motif,Quantité,Solde,Référence'];
        document.querySelectorAll('#stockTable tbody tr[data-direction]').forEach(function (row) {
            var cells = row.querySelectorAll('td');
            var clean = function (text) { return '"' + text.trim().replace(/"/g, '""') + '"'; };
            lines.push([
                clean(cells[0].textContent), clean(cells[1].textContent), clean(cells[2].textContent),
                clean(cells[3].textContent), clean(cells[4].textContent),
                clean(cells[5].textContent), clean(cells[6].textContent)
            ].join(','));
        });

        var blob = new Blob(['\ufeff' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
        var link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'mouvements-stock.csv';
        link.click();
    });
</script>
@endpush
