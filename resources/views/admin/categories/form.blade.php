@extends('admin.layout.app')

@section('title', ($method === 'POST' ? 'Nouvelle catégorie' : 'Modifier '.$category->name).' — '.$settings->displayName())

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $method === 'POST' ? 'Nouvelle catégorie' : 'Modifier la catégorie' }}</h1>
            <p>Ajoutez une image pour représenter ce rayon sur la boutique.</p>
        </div>
        <a class="btn-soft" href="{{ route('admin.categories.index') }}"><i data-lucide="arrow-left"></i>Retour aux catégories</a>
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
                                   value="{{ old('name', $category->name) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" for="position">Position</label>
                            <input type="number" class="form-control" id="position" name="position" min="0"
                                   value="{{ old('position', $category->position) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="slug">Slug (laissé vide = généré)</label>
                            <input type="text" class="form-control" id="slug" name="slug" maxlength="160"
                                   value="{{ old('slug', $method === 'POST' ? '' : $category->slug) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="parent_id">Catégorie parent</label>
                            <select class="form-select" id="parent_id" name="parent_id">
                                <option value="">Aucune</option>
                                @foreach ($categories as $option)
                                    <option value="{{ $option->id }}" @selected(old('parent_id', $category->parent_id) == $option->id)>{{ $option->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold" for="description">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3">{{ old('description', $category->description) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="meta_title">Meta title</label>
                            <input type="text" class="form-control" id="meta_title" name="meta_title" maxlength="150"
                                   value="{{ old('meta_title', $category->meta_title) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="meta_description">Meta description</label>
                            <input type="text" class="form-control" id="meta_description" name="meta_description" maxlength="300"
                                   value="{{ old('meta_description', $category->meta_description) }}">
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                       @checked(old('is_active', $category->is_active))>
                                <label class="form-check-label small" for="is_active">Catégorie active</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card-x">
                    <div class="card-head"><h2>Image</h2></div>
                    @if ($category->imageUrl())
                        <img src="{{ $category->imageUrl() }}" alt="{{ $category->name }}" class="img-fluid rounded mb-3"
                             style="width:100%;max-height:180px;object-fit:cover">
                    @endif
                    <input type="file" class="form-control" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                    <small class="text-secondary d-block mt-2">JPG, PNG ou WebP — 2 Mo maximum.</small>
                    <button class="btn-dark-x w-100 mt-3" type="submit">
                        <i data-lucide="check"></i>{{ $method === 'POST' ? 'Créer la catégorie' : 'Enregistrer les modifications' }}
                    </button>
                </div>
            </div>
        </div>
    </form>
@endsection
