<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;

class ExternalApiException extends \RuntimeException
{
    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 503); // Service Unavailable
    }
}
