<?php

namespace App\Providers;

use App\Modules\Orders\Contracts\OrderCatalogInterface;
use App\Modules\Orders\Services\OrderService;
use App\Modules\Products\Contracts\ProductCatalogInterface;
use App\Modules\Products\Services\ProductService;
use App\Modules\Users\Contracts\UserProviderInterface;
use App\Modules\Users\Services\UserService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ProductCatalogInterface::class, ProductService::class);
        $this->app->bind(OrderCatalogInterface::class, OrderService::class);
        $this->app->bind(UserProviderInterface::class, UserService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
