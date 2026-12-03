<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Catégories du catalogue.
     */
    public function index(): View
    {
        $categories = Category::query()
            ->withCount('products')
            ->orderBy('position')
            ->orderBy('name')
            ->get();

        $stats = [
            'total' => $categories->count(),
            'active' => $categories->where('is_active', true)->count(),
            'categorized' => Product::query()->whereNotNull('category_id')->count(),
            'products' => Product::query()->count(),
        ];

        $topCategory = $categories->sortByDesc('products_count')->first();

        return view('admin.categories.index', compact('categories', 'stats', 'topCategory'));
    }
}
