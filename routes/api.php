<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('healthcheck', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'API is running',
    ]);
})->name('healthcheck');

Route::prefix('v1')->group(function () {
    Route::get('/', fn() => response()->json([
        'status' => 'ok',
        'message' => 'API is running',
        'timestamp' => now()->toISOString(),
    ]))->name('v1.index');
});