<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Page d'accueil : assemble les sections vitrine.
     */
    public function index(): View
    {
        // Catégories actives avec le nombre de produits (pas de N+1).
        $categories = Category::query()
            ->where('is_active', true)
            ->withCount('products')
            ->orderBy('position')
            ->orderBy('name')
            ->get();

        // Sélection "top produits".
        $topProducts = Product::query()
            ->active()
            ->where('is_featured', true)
            ->with(['images', 'brand', 'category'])
            ->latest()
            ->limit(8)
            ->get();

        // Promotions triées par pourcentage de remise décroissant.
        $promoProducts = Product::query()
            ->active()
            ->onSale()
            ->with(['images', 'brand', 'category'])
            ->orderByRaw('((compare_price - price) / compare_price) DESC')
            ->limit(8)
            ->get();

        // Nouveautés / tous les produits.
        $latestProducts = Product::query()
            ->active()
            ->with(['images', 'brand', 'category'])
            ->latest()
            ->limit(12)
            ->get();

        // Derniers avis approuvés avec le nom du produit.
        $reviews = Review::query()
            ->where('is_approved', true)
            ->with('product:id,name,slug')
            ->latest()
            ->limit(6)
            ->get();

        return view('front.home', compact(
            'categories',
            'topProducts',
            'promoProducts',
            'latestProducts',
            'reviews'
        ));
    }
}
