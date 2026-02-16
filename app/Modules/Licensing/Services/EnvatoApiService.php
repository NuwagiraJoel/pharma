<?php

namespace App\Modules\Licensing\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Envato API Service
 * 
 * Handles communication with Envato API for license verification
 */
class EnvatoApiService
{
    protected string $apiKey;
    protected string $apiUrl;

    public function __construct()
    {
        $this->apiKey = config('licensing.api_key');
        $this->apiUrl = config('licensing.api_url', 'https://api.envato.com/v3/market/author/sale');
    }

    /**
     * Verify purchase code with Envato API
     *
     * @param string $purchaseCode
     * @return array
     */
    public function verifyPurchaseCode(string $purchaseCode): array
    {
        // Check cache first
        $cacheKey = 'license_verification_' . md5($purchaseCode);
        $cached = Cache::get($cacheKey);
        
        if ($cached !== null) {
            return $cached;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'User-Agent' => 'Pharmacy Management Software/' . config('app.version', '2.0.0'),
            ])->get($this->apiUrl . '?code=' . urlencode($purchaseCode));

            if (!$response->successful()) {
                $errorData = $response->json();
                $errorMessage = $errorData['error'] ?? $errorData['message'] ?? 'Unknown error';
                $statusCode = $response->status();

                Log::warning('Envato API verification failed', [
                    'status_code' => $statusCode,
                    'error' => $errorMessage,
                    'purchase_code_prefix' => substr($purchaseCode, 0, 8) . '...',
                ]);

                $result = [
                    'valid' => false,
                    'message' => $errorMessage,
                    'status_code' => $statusCode,
                ];

                // Cache negative result for shorter time (1 hour)
                Cache::put($cacheKey, $result, 3600);
                return $result;
            }

            $data = $response->json();

            // Check if purchase is valid
            $isValid = isset($data['sale']) && $data['sale'] !== null;

            $result = [
                'valid' => $isValid,
                'data' => $data['sale'] ?? null,
                'message' => $isValid ? 'License verified successfully' : 'Invalid purchase code',
            ];

            // Cache positive result for 24 hours
            if ($isValid) {
                Cache::put($cacheKey, $result, config('licensing.verification_interval', 86400));
            } else {
                // Cache negative result for 1 hour
                Cache::put($cacheKey, $result, 3600);
            }

            return $result;

        } catch (\Exception $e) {
            Log::error('Envato API exception', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'valid' => false,
                'message' => 'Failed to verify license. Please try again later.',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Verify purchase code and check if it matches the item
     *
     * @param string $purchaseCode
     * @param string|null $itemId Optional item ID to verify against
     * @return array
     */
    public function verifyPurchaseCodeForItem(string $purchaseCode, ?string $itemId = null): array
    {
        $verification = $this->verifyPurchaseCode($purchaseCode);

        if (!$verification['valid']) {
            return $verification;
        }

        // If item ID is provided, verify it matches
        if ($itemId !== null && isset($verification['data']['item']['id'])) {
            $purchasedItemId = (string) $verification['data']['item']['id'];
            if ($purchasedItemId !== $itemId) {
                return [
                    'valid' => false,
                    'message' => 'Purchase code does not match this product.',
                ];
            }
        }

        return $verification;
    }

    /**
     * Get purchase details
     *
     * @param string $purchaseCode
     * @return array|null
     */
    public function getPurchaseDetails(string $purchaseCode): ?array
    {
        $verification = $this->verifyPurchaseCode($purchaseCode);
        
        if ($verification['valid'] && isset($verification['data'])) {
            return $verification['data'];
        }

        return null;
    }

    /**
     * Clear verification cache
     *
     * @param string|null $purchaseCode
     * @return void
     */
    public function clearCache(?string $purchaseCode = null): void
    {
        if ($purchaseCode) {
            $cacheKey = 'license_verification_' . md5($purchaseCode);
            Cache::forget($cacheKey);
        } else {
            // Clear all license verification caches
            Cache::flush();
        }
    }
}

