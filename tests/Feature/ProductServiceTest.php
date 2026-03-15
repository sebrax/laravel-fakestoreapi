<?php

use App\Exceptions\ProductDeletionException;
use App\Models\Product;
use App\Repositories\LogRepositoryInterface;
use App\Repositories\ProductRepositoryInterface;
use App\Services\FakestoreApiService;
use App\Services\ProductService;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    $this->apiService  = Mockery::mock(FakestoreApiService::class);
    $this->productRepo = Mockery::mock(ProductRepositoryInterface::class);
    $this->logRepo     = Mockery::mock(LogRepositoryInterface::class);
    $this->service     = new ProductService($this->apiService, $this->productRepo, $this->logRepo);
    Log::spy();
});

// ---------------------------------------------------------------------------
// import()
// ---------------------------------------------------------------------------

test('import creates new product when none exists', function () {
    $this->apiService->shouldReceive('getProducts')->once()->andReturn([fakeApiProduct()]);
    $this->productRepo->shouldReceive('findByExternalId')->with(1, true)->once()->andReturn(null);
    $this->productRepo->shouldReceive('create')->once()->andReturn(new Product());

    $result = $this->service->import();

    expect($result)->toBe(['imported' => 1, 'updated' => 0, 'skipped' => 0]);
});

test('import skips product when data is unchanged', function () {
    $existing = new Product([
        'external_id'  => 1,
        'title'        => 'Test Product',
        'price'        => '9.99',
        'description'  => 'Description',
        'category'     => 'electronics',
        'image'        => 'https://example.com/img.jpg',
        'rating_rate'  => '3.50',
        'rating_count' => 100,
    ]);

    $this->apiService->shouldReceive('getProducts')->once()->andReturn([fakeApiProduct()]);
    $this->productRepo->shouldReceive('findByExternalId')->once()->andReturn($existing);
    $this->productRepo->shouldNotReceive('create');
    $this->productRepo->shouldNotReceive('update');

    $result = $this->service->import();

    expect($result)->toBe(['imported' => 0, 'updated' => 0, 'skipped' => 1]);
});

test('import updates product when data has changed', function () {
    $existing = new Product([
        'external_id'  => 1,
        'title'        => 'Old Title',
        'price'        => '9.99',
        'description'  => 'Description',
        'category'     => 'electronics',
        'image'        => 'https://example.com/img.jpg',
        'rating_rate'  => '3.50',
        'rating_count' => 100,
    ]);

    $this->apiService->shouldReceive('getProducts')->once()->andReturn([fakeApiProduct()]);
    $this->productRepo->shouldReceive('findByExternalId')->once()->andReturn($existing);
    $this->productRepo->shouldReceive('update')->once()->andReturn($existing);

    $result = $this->service->import();

    expect($result)->toBe(['imported' => 0, 'updated' => 1, 'skipped' => 0]);
});

test('import restores a soft-deleted product when it reappears with changes', function () {
    $existing = new Product([
        'external_id'  => 1,
        'title'        => 'Old Title',
        'price'        => '9.99',
        'description'  => 'Description',
        'category'     => 'electronics',
        'image'        => 'https://example.com/img.jpg',
        'rating_rate'  => '3.50',
        'rating_count' => 100,
    ]);
    $existing->deleted_at = now();

    $this->apiService->shouldReceive('getProducts')->once()->andReturn([fakeApiProduct()]);
    $this->productRepo->shouldReceive('findByExternalId')->once()->andReturn($existing);
    $this->productRepo->shouldReceive('restore')->once()->with($existing);
    $this->productRepo->shouldReceive('update')->once()->andReturn($existing);

    $result = $this->service->import();

    expect($result)->toBe(['imported' => 0, 'updated' => 1, 'skipped' => 0]);
});

// ---------------------------------------------------------------------------
// delete()
// ---------------------------------------------------------------------------

