@extends('admin.layout.app')

@section('title', ($method === 'POST' ? 'Nouvelle marque' : 'Modifier '.$brand->name).' — '.$settings->displayName())

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $method === 'POST' ? 'Nouvelle marque' : 'Modifier la marque' }}</h1>
            <p>Le logo est facultatif.</p>
        </div>
        <a class="btn-soft" href="{{ route('admin.brands.index') }}"><i data-lucide="arrow-left"></i>Retour aux marques</a>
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
                    <div class="card-head"><h2>Informations</h2></div>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold" for="name">Nom</label>
                            <input type="text" class="form-control" id="name" name="name" maxlength="150"
                                   value="{{ old('name', $brand->name) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" for="slug">Slug (laissé vide = généré)</label>
                            <input type="text" class="form-control" id="slug" name="slug" maxlength="160"
                                   value="{{ old('slug', $method === 'POST' ? '' : $brand->slug) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold" for="description">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3">{{ old('description', $brand->description) }}</textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                       @checked(old('is_active', $brand->is_active))>
                                <label class="form-check-label small" for="is_active">Marque active</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card-x">
                    <div class="card-head"><h2>Logo</h2></div>
                    @if ($brand->logoUrl())
                        <img src="{{ $brand->logoUrl() }}" alt="{{ $brand->name }}" class="img-fluid rounded mb-3"
                             style="width:100%;max-height:140px;object-fit:contain;background:#f6f6f6">
                    @endif
                    <input type="file" class="form-control" id="logo" name="logo" accept="image/*">
                    <small class="text-secondary d-block mt-2">JPG, PNG ou WebP — 2 Mo maximum.</small>
                    <button class="btn-dark-x w-100 mt-3" type="submit">
                        <i data-lucide="check"></i>{{ $method === 'POST' ? 'Créer la marque' : 'Enregistrer les modifications' }}
                    </button>
                </div>
            </div>
        </div>
    </form>
@endsection
