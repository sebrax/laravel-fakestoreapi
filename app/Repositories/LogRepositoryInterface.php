<?php

namespace App\Repositories;

use App\Models\Product;

interface LogRepositoryInterface
{
    public function log(Product $product, string $action, array $changes): void;
}
