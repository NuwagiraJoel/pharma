<?php

namespace App\Modules\Licensing\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LicenseServerService
{
    /**
     * Verify purchase code against licensing server.
     *
     * @param array $payload
     * @return array
     */
    public function verify(array $payload): array
    {
        $endpoint = config('licensing.license_server_url');
        if (empty($endpoint)) {
            return [
                'valid' => false,
                'message' => 'License server is not configured.',
                'server_error' => true,
            ];
        }

        try {
            $response = Http::timeout((int) config('licensing.license_server_timeout', 10))
                ->asForm()
                ->post($endpoint, $payload);

            if (!$response->successful()) {
                Log::warning('License server verification failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'valid' => false,
                    'message' => 'License server verification failed.',
                    'server_error' => true,
                ];
            }

            $data = $response->json();
            if (!is_array($data)) {
                return [
                    'valid' => false,
                    'message' => 'Invalid response from license server.',
                    'server_error' => true,
                ];
            }

            return $data;
        } catch (\Throwable $e) {
            Log::error('License server request error', [
                'message' => $e->getMessage(),
            ]);

            return [
                'valid' => false,
                'message' => 'Unable to reach license server.',
                'server_error' => true,
            ];
        }
    }
}
