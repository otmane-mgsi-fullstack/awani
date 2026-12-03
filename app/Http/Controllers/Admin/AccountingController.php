<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockPurchase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountingController extends Controller
{
    /**
     * Comptabilité : entrées, sorties, bilan et statistiques.
     */
    public function index(Request $request): View
    {
        $periods = ['3m' => 3, '6m' => 6, '12m' => 12];
        $periodKey = array_key_exists((string) $request->input('periode'), $periods)
            ? (string) $request->input('periode')
            : '6m';
        $months = $periods[$periodKey];

        $start = now()->startOfMonth()->subMonths($months - 1)->startOfDay();
        $end = now()->endOfDay();

        $ordersInPeriod = Order::query()
            ->whereNotIn('status', ['cancelled', 'returned'])
            ->whereBetween('created_at', [$start, $end]);

        $revenue = (float) (clone $ordersInPeriod)->sum('total');
        $orderCount = (clone $ordersInPeriod)->count();

        $purchasesInPeriod = StockPurchase::query()
            ->whereBetween('purchase_date', [$start, $end]);

        $expenses = (float) (clone $purchasesInPeriod)->sum(DB::raw('purchase_price * quantity'));
        $purchaseCount = (clone $purchasesInPeriod)->count();

        $margin = $revenue - $expenses;
        $marginRate = $revenue > 0 ? ($margin / $revenue) * 100 : 0.0;
        $averageOrder = $orderCount > 0 ? $revenue / $orderCount : 0.0;

        $series = collect(range($months - 1, 0))->map(function (int $index) {
            $month = now()->startOfMonth()->subMonths($index);
            $monthStart = $month->copy()->startOfMonth()->startOfDay();
            $monthEnd = $month->copy()->endOfMonth()->endOfDay();

            return [
                'label' => Carbon::parse($month)->locale('fr')->translatedFormat('M Y'),
                'revenue' => (float) Order::query()
                    ->whereNotIn('status', ['cancelled', 'returned'])
                    ->whereBetween('created_at', [$monthStart, $monthEnd])
                    ->sum('total'),
                'expenses' => (float) StockPurchase::query()
                    ->whereBetween('purchase_date', [$monthStart, $monthEnd])
                    ->sum(DB::raw('purchase_price * quantity')),
            ];
        })->values();

        $entries = (clone $ordersInPeriod)
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (Order $order) => [
                'date' => $order->created_at,
                'type' => 'entree',
                'label' => $order->product_name,
                'reference' => $order->order_number,
                'detail' => $order->customer_name,
                'amount' => (float) $order->total,
            ]);

        $exits = (clone $purchasesInPeriod)
            ->with('invoice')
            ->latest('purchase_date')
            ->limit(20)
            ->get()
            ->map(fn (StockPurchase $purchase) => [
                'date' => $purchase->purchase_date,
                'type' => 'sortie',
                'label' => $purchase->product_name,
                'reference' => $purchase->invoice?->invoice_number ?? 'Achat direct',
                'detail' => $purchase->invoice?->supplier,
                'amount' => (float) ($purchase->purchase_price * $purchase->quantity),
            ]);

        $movements = $entries
            ->concat($exits)
            ->sortByDesc(fn (array $movement) => $movement['date']->timestamp)
            ->take(18)
            ->values();

        $suppliers = Invoice::query()
            ->whereBetween('invoice_date', [$start, $end])
            ->with('purchases')
            ->get()
            ->groupBy(fn (Invoice $invoice) => $invoice->supplier ?: 'Sans fournisseur')
            ->map(function ($invoices, string $name) {
                return [
                    'name' => $name,
                    'total' => (float) $invoices->sum(
                        fn (Invoice $invoice) => $invoice->purchases->sum(
                            fn (StockPurchase $purchase) => $purchase->purchase_price * $purchase->quantity
                        )
                    ),
                    'count' => $invoices->count(),
                ];
            })
            ->sortByDesc('total')
            ->values();

        $maxSupplier = max(1.0, (float) $suppliers->max('total'));
        $suppliers = $suppliers->map(fn (array $supplier) => $supplier + [
            'percent' => (int) round(($supplier['total'] / $maxSupplier) * 100),
        ]);

        $topMargins = StockPurchase::query()
            ->whereBetween('purchase_date', [$start, $end])
            ->select(
                'product_name',
                DB::raw('SUM(profit) as total_profit'),
                DB::raw('SUM(quantity) as total_quantity')
            )
            ->groupBy('product_name')
            ->orderByDesc('total_profit')
            ->limit(5)
            ->get();

        $stockValue = (float) Product::query()->sum(
            DB::raw('stock_quantity * COALESCE(cost_price, price * 0.6)')
        );

        $periodLabel = match ($periodKey) {
            '3m' => '3 derniers mois',
            '12m' => '12 derniers mois',
            default => '6 derniers mois',
        };

        return view('admin.accounting.index', compact(
            'periodKey',
            'periodLabel',
            'revenue',
            'expenses',
            'margin',
            'marginRate',
            'averageOrder',
            'orderCount',
            'purchaseCount',
            'series',
            'movements',
            'suppliers',
            'topMargins',
            'stockValue'
        ));
    }
}
