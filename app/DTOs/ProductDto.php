<?php

namespace App\DTOs;

class ProductDto
{
    public function __construct(
        public readonly int    $externalId,
        public readonly string $title,
        public readonly float  $price,
        public readonly string $description,
        public readonly string $category,
        public readonly string $image,
        public readonly float  $ratingRate,
        public readonly int    $ratingCount,
    ) {}

    public static function fromApiResponse(array $data): self
    {
        return new self(
            externalId: (int) $data['id'],
            title: $data['title'],
            price: (float) $data['price'],
            description: $data['description'] ?? '',
            category: $data['category'],
            image: $data['image'],
            ratingRate: (float) ($data['rating']['rate'] ?? 0),
            ratingCount: (int) ($data['rating']['count'] ?? 0),
        );
    }

    public function toArray(): array
    {
        return [
            'external_id'  => $this->externalId,
            'title'        => $this->title,
            'price'        => $this->price,
            'description'  => $this->description,
            'category'     => $this->category,
            'image'        => $this->image,
            'rating_rate'  => $this->ratingRate,
            'rating_count' => $this->ratingCount,
        ];
    }
}
