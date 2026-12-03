@extends('admin.layout.app')

@section('title', 'Commandes — '.$settings->displayName())

@section('content')
    @php
        $statusMap = [
            'pending' => ['label' => 'En attente', 'badge' => 's-Pending', 'data' => 'Pending'],
            'confirmed' => ['label' => 'Confirmée', 'badge' => 's-Processing', 'data' => 'Processing'],
            'shipped' => ['label' => 'Expédiée', 'badge' => 's-Shipped', 'data' => 'Shipped'],
            'delivered' => ['label' => 'Livrée', 'badge' => 's-Delivered', 'data' => 'Delivered'],
            'cancelled' => ['label' => 'Annulée', 'badge' => 's-Cancelled', 'data' => 'Cancelled'],
            'returned' => ['label' => 'Retournée', 'badge' => 's-Refunded', 'data' => 'Returned'],
        ];

        $paymentFor = function (string $status): array {
            return match ($status) {
                'delivered' => ['label' => 'Payé', 'badge' => 's-Paid'],
                'cancelled', 'returned' => ['label' => 'Remboursé', 'badge' => 's-Refunded'],
                default => ['label' => 'Non payé', 'badge' => 's-Unpaid'],
            };
        };

        $tabCounts = [
            'Pending' => $stats['pending'],
            'Processing' => $stats['confirmed'],
            'Shipped' => $stats['shipped'],
            'Delivered' => $stats['delivered'],
            'Cancelled' => $stats['cancelled'],
            'Returned' => $stats['returned'],
        ];
    @endphp

    <div class="page-head">
        <div>
            <h1>Commandes</h1>
            <p>Suivez, préparez et gérez chaque commande depuis un seul écran.</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn-soft" id="exportBtn" type="button">
                <i data-lucide="download"></i>Exporter CSV
            </button>
            <a class="btn-dark-x" href="{{ route('home') }}" target="_blank" rel="noopener">
                <i data-lucide="globe"></i>Voir la boutique
            </a>
        </div>
    </div>

    <section class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#eef2fd"><i data-lucide="shopping-bag"></i></span>
                <div>
                    <small>Total commandes</small>
                    <b>{{ number_format($stats['total'], 0, ',', ' ') }}</b>
                    <span class="ms-note">Toutes périodes</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#fdf3ea"><i data-lucide="package-open"></i></span>
                <div>
                    <small>À traiter</small>
                    <b>{{ number_format($stats['pending'] + $stats['confirmed'], 0, ',', ' ') }}</b>
                    <span class="ms-note">En attente ou confirmées</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#ecf6ef"><i data-lucide="badge-check"></i></span>
                <div>
                    <small>Commandes livrées</small>
                    <b>{{ number_format($stats['delivered'], 0, ',', ' ') }}</b>
                    <span class="ms-note up">{{ $stats['total'] > 0 ? round(($stats['delivered'] / $stats['total']) * 100) : 0 }} % du total</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card-x ms-card">
                <span class="ico" style="background:#fee2e2"><i data-lucide="circle-x"></i></span>
                <div>
                    <small>Annulées / retournées</small>
                    <b>{{ number_format($stats['cancelled'] + $stats['returned'], 0, ',', ' ') }}</b>
                    <span class="ms-note down">À surveiller</span>
                </div>
            </div>
        </div>
    </section>

    <div class="card-x">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="d-flex gap-2 flex-wrap align-items-center mb-3">
            <div class="search flex-grow-1" style="min-width:220px">
                <i data-lucide="search"></i>
                <input type="search" name="q" value="{{ $q }}" placeholder="N° de commande, client, téléphone ou produit…" aria-label="Rechercher une commande">
            </div>
            <select class="sel-x" name="statut" aria-label="Filtrer par statut" onchange="this.form.submit()">
                <option value="">Tous les statuts</option>
                @foreach ($statusMap as $value => $meta)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $meta['label'] }}</option>
                @endforeach
            </select>
            <select class="sel-x" name="tri" aria-label="Trier les commandes" onchange="this.form.submit()">
                <option value="recent" @selected($sort === 'recent')>Plus récentes</option>
                <option value="ancien" @selected($sort === 'ancien')>Plus anciennes</option>
                <option value="total_desc" @selected($sort === 'total_desc')>Montant décroissant</option>
                <option value="total_asc" @selected($sort === 'total_asc')>Montant croissant</option>
            </select>
            <button class="btn-soft" type="submit"><i data-lucide="search"></i>Filtrer</button>
        </form>

        <div class="tabs" id="tabs">
            <button class="on" data-t="all">Toutes<em>{{ $stats['total'] }}</em></button>
            <button data-t="Pending">En attente<em>{{ $tabCounts['Pending'] }}</em></button>
            <button data-t="Processing">Confirmées<em>{{ $tabCounts['Processing'] }}</em></button>
            <button data-t="Shipped">Expédiées<em>{{ $tabCounts['Shipped'] }}</em></button>
            <button data-t="Delivered">Livrées<em>{{ $tabCounts['Delivered'] }}</em></button>
            <button data-t="Cancelled">Annulées<em>{{ $tabCounts['Cancelled'] }}</em></button>
            <button data-t="Returned">Retournées<em>{{ $tabCounts['Returned'] }}</em></button>
        </div>

        <div class="ord-filters">
            <select class="sel-x" id="payFilter" aria-label="Filtrer par paiement">
                <option value="">Tous les paiements</option>
                <option value="Payé">Payé</option>
                <option value="Non payé">Non payé</option>
                <option value="Remboursé">Remboursé</option>
            </select>
            <select class="sel-x" id="sortFilter" aria-label="Trier par montant ou date">
                <option value="new">Plus récentes</option>
                <option value="old">Plus anciennes</option>
                <option value="high">Montant : décroissant</option>
                <option value="low">Montant : croissant</option>
            </select>
        </div>

        <div class="bulk-bar" id="bulkBar">
            <b><span id="bulkCount">0</span> sélectionnée(s)</b>
            <button class="btn-soft" data-bulk="ship"><i data-lucide="truck"></i>Marquer expédiée</button>
            <button class="btn-soft text-danger" data-bulk="cancel"><i data-lucide="circle-x"></i>Annuler</button>
            <button class="btn-soft" data-bulk="clear">Effacer la sélection</button>
        </div>

        <div class="table-responsive">
            <table class="table-x" id="ordersTable">
                <thead>
                    <tr>
                        <th style="width:36px"><input type="checkbox" id="selectAll" aria-label="Sélectionner toutes les commandes"></th>
                        <th>Commande</th>
                        <th>Client</th>
                        <th>Article</th>
                        <th>Total</th>
                        <th>Paiement</th>
                        <th>Statut</th>
                        <th><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        @php
                            $meta = $statusMap[$order->status] ?? $statusMap['pending'];
                            $payment = $paymentFor($order->status);
                            $initials = collect(preg_split('/\s+/', trim($order->customer_name)))
                                ->filter()
                                ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                                ->take(2)
                                ->implode('');
                        @endphp
                        <tr data-status="{{ $meta['data'] }}"
                            data-payment="{{ $payment['label'] }}"
                            data-total="{{ $order->total }}"
                            data-date="{{ $order->created_at->format('Y-m-d H:i:s') }}">
                            <td><input type="checkbox" class="rowChk" aria-label="Sélectionner la commande {{ $order->order_number }}"></td>
                            <td>
                                <a href="#order-{{ $order->id }}" class="oid" data-bs-toggle="offcanvas">{{ $order->order_number }}</a>
                                <small class="d-block text-secondary">{{ $order->created_at->locale('fr')->translatedFormat('j M Y, H:i') }}</small>
                            </td>
                            <td>
                                <div class="cust">
                                    <span class="mini-av" style="background:#e0e7ff;color:#4338ca">{{ $initials }}</span>
                                    <div>
                                        <b>{{ $order->customer_name }}</b>
                                        <small class="d-block text-secondary">{{ $order->customer_phone }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                {{ $order->quantity }} article{{ $order->quantity > 1 ? 's' : '' }}
                                <small class="d-block text-secondary">{{ $order->product_name }}</small>
                            </td>
                            <td><b>{{ number_format($order->total, 2, ',', ' ') }} {{ $settings->currencySymbol() }}</b></td>
                            <td>
                                <span class="badge-x {{ $payment['badge'] }}">{{ $payment['label'] }}</span>
                                <small class="d-block text-secondary">Paiement à la livraison</small>
                            </td>
                            <td><span class="badge-x {{ $meta['badge'] }}">{{ $meta['label'] }}</span></td>
                            <td class="text-end">
                                <a class="icon-btn sm" href="#order-{{ $order->id }}" data-bs-toggle="offcanvas" title="Voir la commande">
                                    <i data-lucide="eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-secondary py-5">
                                <i data-lucide="shopping-bag" style="width:32px;height:32px"></i>
                                <p class="mt-2 mb-0">Aucune commande ne correspond à ces filtres pour le moment.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('admin.partials.pagination', ['paginator' => $orders])
    </div>
@endsection

@push('modals')
    @foreach ($orders as $order)
        @php
            $meta = $statusMap[$order->status] ?? $statusMap['pending'];
            $payment = $paymentFor($order->status);
        @endphp
        <div class="offcanvas offcanvas-end od" id="order-{{ $order->id }}" tabindex="-1">
            <div class="od-body h-100">
                <div class="od-head">
                    <div>
                        <h5 class="mb-1">Commande {{ $order->order_number }}</h5>
                        <small class="text-secondary">{{ $order->created_at->locale('fr')->translatedFormat('j M Y à H:i') }}</small>
                    </div>
                    <button class="icon-btn sm" data-bs-dismiss="offcanvas" aria-label="Fermer"><i data-lucide="x"></i></button>
                </div>
                <div class="flex-grow-1 overflow-auto">
                    <div class="od-sec d-flex gap-2">
                        <span class="badge-x {{ $meta['badge'] }}">{{ $meta['label'] }}</span>
                        <span class="badge-x {{ $payment['badge'] }}">{{ $payment['label'] }}</span>
                    </div>
                    <div class="od-sec">
                        <h6>Article</h6>
                        <div class="row-item">
                            <span class="thumb" style="background:var(--hover)"><i data-lucide="package"></i></span>
                            <div class="meta">
                                <b>{{ $order->product_name }}</b>
                                <small>{{ $order->quantity }} × {{ number_format($order->unit_price, 2, ',', ' ') }} {{ $settings->currencySymbol() }}</small>
                            </div>
                            <b>{{ number_format($order->total, 2, ',', ' ') }} {{ $settings->currencySymbol() }}</b>
                        </div>
                    </div>
                    <div class="od-sec">
                        <h6>Récapitulatif</h6>
                        <div class="sum"><span>Sous-total</span><span>{{ number_format($order->total, 2, ',', ' ') }} {{ $settings->currencySymbol() }}</span></div>
                        <div class="sum"><span>Livraison</span><span>Offerte</span></div>
                        <div class="sum"><span>Paiement</span><span>À la livraison</span></div>
                        <div class="sum t"><span>Total</span><span>{{ number_format($order->total, 2, ',', ' ') }} {{ $settings->currencySymbol() }}</span></div>
                    </div>
                    <div class="od-sec">
                        <h6>Client</h6>
                        <div class="cust mb-3">
                            <span class="mini-av" style="background:#e0e7ff;color:#4338ca">
                                {{ mb_strtoupper(mb_substr($order->customer_name, 0, 1)) }}
                            </span>
                            <div>
                                <b>{{ $order->customer_name }}</b>
                                <small class="d-block text-secondary">{{ $order->customer_phone }}</small>
                                @if ($order->customer_email)
                                    <small class="d-block text-secondary">{{ $order->customer_email }}</small>
                                @endif
                            </div>
                        </div>
                        <small class="text-secondary d-block">Adresse de livraison</small>
                        {{ $order->address }}, {{ $order->city }}
                    </div>
                    @if ($order->notes)
                        <div class="od-sec">
                            <h6>Note du client</h6>
                            <p class="text-secondary small mb-0">{{ $order->notes }}</p>
                        </div>
                    @endif
                </div>
                <div class="od-foot">
                    <button class="btn-soft" type="button" data-mark-ship="{{ $order->id }}">
                        <i data-lucide="truck"></i>Marquer expédiée
                    </button>
                    <button class="btn-soft text-danger" type="button" data-mark-cancel="{{ $order->id }}">
                        <i data-lucide="circle-x"></i>Annuler
                    </button>
                </div>
            </div>
        </div>
    @endforeach
@endpush
