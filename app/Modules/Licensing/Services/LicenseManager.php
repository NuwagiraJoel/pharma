<?php

namespace App\Modules\Licensing\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class LicenseManager
{
    protected EnvatoApiService $envatoApi;
    protected LicenseServerService $licenseServer;

    public function __construct(EnvatoApiService $envatoApi, LicenseServerService $licenseServer)
    {
        $this->envatoApi = $envatoApi;
        $this->licenseServer = $licenseServer;
    }

    /**
     * Check if license is valid
     *
     * @return bool
     */
    public function isValid(): bool
    {
        // If licensing is disabled, always return true
        if (!config('licensing.enabled', true)) {
            return true;
        }

        $isLocal = $this->isLocalInstallation();

        // Check developer license key (author-only bypass)
        if ($this->hasDeveloperLicense()) {
            return true;
        }

        $purchaseCode = Setting::get('licensing.purchase_code')
            ?? config('licensing.purchase_code')
            ?? env('PURCHASE_CODE');

        // If no purchase code is set, check grace period
        if (empty($purchaseCode)) {
            return $isLocal ? $this->isLocalFingerprintAllowed() : $this->checkGracePeriod();
        }

        if ($this->shouldUseLicenseServer()) {
            $token = $this->getStoredServerToken();
            if (!empty($token) && $this->isServerTokenValid($token, $purchaseCode, $isLocal)) {
                return true;
            }

            $verification = $this->verifyWithServer($purchaseCode, $isLocal);
            if (($verification['valid'] ?? false) === true) {
                return true;
            }
            // If license server failed, fall back to Envato direct verification
            if (!empty($verification['server_error'])) {
                $itemId = config('licensing.item_id');
                $fallback = $this->envatoApi->verifyPurchaseCodeForItem($purchaseCode, $itemId);
                if (!($fallback['valid'] ?? false)) {
                    return false;
                }
                return $isLocal ? $this->isLocalFingerprintAllowed() : true;
            }
            return false;
        }

        // Verify purchase code with Envato API (with Item ID verification)
        $itemId = config('licensing.item_id');
        $verification = $this->envatoApi->verifyPurchaseCodeForItem($purchaseCode, $itemId);

        if (!($verification['valid'] ?? false)) {
            return false;
        }

        return $isLocal ? $this->isLocalFingerprintAllowed() : true;
    }

    /**
     * Check if this is a local installation
     * Enhanced detection using REMOTE_ADDR and domain patterns
     *
     * @return bool
     */
    protected function isLocalInstallation(): bool
    {
        // Check REMOTE_ADDR (most reliable for web requests)
        $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? null;
        if (in_array($remoteAddr, ['127.0.0.1', '::1', 'localhost'])) {
            return true;
        }

        // Check environment (set by AppServiceProvider)
        $appEnv = config('app.env', 'production');
        if (in_array(strtolower($appEnv), ['local', 'development', 'dev', 'testing'])) {
            return true;
        }

        // Check if running on localhost via HTTP_HOST or SERVER_NAME
        $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';
        if (empty($host)) {
            // Fallback to APP_URL
            $appUrl = config('app.url', '');
            $host = parse_url($appUrl, PHP_URL_HOST) ?? '';
        }
        
        // Check for local domain patterns
        if (in_array($host, ['localhost', '127.0.0.1', '::1']) || 
            strpos($host, '.local') !== false ||
            strpos($host, '.test') !== false ||
            strpos($host, 'localhost') !== false) {
            return true;
        }

        // Check if APP_URL contains localhost patterns
        $appUrl = config('app.url', '');
        if (strpos($appUrl, 'localhost') !== false || 
            strpos($appUrl, '127.0.0.1') !== false ||
            strpos($appUrl, '.local') !== false ||
            strpos($appUrl, '.test') !== false) {
            return true;
        }

        return false;
    }

    /**
     * Enforce single local installation per machine.
     *
     * @return bool
     */
    protected function isLocalFingerprintAllowed(): bool
    {
        $fingerprint = $this->getLocalFingerprint();
        $stored = $this->getStoredLocalFingerprint();

        if (empty($stored)) {
            $this->storeLocalFingerprint($fingerprint);
            return true;
        }

        return hash_equals($stored, $fingerprint);
    }

    /**
     * Create a stable local machine fingerprint.
     *
     * @return string
     */
    protected function getLocalFingerprint(): string
    {
        $hostname = gethostname() ?: php_uname('n');
        $parts = [
            $hostname ?: 'unknown',
            php_uname('s'),
            php_uname('r'),
            php_uname('m'),
        ];

        return hash('sha256', implode('|', $parts));
    }

    /**
     * Read stored local fingerprint from settings or file.
     *
     * @return string|null
     */
    protected function getStoredLocalFingerprint(): ?string
    {
        if ($this->canUseSettingsTable()) {
            $stored = Setting::get('licensing.local_fingerprint');
            if (!empty($stored)) {
                return $stored;
            }
        }

        $path = storage_path('app/local_fingerprint');
        if (is_file($path)) {
            $contents = trim((string) @file_get_contents($path));
            return $contents !== '' ? $contents : null;
        }

        return null;
    }

