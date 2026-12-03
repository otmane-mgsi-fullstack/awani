<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Liste des produits avec filtres catégorie / recherche.
     */
    public function index(Request $request): View
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->withCount('products')
            ->orderBy('position')
            ->orderBy('name')
            ->get();

        $products = Product::query()
            ->active()
            ->with(['images', 'brand', 'category'])
            ->when($request->filled('category'), function ($query) use ($request) {
                $slug = (string) $request->input('category');
                $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $search = (string) $request->input('q');
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('front.products.index', compact('categories', 'products'));
    }

    /**
     * Fiche produit.
     */
    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load([
            'images',
            'brand',
            'category',
            'approvedReviews' => fn ($q) => $q->latest(),
        ]);

        $related = Product::query()
            ->active()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->with(['images', 'brand', 'category'])
            ->latest()
            ->limit(4)
            ->get();

        return view('front.products.show', compact('product', 'related'));
    }
}
