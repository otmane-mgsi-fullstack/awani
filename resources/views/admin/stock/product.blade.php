@extends('admin.layout.app')

@section('title', 'Historique de '.$product->name.' — '.$settings->displayName())

@section('content')
    <div class="page-head">
        <div>
            <h1>Historique du produit</h1>
            <p>{{ $product->name }} — SKU {{ $product->sku }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn-soft" href="{{ route('admin.products.index') }}"><i data-lucide="arrow-left"></i>Produits</a>
            <a class="btn-dark-x" href="{{ route('admin.stock.create', ['produit' => $product->id]) }}">
                <i data-lucide="plus"></i>Ajuster le stock
            </a>
        </div>
    </div>

    <section class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#eef2fd"><i data-lucide="package"></i></span>
                <div><small>Stock actuel</small><b>{{ number_format($product->stock_quantity, 0, ',', ' ') }}</b><span class="ms-note">unités</span></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#ecf6ef"><i data-lucide="arrow-down-to-line"></i></span>
                <div><small>Total entrées</small><b>{{ number_format((int) ($totals['in'] ?? 0), 0, ',', ' ') }}</b><span class="ms-note up">depuis l’origine</span></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#fee2e2"><i data-lucide="arrow-up-from-line"></i></span>
                <div><small>Total sorties</small><b>{{ number_format((int) ($totals['out'] ?? 0), 0, ',', ' ') }}</b><span class="ms-note down">depuis l’origine</span></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#fdf3ea"><i data-lucide="history"></i></span>
                <div><small>Mouvements</small><b>{{ number_format($movements->total(), 0, ',', ' ') }}</b><span class="ms-note">lignes tracées</span></div>
            </div>
        </div>
    </section>

    <div class="card-x">
        <div class="card-head"><h2>Historique des mouvements</h2></div>
        <div class="table-responsive">
            <table class="table-x">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Motif</th>
                        <th class="text-end">Quantité</th>
                        <th class="text-end">Solde après</th>
                        <th>Référence</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="text-secondary">{{ $movement->occurred_at->locale('fr')->translatedFormat('j M Y, H:i') }}</td>
                            <td>
                                <span class="badge-x {{ $movement->isIn() ? 's-Delivered' : 's-Critical' }}">{{ $movement->directionLabel() }}</span>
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
                                    <small class="d-block">{{ $movement->note }}</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-5">Aucun mouvement enregistré pour ce produit.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $movements])
    </div>
@endsection
