@extends('admin.layout.app')

@section('title', 'Comptabilité — '.$settings->displayName())

@section('content')
    @php
        $currency = $settings->currencySymbol();
        $money = fn (float $value, int $decimals = 2) => number_format($value, $decimals, ',', ' ').' '.$currency;
        $isProfit = $margin >= 0;
        $totalFlow = max(1, $revenue + $expenses);
        $revenueShare = (int) round(($revenue / $totalFlow) * 100);
        $expenseShare = 100 - $revenueShare;
        $revenueShare = max(0, min(100, $revenueShare));
    @endphp

    <div class="page-head">
        <div>
            <h1>Comptabilité</h1>
            <p>Entrées, sorties et bilan sur les {{ $periodLabel }}.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <form method="GET" action="{{ route('admin.accounting.index') }}">
                <select class="sel-x" name="periode" aria-label="Période comptable" onchange="this.form.submit()">
                    <option value="3m" @selected($periodKey === '3m')>3 derniers mois</option>
                    <option value="6m" @selected($periodKey === '6m')>6 derniers mois</option>
                    <option value="12m" @selected($periodKey === '12m')>12 derniers mois</option>
                </select>
            </form>
            <button class="btn-soft" id="acctExport" type="button">
                <i data-lucide="download"></i>Exporter CSV
            </button>
        </div>
    </div>

    <section class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="kpi k1">
                <div class="lbl">Entrées<span class="ico"><i data-lucide="trending-up"></i></span></div>
                <div class="val">{{ $money($revenue, 0) }}</div>
                <div class="foot">
                    <span class="chg up"><i data-lucide="shopping-bag"></i>{{ $orderCount }}</span>
                    <span>commande{{ $orderCount > 1 ? 's' : '' }} encaissée{{ $orderCount > 1 ? 's' : '' }}</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kpi k4">
                <div class="lbl">Sorties<span class="ico"><i data-lucide="trending-down"></i></span></div>
                <div class="val">{{ $money($expenses, 0) }}</div>
                <div class="foot">
                    <span class="chg down"><i data-lucide="truck"></i>{{ $purchaseCount }}</span>
                    <span>achat{{ $purchaseCount > 1 ? 's' : '' }} de stock</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kpi k2">
                <div class="lbl">Résultat net<span class="ico"><i data-lucide="calculator"></i></span></div>
                <div class="val">{{ $money($margin, 0) }}</div>
                <div class="foot">
                    <span class="chg {{ $isProfit ? 'up' : 'down' }}">
                        <i data-lucide="{{ $isProfit ? 'trending-up' : 'trending-down' }}"></i>
                        {{ number_format($marginRate, 1, ',', ' ') }} %
                    </span>
                    <span>{{ $isProfit ? 'bénéfice' : 'déficit' }} sur la période</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kpi k3">
                <div class="lbl">Panier moyen<span class="ico"><i data-lucide="receipt"></i></span></div>
                <div class="val">{{ $money($averageOrder, 0) }}</div>
                <div class="foot">
                    <span class="chg up"><i data-lucide="wallet"></i>{{ $money($stockValue, 0) }}</span>
                    <span>de stock valorisé</span>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="card-x h-100">
                <div class="card-head flex-wrap">
                    <h2>Évolution des entrées et sorties</h2>
                    <div class="legend">
                        <span><i style="background:#10b981"></i>Entrées</span>
                        <span><i style="background:#ef4444"></i>Sorties</span>
                    </div>
                </div>
                <div class="chart-wrap"><canvas id="accountingChart"></canvas></div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card-x h-100">
                <div class="card-head">
                    <h2>Bilan simplifié</h2>
                    <span class="badge-x {{ $isProfit ? 's-Delivered' : 's-Critical' }}">
                        {{ $isProfit ? 'Bénéficiaire' : 'Déficitaire' }}
                    </span>
                </div>
                <div class="stat-grid">
                    <div class="stat"><small>Entrées</small><b>{{ $money($revenue, 0) }}</b></div>
                    <div class="stat"><small>Sorties</small><b>{{ $money($expenses, 0) }}</b></div>
                    <div class="stat"><small>Résultat net</small><b>{{ $money($margin, 0) }}</b></div>
                    <div class="stat"><small>Taux de marge</small><b>{{ number_format($marginRate, 1, ',', ' ') }} %</b></div>
                </div>
                <div class="d-flex justify-content-between mt-2">
                    <small class="text-secondary">Répartition des flux</small>
                    <small><b>{{ $revenueShare }} %</b> / {{ $expenseShare }} %</small>
                </div>
                <div class="split">
                    <i style="width:{{ $revenueShare }}%;background:#10b981"></i>
                    <i style="width:{{ $expenseShare }}%;background:#ef4444"></i>
                </div>
                <p class="text-secondary small mb-0 mt-2">
                    {{ $isProfit
                        ? 'Les encaissements couvrent les achats de stock sur la période sélectionnée.'
                        : 'Les achats de stock dépassent les encaissements sur la période sélectionnée.' }}
                </p>
            </div>
        </div>
    </section>

    <section class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="card-x h-100">
                <div class="card-head flex-wrap">
                    <h2>Derniers mouvements</h2>
                    <div class="tabs" id="acctTabs">
                        <button class="on" data-acct="all">Tous</button>
                        <button data-acct="entree">Entrées</button>
                        <button data-acct="sortie">Sorties</button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table-x" id="acctTable">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Libellé</th>
                                <th>Référence</th>
                                <th class="text-end">Montant</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($movements as $movement)
                                <tr data-type="{{ $movement['type'] }}">
                                    <td class="text-secondary">
                                        {{ $movement['date']->locale('fr')->translatedFormat('j M Y') }}
                                    </td>
                                    <td>
                                        <span class="badge-x {{ $movement['type'] === 'entree' ? 's-Delivered' : 's-Critical' }}">
                                            {{ $movement['type'] === 'entree' ? 'Entrée' : 'Sortie' }}
                                        </span>
                                    </td>
                                    <td>
                                        <b>{{ $movement['label'] }}</b>
                                        @if ($movement['detail'])
                                            <small class="d-block text-secondary">{{ $movement['detail'] }}</small>
                                        @endif
                                    </td>
                                    <td class="text-secondary">{{ $movement['reference'] }}</td>
                                    <td class="text-end">
                                        <b class="{{ $movement['type'] === 'entree' ? 'text-success' : 'text-danger' }}">
                                            {{ $movement['type'] === 'entree' ? '+' : '−' }}{{ $money($movement['amount']) }}
                                        </b>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-secondary py-5">
                                        <i data-lucide="receipt" style="width:32px;height:32px"></i>
                                        <p class="mt-2 mb-0">Aucun mouvement sur cette période.</p>
                                        <small>Les commandes et achats de stock apparaîtront ici automatiquement.</small>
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
                    <h2>Dépenses par fournisseur</h2>
                </div>
                @forelse ($suppliers as $supplier)
                    <div class="row-item">
                        <span class="thumb" style="background:#fee2e2;color:#b91c1c">
                            <i data-lucide="truck"></i>
                        </span>
                        <div class="meta">
                            <b>{{ $supplier['name'] }}</b>
                            <small>{{ $supplier['count'] }} facture{{ $supplier['count'] > 1 ? 's' : '' }}</small>
                            <div class="bar mt-1"><i style="width:{{ $supplier['percent'] }}%;background:#ef4444"></i></div>
                        </div>
                        <div class="end">
                            <b>{{ $money($supplier['total'], 0) }}</b>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-secondary py-4">
                        <i data-lucide="truck" style="width:28px;height:28px"></i>
                        <p class="mt-2 mb-0">Aucune facture fournisseur sur la période.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="row g-3">
        <div class="col-xl-7">
            <div class="card-x h-100">
                <div class="card-head">
                    <h2>Meilleures marges</h2>
                    <a href="{{ route('admin.products.index') }}" class="link-x">Voir le catalogue</a>
                </div>
                @forelse ($topMargins as $marginRow)
                    <div class="row-item">
                        <span class="thumb" style="background:#ecf6ef;color:#047857">
                            <i data-lucide="package"></i>
                        </span>
                        <div class="meta">
                            <b>{{ $marginRow->product_name }}</b>
                            <small>{{ $marginRow->total_quantity }} unité{{ $marginRow->total_quantity > 1 ? 's' : '' }} achetée{{ $marginRow->total_quantity > 1 ? 's' : '' }}</small>
                        </div>
                        <div class="end">
                            <b class="text-success">+{{ $money((float) $marginRow->total_profit, 0) }}</b>
                            <small>marge potentielle</small>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-secondary py-4">
                        <i data-lucide="trending-up" style="width:28px;height:28px"></i>
                        <p class="mt-2 mb-0">Aucun achat de stock enregistré sur la période.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card-x h-100">
                <div class="card-head">
                    <h2>Valeur du stock</h2>
                    <span class="badge-x s-Delivered">{{ $money($stockValue, 0) }}</span>
                </div>
                <div class="stat-grid">
                    <div class="stat"><small>Commandes encaissées</small><b>{{ number_format($orderCount, 0, ',', ' ') }}</b></div>
                    <div class="stat"><small>Achats de stock</small><b>{{ number_format($purchaseCount, 0, ',', ' ') }}</b></div>
                    <div class="stat"><small>Panier moyen</small><b>{{ $money($averageOrder, 0) }}</b></div>
                    <div class="stat"><small>Marge moyenne / commande</small><b>{{ $money($orderCount > 0 ? $margin / $orderCount : $margin, 0) }}</b></div>
                </div>
                <p class="text-secondary small mb-0 mt-2">
                    La valeur du stock est estimée à partir du prix d’achat renseigné sur chaque produit
                    (ou de 60 % du prix de vente à défaut).
                </p>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var series = @json($series);
        var currency = @json($settings->currencySymbol());
        var chartCanvas = document.getElementById('accountingChart');

        if (chartCanvas && typeof Chart !== 'undefined') {
            var existing = Chart.getChart(chartCanvas);
            if (existing) {
                existing.destroy();
            }

            new Chart(chartCanvas, {
                type: 'bar',
                data: {
                    labels: series.map(function (item) { return item.label; }),
                    datasets: [
                        {
                            label: 'Entrées',
                            data: series.map(function (item) { return item.revenue; }),
                            backgroundColor: '#10b981',
                            borderRadius: 6,
                            maxBarThickness: 26
                        },
                        {
                            label: 'Sorties',
                            data: series.map(function (item) { return item.expenses; }),
                            backgroundColor: '#ef4444',
                            borderRadius: 6,
                            maxBarThickness: 26
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    var value = new Intl.NumberFormat('fr-FR', {
                                        minimumFractionDigits: 0,
                                        maximumFractionDigits: 0
                                    }).format(context.parsed.y || 0);
                                    return context.dataset.label + ' : ' + value + ' ' + currency;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: '#94a3b8', font: { size: 11 } }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(148, 163, 184, .18)' },
                            ticks: {
                                color: '#94a3b8',
                                font: { size: 11 },
                                callback: function (value) {
                                    return new Intl.NumberFormat('fr-FR', { notation: 'compact' }).format(value) + ' ' + currency;
                                }
                            }
                        }
                    }
                }
            });
        }

        var tabs = document.getElementById('acctTabs');
        if (tabs) {
            tabs.addEventListener('click', function (event) {
                var button = event.target.closest('button[data-acct]');
                if (!button) {
                    return;
                }

                tabs.querySelectorAll('button').forEach(function (item) {
                    item.classList.remove('on');
                });
                button.classList.add('on');

                var type = button.dataset.acct;
                document.querySelectorAll('#acctTable tbody tr[data-type]').forEach(function (row) {
                    row.classList.toggle('d-none', type !== 'all' && row.dataset.type !== type);
                });
            });
        }

        var exportButton = document.getElementById('acctExport');
        if (exportButton) {
            exportButton.addEventListener('click', function () {
                var lines = ['Type,Date,Libellé,Référence,Tiers,Montant (' + currency + ')'];
                document.querySelectorAll('#acctTable tbody tr[data-type]').forEach(function (row) {
                    if (row.classList.contains('d-none')) {
                        return;
                    }

                    var cells = row.querySelectorAll('td');
                    if (cells.length < 5) {
                        return;
                    }

                    var label = cells[2].querySelector('b') ? cells[2].querySelector('b').textContent.trim() : cells[2].textContent.trim();
                    var detail = cells[2].querySelector('small') ? cells[2].querySelector('small').textContent.trim() : '';
                    var amount = cells[4].textContent.replace(/[^0-9,.-]/g, '').replace(/\s/g, '').replace(',', '.');
                    var type = row.dataset.type === 'entree' ? 'Entrée' : 'Sortie';

                    lines.push([type, cells[0].textContent.trim(), label, cells[3].textContent.trim(), detail, amount].join(','));
                });

                var blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
                var link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = 'comptabilite-awani.csv';
                link.click();

                if (typeof window.showToast === 'function') {
                    window.showToast('Comptabilité exportée vers comptabilite-awani.csv');
                }
            });
        }
    });
</script>
@endpush
