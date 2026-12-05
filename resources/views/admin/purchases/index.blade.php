@extends('admin.layout.app')

@section('title', 'Achats fournisseurs — '.$settings->displayName())

@section('content')
    <div class="page-head">
        <div>
            <h1>Achats fournisseurs</h1>
            <p>Chaque achat enregistré augmente le stock et crée un mouvement d’entrée.</p>
        </div>
        <a class="btn-dark-x" href="{{ route('admin.purchases.create') }}"><i data-lucide="plus"></i>Nouvel achat</a>
    </div>

    @include('admin.partials.errors')

    <section class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#eef2fd"><i data-lucide="shopping-cart"></i></span>
                <div><small>Achats</small><b>{{ number_format($stats['purchases'], 0, ',', ' ') }}</b><span class="ms-note">lignes enregistrées</span></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#ecf6ef"><i data-lucide="package"></i></span>
                <div><small>Unités achetées</small><b>{{ number_format($stats['quantity'], 0, ',', ' ') }}</b><span class="ms-note up">entrées de stock</span></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#fee2e2"><i data-lucide="wallet"></i></span>
                <div><small>Coût total</small><b>{{ number_format($stats['cost'], 2, ',', ' ') }} {{ $settings->currencySymbol() }}</b><span class="ms-note down">achats cumulés</span></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#fdf3ea"><i data-lucide="file-text"></i></span>
                <div><small>Factures</small><b>{{ number_format($stats['invoices'], 0, ',', ' ') }}</b><span class="ms-note">fournisseurs</span></div>
            </div>
        </div>
    </section>

    <div class="card-x">
        <form method="GET" action="{{ route('admin.purchases.index') }}" class="ord-filters">
            <div class="search flex-grow-1">
                <i data-lucide="search"></i>
                <input type="search" name="q" value="{{ $q }}" placeholder="Produit, facture ou fournisseur…" aria-label="Rechercher un achat">
            </div>
            <select class="sel-x" name="fournisseur" aria-label="Filtrer par fournisseur" onchange="this.form.submit()">
                <option value="">Tous les fournisseurs</option>
                @foreach ($suppliers as $supplierOption)
                    <option value="{{ $supplierOption }}" @selected($supplier === $supplierOption)>{{ $supplierOption }}</option>
                @endforeach
            </select>
            <button class="btn-soft" type="submit"><i data-lucide="search"></i>Filtrer</button>
        </form>

        <div class="table-responsive">
            <table class="table-x">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Produit</th>
                        <th>Facture / fournisseur</th>
                        <th class="text-end">Quantité</th>
                        <th class="text-end">Coût unitaire</th>
                        <th class="text-end">Total</th>
                        <th><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td class="text-secondary">{{ $purchase->purchase_date->locale('fr')->translatedFormat('j M Y') }}</td>
                            <td>
                                <b>{{ $purchase->product_name }}</b>
                                @if ($purchase->product)
                                    <small class="d-block text-secondary">{{ $purchase->product->sku }}</small>
                                @endif
                            </td>
                            <td>
                                <b>{{ $purchase->invoice?->invoice_number ?: 'Achat direct' }}</b>
                                <small class="d-block text-secondary">{{ $purchase->invoice?->supplier ?: '—' }}</small>
                            </td>
                            <td class="text-end">{{ number_format($purchase->quantity, 0, ',', ' ') }}</td>
                            <td class="text-end">{{ number_format($purchase->purchase_price, 2, ',', ' ') }} {{ $settings->currencySymbol() }}</td>
                            <td class="text-end"><b>{{ number_format($purchase->totalCost(), 2, ',', ' ') }} {{ $settings->currencySymbol() }}</b></td>
                            <td class="text-end">
                                <a class="icon-btn sm" href="{{ route('admin.purchases.edit', $purchase) }}" title="Modifier">
                                    <i data-lucide="pencil"></i>
                                </a>
                                <form method="POST" action="{{ route('admin.purchases.destroy', $purchase) }}" class="d-inline"
                                      onsubmit="return confirm('Supprimer cet achat et régulariser le stock ?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="icon-btn sm text-danger" type="submit" title="Supprimer">
                                        <i data-lucide="trash-2"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-5">
                                <i data-lucide="shopping-cart" style="width:32px;height:32px"></i>
                                <p class="mt-2 mb-0">Aucun achat ne correspond à ces filtres.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $purchases])
    </div>
@endsection
