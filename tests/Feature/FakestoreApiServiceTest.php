<?php

use App\Exceptions\ExternalApiException;
use App\Services\FakestoreApiService;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['services.fakestore.url' => 'https://fakestoreapi.com/products']);
});

test('getProducts returns array on successful response', function () {
    Http::fake([
        '*' => Http::response([
            ['id' => 1, 'title' => 'Product A'],
            ['id' => 2, 'title' => 'Product B'],
        ], 200),
    ]);

    $service  = new FakestoreApiService();
    $products = $service->getProducts();

    expect($products)->toBeArray()->toHaveCount(2);
    Http::assertSentCount(1);
});

test('getProducts returns the response body as an array', function () {
    Http::fake([
        '*' => Http::response([
            ['id' => 5, 'title' => 'Widget', 'price' => 19.99],
        ], 200),
    ]);

    $products = (new FakestoreApiService())->getProducts();

    expect($products[0]['id'])->toBe(5)
        ->and($products[0]['title'])->toBe('Widget');
});

test('getProducts throws ExternalApiException after all retries are exhausted', function () {
    // Each attempt gets a 500 — usleep delays apply (~1.5 s total), acceptable for CI
    Http::fake(['*' => Http::response([], 500)]);

    expect(fn () => (new FakestoreApiService())->getProducts())
        ->toThrow(ExternalApiException::class, 'External API unavailable after 3 attempts.');
});

test('ExternalApiException renders a 503 JSON response', function () {
    $exception = new ExternalApiException('Service down');
    $response  = $exception->render();

    expect($response->getStatusCode())->toBe(503)
        ->and($response->getData(true))->toBe(['message' => 'Service down']);
});
