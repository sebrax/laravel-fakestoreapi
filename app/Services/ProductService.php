<?php

namespace App\Services;

use App\DTOs\ProductDto;
use App\Exceptions\ProductDeletionException;
use App\Models\Product;
use App\Respositories\LogRepositoryInterface;
use App\Respositories\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProductService
{
    public function __construct(
        private readonly FakestoreApiService       $fakestoreApiService,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly LogRepositoryInterface     $logRepository,
    ) {}

    /**
     * Import products from the external API.
     * Idempotent: creates new records, updates changed ones, skips identical ones.
     * Restores soft-deleted records if they reappear in the external API.
     */
    private const IMPORT_RUN_KEY = 'import_run_id';

    public function import(): array
    {
        $runId = (string) Str::uuid();
        Cache::put(self::IMPORT_RUN_KEY, $runId, now()->addMinutes(10));

        $products = $this->fakestoreApiService->getProducts();

        $imported = 0;
        $updated  = 0;
        $skipped  = 0;

        foreach ($products as $productData) {
            if (Cache::get(self::IMPORT_RUN_KEY) !== $runId) {
                Log::info('Import superseded by a newer request', ['run_id' => $runId]);

                return ['status' => 'superseded', 'imported' => $imported, 'updated' => $updated, 'skipped' => $skipped];
            }

            $dto      = ProductDto::fromApiResponse($productData);
            $existing = $this->productRepository->findByExternalId($dto->externalId, withTrashed: true);

            if (!$existing) {
                $this->productRepository->create($dto->toArray());
                $imported++;
                Log::info('Product imported', [
                    'external_id' => $dto->externalId,
                    'title'       => $dto->title,
                ]);
            } elseif ($this->hasChanges($existing, $dto)) {
                if ($existing->trashed()) {
                    $this->productRepository->restore($existing);
                }
                $this->productRepository->update($existing, $dto->toArray());
                $updated++;
                Log::info('Product updated via import', ['external_id' => $dto->externalId]);
            } else {
                $skipped++;
            }
        }

        Log::info('Import completed', compact('imported', 'updated', 'skipped'));

        return compact('imported', 'updated', 'skipped');
    }

    /**
     * Return a paginated list of products applying optional combined filters.
     */
    public function list(array $filters): LengthAwarePaginator
    {
        return $this->productRepository->paginate($filters);
    }

    /**
     * Partially update allowed fields and log every change.
     */
    public function update(Product $product, array $data): Product
    {
        $updatable = Product::$updateable;
        $changes   = [];

        foreach ($updatable as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $old = $product->{$field};
            $new = $data[$field];

            if ((string) $old !== (string) $new) {
                $changes[$field] = ['from' => $old, 'to' => $new];
            }
        }

        $updated = $this->productRepository->update(
            $product,
            array_intersect_key($data, array_flip($updatable))
        );

        if (!empty($changes)) {
            $this->logRepository->log($updated, 'update', $changes);

            Log::info('Product updated', [
                'product_id'  => $updated->id,
                'external_id' => $updated->external_id,
                'changes'     => $changes,
            ]);
        }

        return $updated;
    }

    /**
     * Soft-delete a product after enforcing the rating business rule.
     *
     * @throws ProductDeletionException
     */
    public function delete(Product $product, ?string $reason): void
    {
        if ((float) $product->rating_rate > 4.5) {
            throw new ProductDeletionException(
                'Cannot delete a product with a rating above 4.5.'
            );
        }

        $this->logRepository->log($product, 'delete', [
            'reason' => $reason ?? 'No reason provided',
        ]);

        $this->productRepository->delete($product);

        Log::info('Product deleted', [
            'product_id'  => $product->id,
            'external_id' => $product->external_id,
            'reason'      => $reason,
        ]);
    }

    /**
     * Aggregate statistics across all non-deleted products.
     */
    public function statistics(): array
    {
        return $this->productRepository->statistics();
    }

    private function hasChanges(Product $existing, ProductDto $dto): bool
    {
        return $existing->title !== $dto->title
            || (float) $existing->price !== $dto->price
            || $existing->description !== $dto->description
            || $existing->category !== $dto->category
            || $existing->image !== $dto->image
            || (float) $existing->rating_rate !== $dto->ratingRate
            || (int) $existing->rating_count !== $dto->ratingCount;
    }
}