    /**
     * Persist local fingerprint to settings and file.
     *
     * @param string $fingerprint
     * @return void
     */
    protected function storeLocalFingerprint(string $fingerprint): void
    {
        if ($this->canUseSettingsTable()) {
            Setting::set('licensing.local_fingerprint', $fingerprint, 'licensing', 'Local installation fingerprint');
        }

        $path = storage_path('app/local_fingerprint');
        @file_put_contents($path, $fingerprint);
    }

    /**
     * Ensure local fingerprint exists for one local installation.
     *
     * @return bool
     */
    public function ensureLocalFingerprint(): bool
    {
        $fingerprint = $this->getLocalFingerprint();
        $stored = $this->getStoredLocalFingerprint();

        if (!empty($stored)) {
            return hash_equals($stored, $fingerprint);
        }

        $this->storeLocalFingerprint($fingerprint);
        return true;
    }

    /**
     * Determine if license server is configured.
     *
     * @return bool
     */
    protected function shouldUseLicenseServer(): bool
    {
        return !empty(config('licensing.license_server_url'))
            && !empty(config('licensing.license_server_secret'));
    }

    /**
     * Verify purchase code via license server.
     *
     * @param string $purchaseCode
     * @param bool $isLocal
     * @return array
     */
    protected function verifyWithServer(string $purchaseCode, bool $isLocal): array
    {
        $payload = $this->buildServerPayload($purchaseCode, $isLocal);
        $verification = $this->licenseServer->verify($payload);

        if (($verification['valid'] ?? false) && !empty($verification['token'])) {
            $this->storeServerToken($verification['token']);
        }

        return $verification;
    }

    /**
     * Build payload for license server verification.
     *
     * @param string $purchaseCode
     * @param bool $isLocal
     * @return array
     */
    protected function buildServerPayload(string $purchaseCode, bool $isLocal): array
    {
        return [
            'purchase_code' => $purchaseCode,
            'item_id' => config('licensing.item_id'),
            'app_url' => config('app.url'),
            'host' => $this->getAppHost(),
            'fingerprint' => $this->getLocalFingerprint(),
            'is_local' => $isLocal ? '1' : '0',
        ];
    }

    /**
     * Get app host for binding.
     *
     * @return string
     */
    protected function getAppHost(): string
    {
        $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';
        if (empty($host)) {
            $appUrl = config('app.url', '');
            $host = parse_url($appUrl, PHP_URL_HOST) ?? '';
        }

        return strtolower($host);
    }

    /**
     * Retrieve stored server token.
     *
     * @return string|null
     */
    protected function getStoredServerToken(): ?string
    {
        $token = Setting::get('licensing.server_token');
        return !empty($token) ? $token : null;
    }

    /**
     * Store server token.
     *
     * @param string $token
     * @return void
     */
    protected function storeServerToken(string $token): void
    {
        Setting::set('licensing.server_token', $token, 'licensing', 'License server token');
    }

