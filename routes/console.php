<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Services\ProductsService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('import_products', function (ProductsService $productsService) : void {
    $productsService->importProducts();
})->purpose('Import products from Fakestore API');