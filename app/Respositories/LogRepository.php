<?php

namespace App\Respositories;

use App\Models\Product;

class LogRepository implements LogRepositoryInterface
{
    public function log(Product $product, string $action, array $changes): void
    {
        $product->logs()->create([
            'action'  => $action,
            'changes' => $changes,
        ]);
    }
}
