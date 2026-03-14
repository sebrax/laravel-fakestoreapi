<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class FakestoreApiService
{
    public function getProducts()
    {
        $response = Http::get(env('FAKESTORE_API_URL', 'https://fakestoreapi.com/products'));
        return $response->json();
    }
}