<?php

use App\Http\Controllers\Admin\AccountingController;
use App\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\PurchaseController as AdminPurchaseController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\StockController as AdminStockController;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\OrderController;
use App\Http\Controllers\Front\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes de l'application
|--------------------------------------------------------------------------
| Boutique publique et administration.
*/

// -------------------------------------------------------------------------
// Vitrine
// -------------------------------------------------------------------------

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::prefix('produits')->name('products.')->group(function () {
    Route::get('/', [ProductController::class, 'index'])->name('index');
    Route::get('/{product:slug}', [ProductController::class, 'show'])->name('show');
});

Route::prefix('commande')->name('order.')->group(function () {
    Route::post('/{product:slug}', [OrderController::class, 'store'])->name('store');
    Route::get('/merci/{orderNumber}', [OrderController::class, 'thanks'])->name('thanks');
});

// -------------------------------------------------------------------------
// Administration (authentification obligatoire — Laravel Fortify)
// -------------------------------------------------------------------------

Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Catalogue
    Route::get('/produits', [AdminProductController::class, 'index'])->name('products.index');
    Route::get('/produits/creer', [AdminProductController::class, 'create'])->name('products.create');
    Route::post('/produits', [AdminProductController::class, 'store'])->name('products.store');
    Route::get('/produits/{product}/modifier', [AdminProductController::class, 'edit'])->name('products.edit');
    Route::put('/produits/{product}', [AdminProductController::class, 'update'])->name('products.update');
    Route::delete('/produits/{product}', [AdminProductController::class, 'destroy'])->name('products.destroy');

    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/creer', [AdminCategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}/modifier', [AdminCategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/marques', [AdminBrandController::class, 'index'])->name('brands.index');
    Route::get('/marques/creer', [AdminBrandController::class, 'create'])->name('brands.create');
    Route::post('/marques', [AdminBrandController::class, 'store'])->name('brands.store');
    Route::get('/marques/{brand}/modifier', [AdminBrandController::class, 'edit'])->name('brands.edit');
    Route::put('/marques/{brand}', [AdminBrandController::class, 'update'])->name('brands.update');
    Route::delete('/marques/{brand}', [AdminBrandController::class, 'destroy'])->name('brands.destroy');

    // Stock : journal global, historique produit et ajustements
    Route::get('/stock', [AdminStockController::class, 'index'])->name('stock.index');
    Route::get('/stock/creer', [AdminStockController::class, 'create'])->name('stock.create');
    Route::post('/stock', [AdminStockController::class, 'store'])->name('stock.store');
    Route::get('/stock/produit/{product:slug}', [AdminStockController::class, 'product'])->name('stock.product');
    Route::get('/stock/{movement}/modifier', [AdminStockController::class, 'edit'])->name('stock.edit');
    Route::put('/stock/{movement}', [AdminStockController::class, 'update'])->name('stock.update');
    Route::delete('/stock/{movement}', [AdminStockController::class, 'destroy'])->name('stock.destroy');

    // Achats fournisseurs (entrées de stock)
    Route::get('/achats', [AdminPurchaseController::class, 'index'])->name('purchases.index');
    Route::get('/achats/creer', [AdminPurchaseController::class, 'create'])->name('purchases.create');
    Route::post('/achats', [AdminPurchaseController::class, 'store'])->name('purchases.store');
    Route::get('/achats/{purchase}/modifier', [AdminPurchaseController::class, 'edit'])->name('purchases.edit');
    Route::put('/achats/{purchase}', [AdminPurchaseController::class, 'update'])->name('purchases.update');
    Route::delete('/achats/{purchase}', [AdminPurchaseController::class, 'destroy'])->name('purchases.destroy');

    // Commandes
    Route::get('/commandes', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::patch('/commandes/{order}/statut', [AdminOrderController::class, 'updateStatus'])->name('orders.status');

    Route::get('/avis', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/avis/{review}/approuver', [AdminReviewController::class, 'approve'])->name('reviews.approve');
    Route::patch('/avis/{review}/depublier', [AdminReviewController::class, 'unapprove'])->name('reviews.unapprove');
    Route::delete('/avis/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');

    Route::get('/comptabilite', [AccountingController::class, 'index'])->name('accounting.index');

    Route::get('/reglages', [AdminSettingController::class, 'index'])->name('settings.index');
    Route::put('/reglages', [AdminSettingController::class, 'update'])->name('settings.update');
});
