<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;

class ProductDeletionException extends \RuntimeException
{
    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 422); // Unprocessable Entity
    }
}
