<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tableau de bord : indicateurs, graphiques et activité récente.
     */
    public function index(Request $request): View
    {
        $ranges = [
            '7j' => [
                'label' => '7 derniers jours',
                'start' => now()->subDays(6)->startOfDay(),
                'key' => '7 days',
            ],
            '30j' => [
                'label' => '30 derniers jours',
                'start' => now()->subDays(29)->startOfDay(),
                'key' => '30 days',
            ],
            '3m' => [
                'label' => '3 derniers mois',
                'start' => now()->subMonths(2)->startOfMonth(),
                'key' => '3 months',
            ],
            '12m' => [
                'label' => '12 derniers mois',
                'start' => now()->subMonths(11)->startOfMonth(),
                'key' => '12 months',
            ],
        ];

        $rangeKey = array_key_exists((string) $request->query('periode'), $ranges)
            ? (string) $request->query('periode')
            : '30j';

        $range = $ranges[$rangeKey];
        $start = $range['start'];
        $end = now()->endOfDay();

        $periodDays = max(1, (int) round($start->diffInDays($end)) + 1);
        $previousStart = $start->copy()->subDays($periodDays)->startOfDay();
        $previousEnd = $start->copy()->subSecond();

        $revenue = $this->revenueBetween($start, $end);
        $previousRevenue = $this->revenueBetween($previousStart, $previousEnd);
        $ordersCount = $this->ordersBetween($start, $end)->count();
        $previousOrdersCount = $this->ordersBetween($previousStart, $previousEnd)->count();

        $customersCount = $this->ordersBetween($start, $end)
            ->distinct()
            ->count('customer_phone');
        $previousCustomersCount = $this->ordersBetween($previousStart, $previousEnd)
            ->distinct()
            ->count('customer_phone');

        $averageOrder = $ordersCount > 0 ? $revenue / $ordersCount : 0.0;
        $previousAverageOrder = $previousOrdersCount > 0 ? $previousRevenue / $previousOrdersCount : 0.0;

        $growth = [
            'revenue' => $this->growth($revenue, $previousRevenue),
            'orders' => $this->growth($ordersCount, $previousOrdersCount),
            'customers' => $this->growth($customersCount, $previousCustomersCount),
            'average' => $this->growth($averageOrder, $previousAverageOrder),
        ];

        $recentOrders = Order::query()->with('product.images')->latest()->limit(6)->get();

        $topProducts = Order::query()
            ->whereBetween('created_at', [$start, $end])
            ->whereNotIn('status', ['cancelled', 'returned'])
            ->whereNotNull('product_id')
            ->select(
                'product_id',
                'product_name',
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('SUM(total) as total_revenue')
            )
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get();

        $topProductImages = Product::query()
            ->whereIn('id', $topProducts->pluck('product_id')->filter())
            ->with('images')
            ->get()
            ->keyBy('id');

        $lowStock = Product::query()
            ->with('images')
            ->where('is_active', true)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->orderBy('stock_quantity')
            ->limit(4)
            ->get();

        $totalCustomers = Order::query()->distinct()->count('customer_phone');
        $returningCustomers = Order::query()
            ->select('customer_phone')
            ->groupBy('customer_phone')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->count();
        $newCustomers = max(0, $totalCustomers - $returningCustomers);
        $newShare = $totalCustomers > 0 ? (int) round(($newCustomers / $totalCustomers) * 100) : 0;

        $growthChart = collect(range(5, 0))->map(function (int $index) {
            $month = now()->startOfMonth()->subMonths($index);

            return [
                'label' => ucfirst($month->locale('fr')->translatedFormat('M')),
                'value' => (int) Order::query()
                    ->whereBetween('created_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                    ->distinct()
                    ->count('customer_phone'),
            ];
        })->values();

        $currency = $this->currencySymbol();
        $money = fn (float $value, int $decimals = 0) => number_format($value, $decimals, ',', ' ').' '.$currency;

        $reportRows = [
            [
                'label' => 'Chiffre d’affaires',
                'value' => $money($revenue),
                'change' => $this->growthLabel($growth['revenue']),
            ],
            [
                'label' => 'Commandes',
                'value' => number_format($ordersCount, 0, ',', ' '),
                'change' => $this->growthLabel($growth['orders']),
            ],
            [
                'label' => 'Nouveaux clients',
                'value' => number_format($customersCount, 0, ',', ' '),
                'change' => $this->growthLabel($growth['customers']),
            ],
            [
                'label' => 'Panier moyen',
                'value' => $money($averageOrder, 2),
                'change' => $this->growthLabel($growth['average']),
            ],
        ];

        return view('admin.index', [
            'rangeKey' => $rangeKey,
            'rangeLabel' => $range['label'],
            'ranges' => $ranges,
            'revenue' => $revenue,
            'ordersCount' => $ordersCount,
            'customersCount' => $customersCount,
            'averageOrder' => $averageOrder,
            'previousRevenue' => $previousRevenue,
            'previousOrdersCount' => $previousOrdersCount,
            'previousCustomersCount' => $previousCustomersCount,
            'previousAverageOrder' => $previousAverageOrder,
            'growth' => $growth,
            'recentOrders' => $recentOrders,
            'topProducts' => $topProducts,
            'topProductImages' => $topProductImages,
            'lowStock' => $lowStock,
            'totalCustomers' => $totalCustomers,
            'newCustomers' => $newCustomers,
            'returningCustomers' => $returningCustomers,
            'newShare' => $newShare,
            'growthChart' => $growthChart,
            'chartSeries' => [
                '7 days' => $this->dailySeries(7),
                '30 days' => $this->weeklySeries(),
                '3 months' => $this->monthlySeries(3),
                '12 months' => $this->monthlySeries(12),
            ],
            'reportRows' => $reportRows,
        ]);
    }

    /**
     * Commandes prises en compte dans le chiffre d'affaires.
     */
    private function ordersBetween(Carbon $start, Carbon $end)
    {
        return Order::query()
            ->whereBetween('created_at', [$start, $end])
            ->whereNotIn('status', ['cancelled', 'returned']);
    }

    private function revenueBetween(Carbon $start, Carbon $end): float
    {
        return (float) $this->ordersBetween($start, $end)->sum('total');
    }

    /**
     * Variation en pourcentage, ou null si la période précédente est vide.
     */
    private function growth(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }

        return (($current - $previous) / $previous) * 100;
    }

    private function growthLabel(?float $growth): string
    {
        if ($growth === null) {
            return 'Nouvelle période';
        }

        return ($growth >= 0 ? '+' : '').number_format($growth, 1, ',', ' ').' %';
    }

    private function dailySeries(int $days): array
    {
        $labels = [];
        $revenue = [];
        $orders = [];

        foreach (range($days - 1, 0) as $index) {
            $day = now()->subDays($index)->startOfDay();
            $dayEnd = $day->copy()->endOfDay();

            $labels[] = ucfirst($day->locale('fr')->translatedFormat('D'));
            $revenue[] = $this->revenueBetween($day, $dayEnd);
            $orders[] = $this->ordersBetween($day, $dayEnd)->count();
        }

        return compact('labels', 'revenue', 'orders');
    }

    private function weeklySeries(): array
    {
        $labels = [];
        $revenue = [];
        $orders = [];
        $cursor = now()->subDays(29)->startOfDay();
        $end = now()->endOfDay();
        $week = 1;

        while ($cursor->lessThanOrEqualTo($end)) {
            $weekStart = $cursor->copy();
            $weekEnd = $cursor->copy()->addDays(6)->endOfDay();

            if ($weekEnd->greaterThan($end)) {
                $weekEnd = $end->copy();
            }

            $labels[] = 'S'.$week;
            $revenue[] = $this->revenueBetween($weekStart, $weekEnd);
            $orders[] = $this->ordersBetween($weekStart, $weekEnd)->count();

            $cursor->addDays(7);
            $week++;
        }

        return compact('labels', 'revenue', 'orders');
    }

    private function monthlySeries(int $months): array
    {
        $labels = [];
        $revenue = [];
        $orders = [];

        foreach (range($months - 1, 0) as $index) {
            $month = now()->startOfMonth()->subMonths($index);

            $labels[] = ucfirst($month->locale('fr')->translatedFormat('M'));
            $revenue[] = $this->revenueBetween($month->copy()->startOfMonth(), $month->copy()->endOfMonth());
            $orders[] = $this->ordersBetween($month->copy()->startOfMonth(), $month->copy()->endOfMonth())->count();
        }

        return compact('labels', 'revenue', 'orders');
    }

    private function currencySymbol(): string
    {
        return \App\Models\Setting::current()->currencySymbol();
    }
}
