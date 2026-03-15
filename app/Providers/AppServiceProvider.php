<?php

namespace App\Providers;

use App\Repositories\LogRepository;
use App\Repositories\LogRepositoryInterface;
use App\Repositories\ProductRepository;
use App\Repositories\ProductRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProductRepositoryInterface::class, ProductRepository::class);
        $this->app->bind(LogRepositoryInterface::class, LogRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
