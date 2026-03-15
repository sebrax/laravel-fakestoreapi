<?php

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

// ---------------------------------------------------------------------------
// GET /api/v1/products/import
// ---------------------------------------------------------------------------

test('import fetches products from external API and returns counts', function () {
    Http::fake([
        '*' => Http::response([
            [
                'id'          => 1,
                'title'       => 'Imported Product',
                'price'       => 19.99,
                'description' => 'Desc',
                'category'    => 'electronics',
                'image'       => 'img.jpg',
                'rating'      => ['rate' => 3.5, 'count' => 20],
            ],
        ], 200),
    ]);

    $this->getJson('/api/v1/products/import')
        ->assertOk()
        ->assertJsonStructure(['imported', 'updated', 'skipped'])
        ->assertJsonFragment(['imported' => 1, 'updated' => 0, 'skipped' => 0]);
});

test('import is idempotent — second call skips unchanged product', function () {
    Http::fake([
        '*' => Http::response([
            [
                'id'          => 1,
                'title'       => 'Stable Product',
                'price'       => 9.99,
                'description' => 'Desc',
                'category'    => 'electronics',
                'image'       => 'img.jpg',
                'rating'      => ['rate' => 4.0, 'count' => 50],
            ],
        ], 200),
    ]);

    $this->getJson('/api/v1/products/import')->assertOk();
    $this->getJson('/api/v1/products/import')
        ->assertOk()
        ->assertJsonFragment(['imported' => 0, 'updated' => 0, 'skipped' => 1]);
});

test('import returns 503 when external API is unavailable', function () {
    Http::fake(['*' => Http::response([], 500)]);

    $this->getJson('/api/v1/products/import')->assertStatus(503);
});

// ---------------------------------------------------------------------------
// GET /api/v1/products
// ---------------------------------------------------------------------------

test('index returns paginated product list', function () {
    Product::factory()->count(3)->create();

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonStructure(['data', 'links', 'meta'])
        ->assertJsonCount(3, 'data');
});

test('index filters products by category', function () {
    Product::factory()->count(2)->create(['category' => 'electronics']);
    Product::factory()->count(3)->create(['category' => 'jewelery']);

    $this->getJson('/api/v1/products?category=electronics')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

test('index filters products by price range', function () {
    Product::factory()->create(['price' => 5.00]);
    Product::factory()->create(['price' => 50.00]);
    Product::factory()->create(['price' => 200.00]);

    $this->getJson('/api/v1/products?price_min=10&price_max=100')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

test('index filters products by minimum rating', function () {
    Product::factory()->create(['rating_rate' => 3.0]);
    Product::factory()->create(['rating_rate' => 4.5]);
    Product::factory()->create(['rating_rate' => 4.8]);

    $this->getJson('/api/v1/products?rating_min=4.4')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

test('index rejects invalid filter values', function () {
    $this->getJson('/api/v1/products?per_page=200')
        ->assertUnprocessable();

    $this->getJson('/api/v1/products?sort_by=invalid_field')
        ->assertUnprocessable();
});

// ---------------------------------------------------------------------------
// GET /api/v1/products/{product}
// ---------------------------------------------------------------------------

test('show returns a single product with tax-included price', function () {
    $product = Product::factory()->create(['price' => 100.00]);

    $this->getJson("/api/v1/products/{$product->id}")
        ->assertOk()
        ->assertJsonFragment([
            'id'             => $product->id,
            'price'          => 100.0,
            'price_with_tax' => 110.0,
        ]);
});

test('show returns 404 for a non-existent product', function () {
    $this->getJson('/api/v1/products/00000000-0000-0000-0000-000000000000')
        ->assertNotFound();
});

// ---------------------------------------------------------------------------
// PATCH /api/v1/products/{product}
// ---------------------------------------------------------------------------

test('update modifies the product title', function () {
    $product = Product::factory()->create(['title' => 'Original Title']);

    $this->patchJson("/api/v1/products/{$product->id}", ['title' => 'Updated Title'])
        ->assertOk()
        ->assertJsonFragment(['title' => 'Updated Title']);

    expect($product->fresh()->title)->toBe('Updated Title');
});

test('update logs the change in product_logs table', function () {
    $product = Product::factory()->create(['title' => 'Before']);

    $this->patchJson("/api/v1/products/{$product->id}", ['title' => 'After'])
        ->assertOk();

    $this->assertDatabaseHas('product_logs', [
        'product_id' => $product->id,
        'action'     => 'update',
    ]);
});

test('update rejects title shorter than 3 characters', function () {
    $product = Product::factory()->create();

    $this->patchJson("/api/v1/products/{$product->id}", ['title' => 'AB'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title']);
});

test('update rejects negative price', function () {
    $product = Product::factory()->create();

    $this->patchJson("/api/v1/products/{$product->id}", ['price' => -5])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['price']);
});

// ---------------------------------------------------------------------------
// DELETE /api/v1/products/{product}
// ---------------------------------------------------------------------------

test('destroy soft-deletes a low-rated product', function () {
    $product = Product::factory()->create(['rating_rate' => 3.0]);

    $this->deleteJson("/api/v1/products/{$product->id}", ['reason' => 'Discontinued'])
        ->assertNoContent();

    $this->assertSoftDeleted('products', ['id' => $product->id]);
});

test('destroy rejects deletion of products with rating above 4.5', function () {
    $product = Product::factory()->create(['rating_rate' => 4.8]);

    $this->deleteJson("/api/v1/products/{$product->id}", ['reason' => 'Test'])
        ->assertUnprocessable()
        ->assertJsonFragment(['message' => 'Cannot delete a product with a rating above 4.5.']);
});

test('destroy requires a reason', function () {
    $product = Product::factory()->create(['rating_rate' => 1.0]);

    $this->deleteJson("/api/v1/products/{$product->id}", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['reason']);
});

test('destroy logs the deletion', function () {
    $product = Product::factory()->create(['rating_rate' => 2.0]);

    $this->deleteJson("/api/v1/products/{$product->id}", ['reason' => 'No longer available'])
        ->assertNoContent();

    $this->assertDatabaseHas('product_logs', [
        'product_id' => $product->id,
        'action'     => 'delete',
    ]);
});

// ---------------------------------------------------------------------------
// GET /api/v1/products/statistics
// ---------------------------------------------------------------------------

test('statistics returns aggregate data over all products', function () {
    Product::factory()->create(['price' => 10.00, 'category' => 'electronics']);
    Product::factory()->create(['price' => 20.00, 'category' => 'jewelery']);
    Product::factory()->create(['price' => 30.00, 'category' => 'electronics']);

    $this->getJson('/api/v1/products/statistics')
        ->assertOk()
        ->assertJsonStructure(['total_products', 'average_price', 'highest_price', 'lowest_price', 'categories_count'])
        ->assertJsonFragment([
            'total_products'   => 3,
            'average_price'    => 20.0,
            'highest_price'    => 30.0,
            'lowest_price'     => 10.0,
            'categories_count' => 2,
        ]);
});

test('statistics returns zeros when no products exist', function () {
    $this->getJson('/api/v1/products/statistics')
        ->assertOk()
        ->assertJsonFragment(['total_products' => 0, 'categories_count' => 0]);
});
