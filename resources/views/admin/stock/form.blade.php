@extends('admin.layout.app')

@section('title', ($method === 'POST' ? 'Nouveau mouvement' : 'Modifier le mouvement').' — '.$settings->displayName())

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $method === 'POST' ? 'Nouveau mouvement de stock' : 'Modifier le mouvement' }}</h1>
            <p>Une entrée augmente le stock, une sortie le diminue. Tout est tracé dans l’historique.</p>
        </div>
        <a class="btn-soft" href="{{ route('admin.stock.index') }}"><i data-lucide="arrow-left"></i>Retour au journal</a>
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
                    <div class="card-head"><h2>Mouvement</h2></div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold" for="product_id">Produit</label>
                            <select class="form-select" id="product_id" name="product_id" required>
                                <option value="">Choisir un produit…</option>
                                @foreach ($products as $option)
                                    <option value="{{ $option->id }}"
                                            @selected(old('product_id', $movement->product_id) == $option->id)>
                                        {{ $option->name }} — {{ $option->sku }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="direction">Sens</label>
                            <select class="form-select" id="direction" name="direction" required>
                                <option value="in" @selected(old('direction', $movement->direction) === 'in')>Entrée (+)</option>
                                <option value="out" @selected(old('direction', $movement->direction) === 'out')>Sortie (−)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="reason">Motif</label>
                            <select class="form-select" id="reason" name="reason" required>
                                @foreach (['adjustment' => 'Ajustement d’inventaire', 'return' => 'Retour produit', 'damage' => 'Casse', 'loss' => 'Perte'] as $key => $label)
                                    <option value="{{ $key }}" @selected(old('reason', $movement->reason) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="quantity">Quantité</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" min="1"
                                   value="{{ old('quantity', $movement->quantity) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="unit_cost">Coût unitaire (facultatif)</label>
                            <input type="number" class="form-control" id="unit_cost" name="unit_cost" min="0" step="0.01"
                                   value="{{ old('unit_cost', $movement->unit_cost) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="occurred_at">Date du mouvement</label>
                            <input type="datetime-local" class="form-control" id="occurred_at" name="occurred_at"
                                   value="{{ old('occurred_at', $movement->occurred_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold" for="note">Note</label>
                            <textarea class="form-control" id="note" name="note" rows="3"
                                      placeholder="Raison de l'ajustement…">{{ old('note', $movement->note) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card-x">
                    <div class="card-head"><h2>Stock actuel</h2></div>
                    <p class="text-secondary small mb-2">
                        Le solde est mis à jour automatiquement après validation. Pour une commande ou un achat,
                        utilisez directement les écrans dédiés.
                    </p>
                    <button class="btn-dark-x w-100" type="submit">
                        <i data-lucide="check"></i>{{ $method === 'POST' ? 'Enregistrer le mouvement' : 'Enregistrer les modifications' }}
                    </button>
                </div>
            </div>
        </div>
    </form>
@endsection