test('delete throws ProductDeletionException when rating is above 4.5', function () {
    $product = new Product(['rating_rate' => '4.80']);

    expect(fn () => $this->service->delete($product, 'testing'))
        ->toThrow(ProductDeletionException::class, 'Cannot delete a product with a rating above 4.5.');
});

test('delete is allowed when rating is exactly 4.5', function () {
    $product = new Product(['rating_rate' => '4.50', 'external_id' => 1]);

    $this->logRepo->shouldReceive('log')->once()->with($product, 'delete', ['reason' => 'discontinued']);
    $this->productRepo->shouldReceive('delete')->once()->with($product);

    $this->service->delete($product, 'discontinued');
});

test('delete is allowed when rating is below 4.5', function () {
    $product = new Product(['rating_rate' => '3.00', 'external_id' => 1]);

    $this->logRepo->shouldReceive('log')->once();
    $this->productRepo->shouldReceive('delete')->once();

    $this->service->delete($product, 'out of stock');
});

test('delete logs the reason before soft-deleting', function () {
    $product = new Product(['rating_rate' => '2.00', 'external_id' => 1]);
    $reason  = 'seasonal clearance';

    $this->logRepo->shouldReceive('log')
        ->once()
        ->with($product, 'delete', ['reason' => $reason]);

    $this->productRepo->shouldReceive('delete')->once();

    $this->service->delete($product, $reason);
});

// ---------------------------------------------------------------------------
// update()
// ---------------------------------------------------------------------------

test('update returns updated product and logs the change', function () {
    $product = new Product(['title' => 'Old Title', 'price' => '10.00', 'category' => 'electronics']);
    $updated = new Product(['title' => 'New Title', 'price' => '10.00', 'category' => 'electronics']);

    $this->productRepo->shouldReceive('update')
        ->once()
        ->with($product, ['title' => 'New Title'])
        ->andReturn($updated);

    $this->logRepo->shouldReceive('log')
        ->once()
        ->with($updated, 'update', Mockery::on(
            fn ($changes) => ($changes['title']['from'] ?? null) === 'Old Title'
                && ($changes['title']['to'] ?? null) === 'New Title'
        ));

    expect($this->service->update($product, ['title' => 'New Title']))->toBe($updated);
});

test('update does not log when no field values differ', function () {
    $product = new Product(['title' => 'Same', 'price' => '10.00', 'category' => 'electronics']);
    $updated = new Product(['title' => 'Same', 'price' => '10.00', 'category' => 'electronics']);

    $this->productRepo->shouldReceive('update')->once()->andReturn($updated);
    $this->logRepo->shouldNotReceive('log');

    $this->service->update($product, ['title' => 'Same']);
});

test('update ignores non-updateable fields', function () {
    $product = new Product(['title' => 'Title', 'price' => '10.00', 'category' => 'electronics']);
    $updated = new Product(['title' => 'Title', 'price' => '10.00', 'category' => 'electronics']);

    $this->productRepo->shouldReceive('update')
        ->once()
        ->with($product, [])
        ->andReturn($updated);

    $this->logRepo->shouldNotReceive('log');

    $this->service->update($product, ['external_id' => 999, 'image' => 'hack.jpg']);
});

// ---------------------------------------------------------------------------
// statistics()
// ---------------------------------------------------------------------------

test('statistics delegates to the repository', function () {
    $stats = [
        'total_products'   => 10,
        'average_price'    => 24.50,
        'highest_price'    => 99.99,
        'lowest_price'     => 4.99,
        'categories_count' => 3,
    ];

    $this->productRepo->shouldReceive('statistics')->once()->andReturn($stats);

    expect($this->service->statistics())->toBe($stats);
});

// ---------------------------------------------------------------------------
// Helper
// ---------------------------------------------------------------------------

function fakeApiProduct(array $overrides = []): array
{
    return array_merge([
        'id'          => 1,
        'title'       => 'Test Product',
        'price'       => 9.99,
        'description' => 'Description',
        'category'    => 'electronics',
        'image'       => 'https://example.com/img.jpg',
        'rating'      => ['rate' => 3.5, 'count' => 100],
    ], $overrides);
}
