<?php

namespace App\Services;

use App\Exceptions\ExternalApiException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FakestoreApiService
{
    private const MAX_RETRIES = 3;
    private const BASE_RETRY_DELAY_MS = 500;

    /**
     * Fetch all products from the external API with automatic retry on failure.
     *
     * @throws ExternalApiException
     */
    public function getProducts(): array
    {
        $url = config('services.fakestore.url');

        for ($attempt = 1; $attempt <= self::MAX_RETRIES; $attempt++) {
            try {
                $response = Http::timeout(30)->get($url);

                if ($response->successful()) {
                    Log::info('FakestoreAPI: products fetched successfully', [
                        'count'   => count($response->json()),
                        'attempt' => $attempt,
                    ]);

                    return $response->json();
                }

                Log::warning('FakestoreAPI: 20X status code but non-successful response', [
                    'status'  => $response->status(),
                    'attempt' => $attempt,
                ]);
            } catch (\Throwable $e) {
                Log::error('FakestoreAPI: request exception', [
                    'error'   => $e->getMessage(),
                    'attempt' => $attempt,
                ]);
            }

            if ($attempt < self::MAX_RETRIES) {
                usleep(self::BASE_RETRY_DELAY_MS * 1000 * $attempt);
            }
        }

        Log::error('FakestoreAPI: all retries exhausted', [
            'max_retries' => self::MAX_RETRIES,
            'url'         => $url,
        ]);

        throw new ExternalApiException(
            'External API unavailable after ' . self::MAX_RETRIES . ' attempts.'
        );
    }
}
