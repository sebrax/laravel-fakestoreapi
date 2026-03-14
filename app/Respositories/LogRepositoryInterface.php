<?php

namespace App\Respositories;

use App\Models\Product;

interface LogRepositoryInterface
{
    public function log(Product $product, string $action, array $changes): void;
}
