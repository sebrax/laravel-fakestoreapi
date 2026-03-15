<?php

use App\DTOs\ProductDto;

test('fromApiResponse maps all fields correctly', function () {
    $data = [
        'id'          => 1,
        'title'       => 'Test Product',
        'price'       => 29.99,
        'description' => 'A great product',
        'category'    => 'electronics',
        'image'       => 'https://example.com/img.jpg',
        'rating'      => ['rate' => 4.2, 'count' => 100],
    ];

    $dto = ProductDto::fromApiResponse($data);

    expect($dto->externalId)->toBe(1)
        ->and($dto->title)->toBe('Test Product')
        ->and($dto->price)->toBe(29.99)
        ->and($dto->description)->toBe('A great product')
        ->and($dto->category)->toBe('electronics')
        ->and($dto->image)->toBe('https://example.com/img.jpg')
        ->and($dto->ratingRate)->toBe(4.2)
        ->and($dto->ratingCount)->toBe(100);
});

test('fromApiResponse uses empty defaults for missing optional fields', function () {
    $data = [
        'id'       => 2,
        'title'    => 'Minimal',
        'price'    => 9.99,
        'category' => 'misc',
        'image'    => 'img.jpg',
    ];

    $dto = ProductDto::fromApiResponse($data);

    expect($dto->description)->toBe('')
        ->and($dto->ratingRate)->toBe(0.0)
        ->and($dto->ratingCount)->toBe(0);
});

test('fromApiResponse casts id to int and price to float', function () {
    $data = [
        'id'       => '5',
        'title'    => 'Casted',
        'price'    => '49.95',
        'category' => 'cat',
        'image'    => 'img.jpg',
        'rating'   => ['rate' => '3.8', 'count' => '200'],
    ];

    $dto = ProductDto::fromApiResponse($data);

    expect($dto->externalId)->toBeInt()->toBe(5)
        ->and($dto->price)->toBeFloat()->toBe(49.95)
        ->and($dto->ratingRate)->toBeFloat()->toBe(3.8)
        ->and($dto->ratingCount)->toBeInt()->toBe(200);
});

test('toArray returns snake_case keys matching DB columns', function () {
    $dto = new ProductDto(
        externalId:  10,
        title:       'Desk Lamp',
        price:       19.99,
        description: 'Bright lamp',
        category:    'home',
        image:       'lamp.jpg',
        ratingRate:  4.1,
        ratingCount: 75,
    );

    expect($dto->toArray())->toBe([
        'external_id'  => 10,
        'title'        => 'Desk Lamp',
        'price'        => 19.99,
        'description'  => 'Bright lamp',
        'category'     => 'home',
        'image'        => 'lamp.jpg',
        'rating_rate'  => 4.1,
        'rating_count' => 75,
    ]);
});

test('properties are readonly', function () {
    $dto = ProductDto::fromApiResponse([
        'id' => 1, 'title' => 'T', 'price' => 1.0,
        'category' => 'cat', 'image' => 'img.jpg',
    ]);

    expect(fn () => $dto->externalId = 99)->toThrow(Error::class);
});
