@extends('admin.layout.app')

@section('title', 'Tableau de bord — '.$settings->displayName())

@section('content')
    @php
        $currency = $settings->currencySymbol();
        $money = fn ($value, int $decimals = 0) => number_format((float) $value, $decimals, ',', ' ').' '.$currency;
        $growthText = fn (?float $value) => $value === null
            ? '—'
            : ($value >= 0 ? '+' : '').number_format($value, 1, ',', ' ').' %';
        $growthClass = fn (?float $value) => $value === null ? '' : ($value >= 0 ? 'up' : 'down');
        $growthIcon = fn (?float $value) => $value === null ? 'minus' : ($value >= 0 ? 'trending-up' : 'trending-down');

        $statusMap = [
            'pending' => ['label' => 'En attente', 'badge' => 's-Pending'],
            'confirmed' => ['label' => 'Confirmée', 'badge' => 's-Processing'],
            'shipped' => ['label' => 'Expédiée', 'badge' => 's-Shipped'],
            'delivered' => ['label' => 'Livrée', 'badge' => 's-Delivered'],
            'cancelled' => ['label' => 'Annulée', 'badge' => 's-Cancelled'],
            'returned' => ['label' => 'Retournée', 'badge' => 's-Refunded'],
        ];

        $paymentFor = fn (string $status) => match ($status) {
            'delivered' => ['label' => 'Payé', 'badge' => 's-Paid'],
            'cancelled', 'returned' => ['label' => 'Remboursé', 'badge' => 's-Refunded'],
            default => ['label' => 'Non payé', 'badge' => 's-Unpaid'],
        };

        $chartPayload = collect($chartSeries)
            ->map(fn (array $series) => [
                'labels' => $series['labels'],
                'rev' => $series['revenue'],
                'ord' => $series['orders'],
            ]);
    @endphp

    <div class="page-head">
        <div>
            <h1>Bon retour, {{ auth()->user()?->name ?? 'Administrateur' }} !</h1>
            <p>Voici l’activité de votre boutique sur les {{ $rangeLabel }}.</p>
        </div>
        <div class="d-flex gap-2">
            <div class="dropdown">
                <button class="btn-soft" data-bs-toggle="dropdown">
                    <i data-lucide="calendar"></i>
                    <span>{{ $rangeLabel }}</span>
                    <i data-lucide="chevron-down"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @foreach ($ranges as $key => $option)
                        <li>
                            <a class="dropdown-item {{ $rangeKey === $key ? 'active' : '' }}"
                               href="{{ route('admin.dashboard', ['periode' => $key]) }}">
                                {{ $option['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <button class="btn-dark-x" data-bs-toggle="modal" data-bs-target="#reportModal">
                <i data-lucide="file-bar-chart"></i>Voir le rapport
            </button>
        </div>
    </div>

    <section class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="kpi k1">
                <div class="lbl">Chiffre d’affaires<span class="ico"><i data-lucide="wallet"></i></span></div>
                <div class="val">{{ $money($revenue) }}</div>
                <div class="foot">
                    <span class="chg {{ $growthClass($growth['revenue']) }}">
                        <i data-lucide="{{ $growthIcon($growth['revenue']) }}"></i>{{ $growthText($growth['revenue']) }}
                    </span>
                    <span>vs. {{ $money($previousRevenue) }} période précédente</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kpi k2">
                <div class="lbl">Commandes<span class="ico"><i data-lucide="shopping-bag"></i></span></div>
                <div class="val">{{ number_format($ordersCount, 0, ',', ' ') }}</div>
                <div class="foot">
                    <span class="chg {{ $growthClass($growth['orders']) }}">
                        <i data-lucide="{{ $growthIcon($growth['orders']) }}"></i>{{ $growthText($growth['orders']) }}
                    </span>
                    <span>vs. {{ number_format($previousOrdersCount, 0, ',', ' ') }} commandes</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kpi k3">
                <div class="lbl">Nouveaux clients<span class="ico"><i data-lucide="user-plus"></i></span></div>
                <div class="val">{{ number_format($customersCount, 0, ',', ' ') }}</div>
                <div class="foot">
                    <span class="chg {{ $growthClass($growth['customers']) }}">
                        <i data-lucide="{{ $growthIcon($growth['customers']) }}"></i>{{ $growthText($growth['customers']) }}
                    </span>
                    <span>vs. {{ number_format($previousCustomersCount, 0, ',', ' ') }} clients</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kpi k4">
                <div class="lbl">Panier moyen<span class="ico"><i data-lucide="receipt"></i></span></div>
                <div class="val">{{ $money($averageOrder, 2) }}</div>
                <div class="foot">
                    <span class="chg {{ $growthClass($growth['average']) }}">
                        <i data-lucide="{{ $growthIcon($growth['average']) }}"></i>{{ $growthText($growth['average']) }}
                    </span>
                    <span>{{ $averageOrder >= $previousAverageOrder ? '+' : '' }}{{ $money($averageOrder - $previousAverageOrder, 2) }} par commande</span>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3 mb-3">
        <div class="col-12">
            <div class="card-x">
                <div class="card-head flex-wrap">
                    <h2>Aperçu des ventes</h2>
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <div class="legend">
                            <span><i style="background:#4f46e5"></i>Chiffre d’affaires</span>
                            <span><i style="background:#c7d2fe"></i>Commandes</span>
                        </div>
                        <div class="seg" id="chartRange">
                            <button data-r="7 days" class="on">7 jours</button>
                            <button data-r="30 days">30 jours</button>
                            <button data-r="3 months">3 mois</button>
                            <button data-r="12 months">12 mois</button>
                        </div>
                    </div>
                </div>
                <div class="chart-wrap"><canvas id="salesChart"></canvas></div>
            </div>
        </div>
    </section>

    <section class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="card-x h-100">
                <div class="card-head">
                    <h2>Commandes récentes</h2>
                    <a href="{{ route('admin.orders.index') }}" class="link-x">Voir toutes les commandes</a>
                </div>
                <div class="table-responsive">
                    <table class="table-x">
                        <thead>
                            <tr>
                                <th>Commande</th>
                                <th>Client</th>
                                <th>Produit</th>
                                <th>Date</th>
                                <th>Montant</th>
                                <th>Paiement</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentOrders as $order)
                                @php
                                    $meta = $statusMap[$order->status] ?? $statusMap['pending'];
                                    $payment = $paymentFor($order->status);
                                    $initials = collect(preg_split('/\s+/', trim($order->customer_name)))
                                        ->filter()
                                        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                                        ->take(2)
                                        ->implode('');
                                    $orderImage = $order->product?->mainImage();
                                @endphp
                                <tr>
                                    <td><b>{{ $order->order_number }}</b></td>
                                    <td>
                                        <div class="cust">
                                            <span class="mini-av" style="background:#e0e7ff;color:#4338ca">{{ $initials }}</span>
                                            {{ $order->customer_name }}
                                        </div>
                                    </td>
                                    <td>
                                        <div class="cust">
                                            <span class="thumb" style="width:34px;height:34px;background:#eef2fd;color:#374151;overflow:hidden">
                                                @if ($orderImage)
                                                    <img src="{{ $orderImage->url() }}" alt="{{ $order->product_name }}"
                                                         style="width:100%;height:100%;object-fit:cover">
                                                @else
                                                    <i data-lucide="package"></i>
                                                @endif
                                            </span>
                                            {{ $order->product_name }}
                                        </div>
                                    </td>
                                    <td class="text-secondary">{{ $order->created_at->locale('fr')->translatedFormat('j M Y') }}</td>
                                    <td><b>{{ $money($order->total, 2) }}</b></td>
                                    <td class="text-secondary">Paiement à la livraison</td>
                                    <td><span class="badge-x {{ $meta['badge'] }}">{{ $meta['label'] }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-secondary py-4">
                                        <i data-lucide="shopping-bag" style="width:28px;height:28px"></i>
                                        <p class="mt-2 mb-0">Aucune commande pour le moment.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card-x h-100">
                <div class="card-head">
                    <h2>Meilleures ventes</h2>
                    <a href="{{ route('admin.products.index') }}" class="link-x">Voir tous les produits</a>
                </div>
                @forelse ($topProducts as $product)
                    @php
                        $topProduct = $topProductImages[$product->product_id] ?? null;
                        $topImage = $topProduct?->mainImage();
                    @endphp
                    <div class="row-item">
                        <span class="thumb" style="background:#eef2fd;color:#374151;overflow:hidden">
                            @if ($topImage)
                                <img src="{{ $topImage->url() }}" alt="{{ $product->product_name }}"
                                     style="width:100%;height:100%;object-fit:cover">
                            @else
                                <i data-lucide="package"></i>
                            @endif
                        </span>
                        <div class="meta">
                            <b>{{ $product->product_name }}</b>
                            <small>{{ number_format($product->total_quantity, 0, ',', ' ') }} vente{{ $product->total_quantity > 1 ? 's' : '' }}</small>
                        </div>
                        <div class="end">
                            <b>{{ $money($product->total_revenue) }}</b>
                            <small>sur la période</small>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-secondary py-4">
                        <i data-lucide="package" style="width:26px;height:26px"></i>
                        <p class="mt-2 mb-0">Aucune vente sur la période.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="row g-3">
        <div class="col-xl-5">
            <div class="card-x h-100">
                <div class="card-head">
                    <h2>Aperçu des clients</h2>
                    <span class="badge-x s-Delivered">{{ number_format($totalCustomers, 0, ',', ' ') }} client{{ $totalCustomers > 1 ? 's' : '' }}</span>
                </div>
                <div class="stat-grid">
                    <div class="stat"><small>Nouveaux clients</small><b>{{ number_format($newCustomers, 0, ',', ' ') }}</b></div>
                    <div class="stat"><small>Clients fidèles</small><b>{{ number_format($returningCustomers, 0, ',', ' ') }}</b></div>
                </div>
                <div class="d-flex justify-content-between">
                    <small class="text-secondary">Nouveaux vs. fidèles</small>
                    <small><b>{{ $newShare }} %</b> / {{ 100 - $newShare }} %</small>
                </div>
                <div class="split">
                    <i style="width:{{ $newShare }}%;background:#4f46e5"></i>
                    <i style="width:{{ 100 - $newShare }}%;background:#c7d2fe"></i>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <small class="text-secondary">Clients actifs (6 mois)</small>
                    <span class="chg {{ $growthClass($growth['customers']) }}">
                        <i data-lucide="{{ $growthIcon($growth['customers']) }}"></i>{{ $growthText($growth['customers']) }}
                    </span>
                </div>
                <div style="height:90px"><canvas id="growthChart"></canvas></div>
            </div>
        </div>

        <div class="col-xl-7">
            <div class="card-x h-100">
                <div class="card-head">
                    <h2>Produits en stock faible</h2>
                    <a href="{{ route('admin.products.index', ['statut' => 'faible']) }}" class="link-x">Gérer l’inventaire</a>
                </div>
                @forelse ($lowStock as $product)
                    @php
                        $threshold = max(1, (int) $product->low_stock_threshold);
                        $critical = $product->stock_quantity <= max(1, (int) floor($threshold / 2));
                        $barWidth = max(5, min(100, (int) round(($product->stock_quantity / $threshold) * 100)));
                        $lowStockImage = $product->mainImage();
                    @endphp
                    <div class="row-item">
                        <span class="thumb" style="background:#eef2fd;color:#374151;overflow:hidden">
                            @if ($lowStockImage)
                                <img src="{{ $lowStockImage->url() }}" alt="{{ $product->name }}"
                                     style="width:100%;height:100%;object-fit:cover">
                            @else
                                <i data-lucide="package"></i>
                            @endif
                        </span>
                        <div class="meta">
                            <b>{{ $product->name }}</b>
                            <small>SKU {{ $product->sku }}</small>
                        </div>
                        <div class="d-none d-sm-block">
                            <div class="bar"><i style="width:{{ $barWidth }}%;background:{{ $critical ? '#ef4444' : '#f59e0b' }}"></i></div>
                            <small class="text-secondary">{{ $product->stock_quantity }} / {{ $threshold }} unités</small>
                        </div>
                        <span class="badge-x {{ $critical ? 's-Critical' : 's-Low' }}">{{ $critical ? 'Critique' : 'Faible' }}</span>
                        <a class="btn-reorder" href="{{ route('admin.products.index', ['statut' => 'faible']) }}">Réapprovisionner</a>
                    </div>
                @empty
                    <div class="text-center text-secondary py-4">
                        <i data-lucide="package-check" style="width:26px;height:26px"></i>
                        <p class="mt-2 mb-0">Aucun produit en stock faible.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <script>
        window.AWANI_DASHBOARD = {
            currency: @json($currency),
            ranges: @json($chartPayload),
            growth: @json([
                'labels' => $growthChart->pluck('label'),
                'data' => $growthChart->pluck('value'),
            ]),
            report: @json($reportRows)
        };
    </script>
@endsection

@push('modals')
    <div class="modal fade" id="reportModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Rapport boutique — {{ $rangeLabel }}</h2>
                    <button class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="stat-grid mb-2">
                        @foreach ($reportRows as $row)
                            @php
                                $isUp = str_starts_with($row['change'], '+');
                                $isDown = str_starts_with($row['change'], '-');
                            @endphp
                            <div class="stat">
                                <small>{{ $row['label'] }}</small>
                                <b>{{ $row['value'] }}</b>
                                <span class="ms-note {{ $isUp ? 'up' : ($isDown ? 'down' : '') }}">{{ $row['change'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-secondary small mb-0">
                        Résumé pour la période « {{ $rangeLabel }} ». Téléchargez-le au format CSV,
                        ou consultez la page Comptabilité pour le détail des entrées et sorties.
                    </p>
                </div>
                <div class="modal-footer">
                    <a href="{{ route('admin.accounting.index') }}" class="btn-soft"><i data-lucide="chart-no-axes-combined"></i>Ouvrir la comptabilité</a>
                    <button class="btn-dark-x" id="downloadReport"><i data-lucide="download"></i>Télécharger le CSV</button>
                </div>
            </div>
        </div>
    </div>
@endpush
