<?php

namespace App\Services;

use App\Services\FakestoreApiService;
use App\Models\Product;

class ProductsService
{
    public function importProducts()
    {
        $products = (new FakestoreApiService())->getProducts();
        $productsDto = collect($products)->map(function ($product) {
            return [
                'external_id' => $product['id'],
                'title' => $product['title'],
                'price' => $product['price'],
                'description' => $product['description'] ?? null,
                'category' => $product['category'],
                'image' => $product['image'],
                'rating_rate' => $product['rating']['rate'] ?? 0,
                'rating_count' => $product['rating']['count'] ?? 0,
            ];
        })->toArray();
        dd($productsDto);
        // Product::upsert($productsDto, ['external_id'], ['title', 'price', 'description', 'category', 'image', 'rating_rate', 'rating_count']);
    }
}