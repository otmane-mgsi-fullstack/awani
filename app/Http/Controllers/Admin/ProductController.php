<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Catalogue : liste, filtres et état du stock.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q'));
        $category = (string) $request->input('categorie');
        $brand = (string) $request->input('marque');
        $status = (string) $request->input('statut');
        $sort = (string) $request->input('tri', 'recent');

        $products = Product::query()
            ->with(['category', 'brand'])
            ->withSum('orders as sales_count', 'quantity')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', '%'.$q.'%')
                        ->orWhere('sku', 'like', '%'.$q.'%');
                });
            })
            ->when($category !== '', fn ($query) => $query->whereHas(
                'category',
                fn ($categoryQuery) => $categoryQuery->where('slug', $category)
            ))
            ->when($brand !== '', fn ($query) => $query->whereHas(
                'brand',
                fn ($brandQuery) => $brandQuery->where('slug', $brand)
            ))
            ->when($status === 'actifs', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactifs', fn ($query) => $query->where('is_active', false))
            ->when($status === 'faible', fn ($query) => $query
                ->where('stock_quantity', '>', 0)
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold'))
            ->when($status === 'rupture', fn ($query) => $query->where('stock_quantity', '<=', 0));

        $products = match ($sort) {
            'prix_asc' => $products->orderBy('price'),
            'prix_desc' => $products->orderByDesc('price'),
            'stock_asc' => $products->orderBy('stock_quantity'),
            'nom' => $products->orderBy('name'),
            default => $products->latest(),
        };

        $products = $products->paginate(12)->withQueryString();

        $stats = [
            'total' => Product::query()->count(),
            'active' => Product::query()->where('is_active', true)->count(),
            'low' => Product::query()
                ->where('stock_quantity', '>', 0)
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                ->count(),
            'out' => Product::query()->where('stock_quantity', '<=', 0)->count(),
        ];

        $categories = Category::query()->orderBy('position')->orderBy('name')->get();
        $brands = Brand::query()->orderBy('name')->get();

        return view('admin.products.index', compact(
            'products', 'stats', 'categories', 'brands', 'q', 'category', 'brand', 'status', 'sort'
        ));
    }
}
