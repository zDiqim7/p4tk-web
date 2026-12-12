<?php

namespace App\Providers;

use App\Models\BusinessSetting;
use App\Models\Order;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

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
        View::composer(['components.footer', 'components.contact'], static function (ViewInstance $view): void {
            $view->with('businessSettings', BusinessSetting::query()->first());
        });

        View::composer('admin.layout', static function (ViewInstance $view): void {
            $view->with(
                'pendingOrderCount',
                Order::query()->where('status', 'pending')->count(),
            );
        });
    }
}