    /**
     * Validate a signed server token.
     *
     * @param string $token
     * @param string $purchaseCode
     * @param bool $isLocal
     * @return bool
     */
    protected function isServerTokenValid(string $token, string $purchaseCode, bool $isLocal): bool
    {
        $secret = config('licensing.license_server_secret');
        if (empty($secret)) {
            return false;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return false;
        }

        $payloadJson = $this->base64UrlDecode($parts[0]);
        $signature = $this->base64UrlDecode($parts[1]);

        if ($payloadJson === null || $signature === null) {
            return false;
        }

        $expected = hash_hmac('sha256', $payloadJson, $secret, true);
        if (!hash_equals($expected, $signature)) {
            return false;
        }

        $payload = json_decode($payloadJson, true);
        if (!is_array($payload)) {
            return false;
        }

        $expiresAt = isset($payload['exp']) ? (int) $payload['exp'] : 0;
        if ($expiresAt <= time()) {
            return false;
        }

        $codeHash = hash('sha256', $purchaseCode);
        if (!hash_equals($codeHash, (string) ($payload['purchase_code_hash'] ?? ''))) {
            return false;
        }

        $tokenIsLocal = (bool) ($payload['is_local'] ?? false);
        if ($tokenIsLocal !== $isLocal) {
            return false;
        }

        if ($tokenIsLocal) {
            $fingerprint = $this->getLocalFingerprint();
            if (!hash_equals($fingerprint, (string) ($payload['fingerprint'] ?? ''))) {
                return false;
            }
        } else {
            $host = $this->getAppHost();
            if (!hash_equals($host, strtolower((string) ($payload['host'] ?? '')))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Base64url decode helper.
     *
     * @param string $data
     * @return string|null
     */
    protected function base64UrlDecode(string $data): ?string
    {
        $data = strtr($data, '-_', '+/');
        $pad = strlen($data) % 4;
        if ($pad > 0) {
            $data .= str_repeat('=', 4 - $pad);
        }

        $decoded = base64_decode($data, true);
        return $decoded === false ? null : $decoded;
    }

    /**
     * Check if developer license key is set and valid
     *
     * @return bool
     */
    protected function hasDeveloperLicense(): bool
    {
        $developerKey = config('licensing.developer_license_key');
        $providedKey = env('DEVELOPER_LICENSE_KEY');

        if (empty($developerKey) || empty($providedKey)) {
            return false;
        }

        // Compare developer license keys (secure comparison)
        return hash_equals($developerKey, $providedKey);
    }

    /**
     * Verify purchase code
     *
     * @param string $purchaseCode
     * @return array
     */
    public function verify(string $purchaseCode): array
    {
        if ($this->shouldUseLicenseServer()) {
            $verification = $this->verifyWithServer($purchaseCode, $this->isLocalInstallation());
            if (($verification['valid'] ?? false) === true) {
                return $verification;
            }
            if (!empty($verification['server_error'])) {
                $itemId = config('licensing.item_id');
                return $this->envatoApi->verifyPurchaseCodeForItem($purchaseCode, $itemId);
            }
            return $verification;
        }

        $itemId = config('licensing.item_id');
        return $this->envatoApi->verifyPurchaseCodeForItem($purchaseCode, $itemId);
    }

    /**
     * Check if system is within grace period
     *
     * @return bool
     */
    protected function checkGracePeriod(): bool
    {
        $gracePeriodDays = (int) config('licensing.grace_period_days', 0);
        if ($gracePeriodDays <= 0) {
            return false;
        }
        $info = $this->getGracePeriodInfo();
        return $info['in_grace_period'];
    }

    /**
     * Get license status
     *
     * @return array
     */
    public function getStatus(): array
    {
        $purchaseCode = Setting::get('licensing.purchase_code')
            ?? config('licensing.purchase_code')
            ?? env('PURCHASE_CODE');
        $isValid = $this->isValid();
        $isLocal = $this->isLocalInstallation();
        $localFingerprintSet = !empty($this->getStoredLocalFingerprint());
        $hasDeveloperLicense = $this->hasDeveloperLicense();
        $graceInfo = $this->getGracePeriodInfo();
        $inGracePeriod = empty($purchaseCode) && $graceInfo['in_grace_period'] && !$isLocal && !$hasDeveloperLicense;

        $status = [
            'valid' => $isValid,
            'is_local' => $isLocal,
            'local_fingerprint_set' => $localFingerprintSet,
            'has_developer_license' => $hasDeveloperLicense,
            'has_purchase_code' => !empty($purchaseCode),
            'in_grace_period' => $inGracePeriod,
            'verification_required' => !$isLocal && !$hasDeveloperLicense,
        ];

        $status['grace_days_total'] = $graceInfo['days_total'];
        $status['grace_days_elapsed'] = $graceInfo['days_elapsed'];
        $status['grace_days_remaining'] = $graceInfo['days_remaining'];
        $status['grace_installation_date'] = $graceInfo['installation_date'];

        if ($purchaseCode && $isValid && !$isLocal && !$hasDeveloperLicense) {
            $details = $this->envatoApi->getPurchaseDetails($purchaseCode);
            if ($details) {
                $status['purchase_details'] = [
                    'buyer' => $details['buyer'] ?? null,
                    'item' => $details['item']['name'] ?? null,
                    'sold_at' => $details['sold_at'] ?? null,
                ];
            }
        }

        return $status;
    }

    /**
     * Get grace period details.
     *
     * @return array
     */
    protected function getGracePeriodInfo(): array
    {
        $gracePeriodDays = (int) config('licensing.grace_period_days', 0);
        $installationDate = null;

        try {
            $installationDate = Cache::get('system_installation_date');
        } catch (\Throwable $e) {
            return [
                'in_grace_period' => true,
                'days_total' => $gracePeriodDays,
                'days_elapsed' => 0,
                'days_remaining' => $gracePeriodDays,
                'installation_date' => null,
            ];
        }

        if (!$installationDate) {
            $installationDate = now();
            try {
                Cache::forever('system_installation_date', $installationDate);
            } catch (\Throwable $e) {
                // Cache write failed; continue without persisting.
            }
        }

        if (!$installationDate instanceof \Carbon\Carbon) {
            $installationDate = \Carbon\Carbon::parse($installationDate);
        }

        $daysSinceInstallation = now()->diffInDays($installationDate);
        $daysRemaining = max($gracePeriodDays - $daysSinceInstallation, 0);

        return [
            'in_grace_period' => $daysSinceInstallation <= $gracePeriodDays,
            'days_total' => $gracePeriodDays,
            'days_elapsed' => $daysSinceInstallation,
            'days_remaining' => $daysRemaining,
            'installation_date' => $installationDate->toDateString(),
        ];
    }

    /**
     * Check whether settings table is available for writes/reads.
     *
     * @return bool
     */
    protected function canUseSettingsTable(): bool
    {
        try {
            return Schema::hasTable('settings');
        } catch (\Throwable $e) {
            return false;
        }
    }
}
