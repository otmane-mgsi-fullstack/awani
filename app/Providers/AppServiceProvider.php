<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\Review;
use App\Models\Setting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // `$settings` est disponible dans toutes les vues (table à une ligne).
        View::composer('*', function ($view) {
            $view->with('settings', Setting::current());
        });

        // Compteurs affichés dans la barre latérale de l'administration.
        View::composer('admin.layout.app', function ($view) {
            $view->with([
                'pendingOrdersCount' => Order::query()->where('status', 'pending')->count(),
                'pendingReviewsCount' => Review::query()->where('is_approved', false)->count(),
            ]);
        });
    }
}
