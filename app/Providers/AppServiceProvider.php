<?php

namespace App\Providers;

use App\Respositories\LogRepository;
use App\Respositories\LogRepositoryInterface;
use App\Respositories\ProductRepository;
use App\Respositories\ProductRepositoryInterface;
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
