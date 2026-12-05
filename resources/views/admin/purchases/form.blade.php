@extends('admin.layout.app')

@section('title', ($method === 'POST' ? 'Nouvel achat' : 'Modifier l’achat').' — '.$settings->displayName())

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $method === 'POST' ? 'Nouvel achat fournisseur' : 'Modifier l’achat fournisseur' }}</h1>
            <p>L’enregistrement crée une entrée de stock pour le produit choisi.</p>
        </div>
        <a class="btn-soft" href="{{ route('admin.purchases.index') }}"><i data-lucide="arrow-left"></i>Retour aux achats</a>
    </div>

    @include('admin.partials.errors')

    <form method="POST" action="{{ $action }}" novalidate>
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif

        <div class="row g-3">
            <div class="col-12 col-lg-8">
                <div class="card-x">
                    <div class="card-head"><h2>Ligne d’achat</h2></div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold" for="product_id">Produit</label>
                            <select class="form-select" id="product_id" name="product_id" required>
                                <option value="">Choisir un produit…</option>
                                @foreach ($products as $option)
                                    <option value="{{ $option->id }}"
                                            @selected(old('product_id', $purchase->product_id) == $option->id)>
                                        {{ $option->name }} — {{ $option->sku }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" for="quantity">Quantité</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" min="1"
                                   value="{{ old('quantity', $purchase->quantity ?: 1) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" for="purchase_price">Prix d’achat unitaire</label>
                            <input type="number" class="form-control" id="purchase_price" name="purchase_price" min="0" step="0.01"
                                   value="{{ old('purchase_price', $purchase->purchase_price) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" for="selling_price">Prix de vente prévu</label>
                            <input type="number" class="form-control" id="selling_price" name="selling_price" min="0" step="0.01"
                                   value="{{ old('selling_price', $purchase->selling_price) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="purchase_date">Date d’achat</label>
                            <input type="date" class="form-control" id="purchase_date" name="purchase_date"
                                   value="{{ old('purchase_date', $purchase->purchase_date?->toDateString()) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="invoice_number">N° de facture (facultatif)</label>
                            <input type="text" class="form-control" id="invoice_number" name="invoice_number" maxlength="50"
                                   value="{{ old('invoice_number', $invoiceNumber ?? null) }}" placeholder="FAC-2026-001">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold" for="supplier">Fournisseur</label>
                            <input type="text" class="form-control" id="supplier" name="supplier" maxlength="150"
                                   value="{{ old('supplier', $supplier ?? null) }}" placeholder="Atlas Distribution">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold" for="notes">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="2">{{ old('notes', $purchase->notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card-x">
                    <div class="card-head"><h2>Récapitulatif</h2></div>
                    <div class="stat-grid">
                        <div class="stat"><small>Marge unitaire estimée</small><b id="unitMargin">—</b></div>
                        <div class="stat"><small>Marge totale estimée</small><b id="totalMargin">—</b></div>
                    </div>
                    <button class="btn-dark-x w-100 mt-3" type="submit">
                        <i data-lucide="check"></i>{{ $method === 'POST' ? 'Enregistrer l’achat' : 'Enregistrer les modifications' }}
                    </button>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        var quantity = document.getElementById('quantity');
        var buy = document.getElementById('purchase_price');
        var sell = document.getElementById('selling_price');
        var unit = document.getElementById('unitMargin');
        var total = document.getElementById('totalMargin');
        var currency = @json($settings->currencySymbol());

        function refresh() {
            var margin = (parseFloat(sell.value) || 0) - (parseFloat(buy.value) || 0);
            var qty = parseInt(quantity.value) || 0;
            if (!unit || !total) return;
            unit.textContent = margin.toFixed(2).replace('.', ',') + ' ' + currency;
            total.textContent = (margin * qty).toFixed(2).replace('.', ',') + ' ' + currency;
        }

        [quantity, buy, sell].forEach(function (input) {
            input?.addEventListener('input', refresh);
        });
        refresh();
    })();
</script>
@endpush
