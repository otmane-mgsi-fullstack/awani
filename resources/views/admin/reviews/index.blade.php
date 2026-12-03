@extends('admin.layout.app')

@section('title', 'Avis clients — '.$settings->displayName())

@section('content')
    @php
        $starColors = [5 => '#10b981', 4 => '#84cc16', 3 => '#f59e0b', 2 => '#f97316', 1 => '#ef4444'];
    @endphp

    <div class="page-head">
        <div>
            <h1>Avis clients</h1>
            <p>Modérez les retours clients et surveillez la satisfaction produit.</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn-soft" id="exportBtn" type="button">
                <i data-lucide="download"></i>Exporter CSV
            </button>
        </div>
    </div>

    <section class="row g-3 mb-3">
        <div class="col-xl-4">
            <div class="card-x h-100">
                <div class="card-head"><h2>Note globale</h2></div>
                <div class="d-flex align-items-center gap-3 mb-2">
                    <div class="rv-avg">{{ number_format($stats['average'], 1, ',', ' ') }}</div>
                    <div>
                        <div class="rating">
                            @for ($star = 1; $star <= 5; $star++)
                                <i data-lucide="star" class="{{ $star <= round($stats['average']) ? 'star-on' : 'star-off' }}"></i>
                            @endfor
                        </div>
                        <small class="text-secondary">Sur {{ number_format($stats['total'], 0, ',', ' ') }} avis</small>
                    </div>
                </div>
                <div class="rv-dist">
                    @foreach ($distribution as $row)
                        <div class="rv-dist-row">
                            <span>{{ $row['star'] }}</span>
                            <div class="bar"><i style="width:{{ $row['percent'] }}%;background:{{ $starColors[$row['star']] }}"></i></div>
                            <small>{{ $row['percent'] }} %</small>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-4">
            <div class="card-x ms-card">
                <span class="ico" style="background:#fdf3ea"><i data-lucide="hourglass"></i></span>
                <div>
                    <small>À modérer</small>
                    <b>{{ number_format($stats['pending'], 0, ',', ' ') }}</b>
                    <span class="ms-note">En attente de validation</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-4">
            <div class="card-x ms-card">
                <span class="ico" style="background:#ecf6ef"><i data-lucide="trending-up"></i></span>
                <div>
                    <small>Ce mois-ci</small>
                    <b>{{ number_format($stats['this_month'], 0, ',', ' ') }}</b>
                    <span class="ms-note up">Nouveaux avis</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-4">
            <div class="card-x ms-card">
                <span class="ico" style="background:#eef2fd"><i data-lucide="badge-check"></i></span>
                <div>
                    <small>Avis publiés</small>
                    <b>{{ number_format($stats['total'] - $stats['pending'], 0, ',', ' ') }}</b>
                    <span class="ms-note up">{{ $stats['total'] > 0 ? round((($stats['total'] - $stats['pending']) / $stats['total']) * 100) : 0 }} % du total</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-4">
            <div class="card-x ms-card">
                <span class="ico" style="background:#fee2e2"><i data-lucide="star"></i></span>
                <div>
                    <small>Notes 5 étoiles</small>
                    <b>{{ number_format($distribution->firstWhere('star', 5)['count'] ?? 0, 0, ',', ' ') }}</b>
                    <span class="ms-note">Meilleure satisfaction</span>
                </div>
            </div>
        </div>
    </section>

    <div class="card-x">
        <div class="tabs" id="tabs">
            <button class="on" data-t="all">Tous<em>{{ $stats['total'] }}</em></button>
            <button data-t="Pending">En attente<em>{{ $stats['pending'] }}</em></button>
            <button data-t="Published">Publiés<em>{{ $stats['total'] - $stats['pending'] }}</em></button>
        </div>

        <div class="ord-filters">
            <div class="search flex-grow-1">
                <i data-lucide="search"></i>
                <input type="text" id="rvSearch" placeholder="Rechercher par client, produit ou contenu…" autocomplete="off" aria-label="Rechercher un avis">
            </div>
            <select class="sel-x" id="ratingFilter" aria-label="Filtrer par note">
                <option value="">Toutes les notes</option>
                @for ($star = 5; $star >= 1; $star--)
                    <option value="{{ $star }}">{{ $star }} étoile{{ $star > 1 ? 's' : '' }}</option>
                @endfor
            </select>
        </div>

        <div class="rv-list" id="rvList">
            @forelse ($reviews as $review)
                @php
                    $isApproved = (bool) $review->is_approved;
                    $initials = $review->initial();
                @endphp
                <div class="rv-card"
                     data-status="{{ $isApproved ? 'Published' : 'Pending' }}"
                     data-rating="{{ $review->rating }}">
                    <div class="rv-top">
                        <div class="cust">
                            <span class="mini-av" style="background:#e0e7ff;color:#4338ca">{{ $initials }}</span>
                            <div>
                                <b>{{ $review->author_name }}</b>
                                <small class="d-block text-secondary">{{ $review->created_at->locale('fr')->translatedFormat('j M Y') }}</small>
                            </div>
                        </div>
                        <span class="badge-x {{ $isApproved ? 's-Delivered' : 's-Pending' }}">
                            {{ $isApproved ? 'Publié' : 'En attente' }}
                        </span>
                    </div>

                    <div class="rv-rating">
                        @for ($star = 1; $star <= 5; $star++)
                            <i data-lucide="star" class="{{ $star <= $review->rating ? 'star-on' : 'star-off' }}"></i>
                        @endfor
                        <span class="rv-product">
                            <span class="thumb sm" style="background:#eef2fd;color:#374151"><i data-lucide="package"></i></span>
                            {{ $review->product?->name ?? 'Produit supprimé' }}
                        </span>
                        @if ($review->is_verified_purchase)
                            <span class="badge-x s-Delivered">Achat vérifié</span>
                        @endif
                    </div>

                    @if ($review->title)
                        <b class="d-block mb-1">{{ $review->title }}</b>
                    @endif
                    <p class="rv-text">{{ $review->comment }}</p>

                    <div class="rv-actions">
                        @if ($isApproved)
                            <form method="POST" action="{{ route('admin.reviews.unapprove', $review) }}">
                                @csrf
                                @method('PATCH')
                                <button class="btn-soft sm-btn" type="submit"><i data-lucide="flag"></i>Dépublier</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.reviews.approve', $review) }}">
                                @csrf
                                @method('PATCH')
                                <button class="btn-soft sm-btn" type="submit"><i data-lucide="check"></i>Publier</button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}"
                              onsubmit="return confirm('Supprimer définitivement cet avis ?');">
                            @csrf
                            @method('DELETE')
                            <button class="btn-soft text-danger sm-btn" type="submit">
                                <i data-lucide="trash-2"></i>Supprimer
                            </button>
                        </form>

                        @if ($review->product)
                            <a class="btn-soft sm-btn" href="{{ route('products.show', $review->product) }}"
                               target="_blank" rel="noopener">
                                <i data-lucide="eye"></i>Voir le produit
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center text-secondary py-5">
                    <i data-lucide="star" style="width:32px;height:32px"></i>
                    <p class="mt-2 mb-0">Aucun avis ne correspond à ces filtres.</p>
                </div>
            @endforelse
        </div>

        <small class="text-secondary d-block mt-2" id="rvInfo">
            {{ $reviews->count() }} avis affiché{{ $reviews->count() > 1 ? 's' : '' }}
        </small>

        @include('admin.partials.pagination', ['paginator' => $reviews])
    </div>
@endsection
