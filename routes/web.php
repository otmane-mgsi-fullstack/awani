<?php

use App\Http\Controllers\Admin\AccountingController;
use App\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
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
// Administration
// -------------------------------------------------------------------------
// TODO : réactiver le middleware 'auth' dès que la connexion admin sera en place.

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/produits', [AdminProductController::class, 'index'])->name('products.index');
    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::get('/marques', [AdminBrandController::class, 'index'])->name('brands.index');

    Route::get('/commandes', [AdminOrderController::class, 'index'])->name('orders.index');

    Route::get('/avis', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/avis/{review}/approuver', [AdminReviewController::class, 'approve'])->name('reviews.approve');
    Route::patch('/avis/{review}/depublier', [AdminReviewController::class, 'unapprove'])->name('reviews.unapprove');
    Route::delete('/avis/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');

    Route::get('/comptabilite', [AccountingController::class, 'index'])->name('accounting.index');

    Route::get('/reglages', [AdminSettingController::class, 'index'])->name('settings.index');
    Route::put('/reglages', [AdminSettingController::class, 'update'])->name('settings.update');
});
