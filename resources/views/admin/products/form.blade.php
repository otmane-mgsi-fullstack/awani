@extends('admin.layout.app')

@section('title', ($method === 'POST' ? 'Nouveau produit' : 'Modifier '.$product->name).' — '.$settings->displayName())

@section('content')
    @php
        $currentImages = $product->exists ? $product->images : collect();
    @endphp

    <div class="page-head">
        <div>
            <h1>{{ $method === 'POST' ? 'Nouveau produit' : 'Modifier le produit' }}</h1>
            <p>Le stock se modifie ensuite via un mouvement dédié, pour garder un historique complet.</p>
        </div>
        <a class="btn-soft" href="{{ route('admin.products.index') }}"><i data-lucide="arrow-left"></i>Retour au catalogue</a>
    </div>

    @include('admin.partials.errors')

    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" novalidate>
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif

        <div class="row g-3">
            <div class="col-12 col-lg-8">
                <div class="card-x">
                    <div class="card-head"><h2>Informations produit</h2></div>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold" for="name">Nom</label>
                            <input type="text" class="form-control" id="name" name="name" maxlength="150"
                                   value="{{ old('name', $product->name) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" for="sku">Référence SKU</label>
                            <input type="text" class="form-control" id="sku" name="sku" maxlength="100"
                                   value="{{ old('sku', $product->sku) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="category_id">Catégorie</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Choisir…</option>
                                @foreach ($categories as $option)
                                    <option value="{{ $option->id }}" @selected(old('category_id', $product->category_id) == $option->id)>{{ $option->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="brand_id">Marque (facultatif)</label>
                            <select class="form-select" id="brand_id" name="brand_id">
                                <option value="">Aucune</option>
                                @foreach ($brands as $option)
                                    <option value="{{ $option->id }}" @selected(old('brand_id', $product->brand_id) == $option->id)>{{ $option->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="slug">Slug (laissé vide = généré)</label>
                            <input type="text" class="form-control" id="slug" name="slug" maxlength="270"
                                   value="{{ old('slug', $method === 'POST' ? '' : $product->slug) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="short_description">Courte description</label>
                            <input type="text" class="form-control" id="short_description" name="short_description" maxlength="500"
                                   value="{{ old('short_description', $product->short_description) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold" for="description">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="4">{{ old('description', $product->description) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card-x">
                    <div class="card-head"><h2>Prix et stock</h2></div>
                    <div class="row g-3">
                        <div class="col-md-6 col-lg-12">
                            <label class="form-label small fw-semibold" for="price">Prix de vente</label>
                            <input type="number" class="form-control" id="price" name="price" min="0" step="0.01"
                                   value="{{ old('price', $product->price) }}" required>
                        </div>
                        <div class="col-md-6 col-lg-12">
                            <label class="form-label small fw-semibold" for="compare_price">Prix barré</label>
                            <input type="number" class="form-control" id="compare_price" name="compare_price" min="0" step="0.01"
                                   value="{{ old('compare_price', $product->compare_price) }}">
                        </div>
                        <div class="col-md-6 col-lg-12">
                            <label class="form-label small fw-semibold" for="cost_price">Prix d’achat</label>
                            <input type="number" class="form-control" id="cost_price" name="cost_price" min="0" step="0.01"
                                   value="{{ old('cost_price', $product->cost_price) }}">
                        </div>
                        @if ($method === 'POST')
                            <div class="col-md-6 col-lg-12">
                                <label class="form-label small fw-semibold" for="initial_stock">Stock initial</label>
                                <input type="number" class="form-control" id="initial_stock" name="initial_stock" min="0"
                                       value="{{ old('initial_stock', 0) }}" required>
                            </div>
                        @else
                            <div class="col-12">
                                <small class="text-secondary d-block">
                                    Stock actuel : <b>{{ $product->stock_quantity }}</b> unité(s).
                                    <a href="{{ route('admin.stock.create', ['produit' => $product->id]) }}">Ajuster le stock</a>
                                </small>
                            </div>
                        @endif
                        <div class="col-12">
                            <label class="form-label small fw-semibold" for="low_stock_threshold">Seuil de stock faible</label>
                            <input type="number" class="form-control" id="low_stock_threshold" name="low_stock_threshold" min="0"
                                   value="{{ old('low_stock_threshold', $product->low_stock_threshold) }}" required>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                       @checked(old('is_active', $product->is_active))>
                                <label class="form-check-label small" for="is_active">Produit actif</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" value="1"
                                       @checked(old('is_featured', $product->is_featured))>
                                <label class="form-check-label small" for="is_featured">Mis en avant</label>
                            </div>
                        </div>
                    </div>
                    <button class="btn-dark-x w-100 mt-3" type="submit">
                        <i data-lucide="check"></i>{{ $method === 'POST' ? 'Créer le produit' : 'Enregistrer les modifications' }}
                    </button>
                </div>

                <div class="card-x mt-3">
                    <div class="card-head"><h2>Images du produit</h2></div>

                    @if ($currentImages->isNotEmpty())
                        <div class="row g-2 mb-3">
                            @foreach ($currentImages as $image)
                                <div class="col-6">
                                    <label class="d-block border rounded p-2 h-100" style="cursor:pointer">
                                        <img src="{{ $image->url() }}" alt="{{ $product->name }}"
                                             class="img-fluid rounded mb-2"
                                             style="width:100%;height:90px;object-fit:cover">
                                        <span class="small d-flex align-items-center gap-1">
                                            <input type="checkbox" name="remove_images[]" value="{{ $image->id }}"
                                                   @checked(in_array($image->id, old('remove_images', [])))>
                                            Supprimer
                                        </span>
                                        @if ($image->is_primary)
                                            <span class="badge-x s-Delivered mt-1">Principale</span>
                                        @endif
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <small class="text-secondary d-block mb-3">
                            {{ $currentImages->count() }}/6 image(s). Cochez une image pour la supprimer.
                        </small>
                    @endif

                    <label class="form-label small fw-semibold" for="main_image">
                        {{ $method === 'POST' ? 'Image principale' : 'Remplacer l’image principale' }}
                    </label>
                    <input type="file" class="form-control" id="main_image" name="main_image"
                           accept="image/jpeg,image/png,image/webp">
                    <small class="text-secondary d-block mt-1 mb-3">JPG, PNG ou WebP — 2 Mo maximum.</small>

                    <label class="form-label small fw-semibold" for="images">Images secondaires</label>
                    <input type="file" class="form-control" id="images" name="images[]" multiple
                           accept="image/jpeg,image/png,image/webp">
                    <small class="text-secondary d-block mt-1">5 secondaires maximum (6 images au total).</small>
                </div>
            </div>
        </div>
    </form>
@endsection
