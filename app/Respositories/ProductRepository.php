<?php

namespace App\Respositories;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductRepository implements ProductRepositoryInterface
{
    public function findById(string $id): ?Product
    {
        return Product::find($id);
    }

    public function findByExternalId(int $externalId, bool $withTrashed = false): ?Product
    {
        $query = $withTrashed ? Product::withTrashed() : Product::query();

        return $query->where('external_id', $externalId)->first();
    }

    public function create(array $data): Product
    {
        return Product::create($data);
    }

    public function update(Product $product, array $data): Product
    {
        $product->fill($data)->save();

        return $product->refresh();
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }

    public function restore(Product $product): void
    {
        $product->restore();
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        $defaultPerPage = 15;
        $query = Product::query();

        if (filled($filters['price_min'] ?? null)) {
            $query->where('price', '>=', $filters['price_min']);
        }

        if (filled($filters['price_max'] ?? null)) {
            $query->where('price', '<=', $filters['price_max']);
        }

        if (filled($filters['category'] ?? null)) {
            $query->where('category', $filters['category']);
        }

        if (filled($filters['search'] ?? null)) {
            $query->where('title', 'like', '%' . $filters['search'] . '%');
        }

        if (filled($filters['rating_min'] ?? null)) {
            $query->where('rating_rate', '>=', $filters['rating_min']);
        }

        $sortColumn = match ($filters['sort_by'] ?? 'title') {
            'price'  => 'price',
            'rating' => 'rating_rate',
            default  => 'title',
        };

        $query->orderBy($sortColumn, $filters['sort_direction'] ?? 'asc');

        return $query->paginate($filters['per_page'] ?? $defaultPerPage);
    }

    public function statistics(): array
    {
        return [
            'total_products'   => Product::count(),
            'average_price'    => round((float) Product::avg('price'), 2),
            'highest_price'    => (float) Product::max('price'),
            'lowest_price'     => (float) Product::min('price'),
            'categories_count' => Product::distinct()->count('category'),
        ];
    }
}
