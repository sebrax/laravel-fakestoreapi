<?php

namespace App\Respositories;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ProductRepositoryInterface
{
    public function findById(string $id): ?Product;

    public function findByExternalId(int $externalId, bool $withTrashed = false): ?Product;

    public function create(array $data): Product;

    public function update(Product $product, array $data): Product;

    public function delete(Product $product): void;

    public function restore(Product $product): void;

    public function paginate(array $filters): LengthAwarePaginator;

    public function statistics(): array;
}
