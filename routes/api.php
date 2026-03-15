<?php

use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('healthcheck', fn () => response()->json(
    [
        'name' => config('app.name'),
        'status' => 'Healthy',
        'version' => env('APP_VERSION'),
        'timestamp' => now()->toISOString(),
    ]
))
    ->name('healthcheck');

Route::prefix('v1')->name('v1.')->group(function () {
    Route::post('products/import', [ProductController::class, 'import'])->name('products.import');
    Route::get('products/statistics', [ProductController::class, 'statistics'])->name('products.statistics');

    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::get('products/{product}', [ProductController::class, 'show'])->name('products.show');
    Route::patch('products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
});
