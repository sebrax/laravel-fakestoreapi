<?php

namespace App\DTOs;

class ProductDto
{
    public function __construct(
        public string $id,
        public int $externalId,
        public string $title,
        public float $price,
        public string $description,
        public string $category,
        public string $image,
        public float $ratingRate,
        public int $ratingCount,
        public string $createdAt,
        public string $updatedAt,
        public string $deletedAt,
    ) {}
}