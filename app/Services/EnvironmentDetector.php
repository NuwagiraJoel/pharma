<?php

namespace App\Services;

class EnvironmentDetector
{
    /**
     * Check if the environment is local-like (localhost, Laragon, XAMPP, Valet)
     */
    public function isLocalLike(): bool
    {
        // Check HTTP_HOST / SERVER_NAME
        $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';
        $hostLower = strtolower($host);
        
        // Localhost patterns
        $localHosts = ['localhost', '127.0.0.1', '::1', '0.0.0.0'];
        foreach ($localHosts as $localHost) {
            if ($hostLower === $localHost || strpos($hostLower, $localHost) !== false) {
                return true;
            }
        }
        
        // .test and .local TLDs (Laravel Valet, etc.)
        if (preg_match('/\.(test|local|localhost)(:\d+)?$/', $hostLower)) {
            return true;
        }
        
        // Check base path for local development indicators
        $basePath = base_path();
        $basePathLower = strtolower($basePath);
        
        // Windows paths (Laragon, XAMPP)
        if (preg_match('/[a-z]:\\\\/', $basePath)) {
            // Check for common local development paths
            $localPaths = ['laragon', 'xampp', 'htdocs', 'www', 'sites', 'valet'];
            foreach ($localPaths as $localPath) {
                if (strpos($basePathLower, $localPath) !== false) {
                    return true;
                }
            }
        }
        
        // Unix-like local paths (but not /home/user/... which is shared hosting)
        if (DIRECTORY_SEPARATOR === '/') {
            // Check for common local development paths on Unix
            $localUnixPaths = ['/var/www', '/usr/local/var/www', '/opt/lampp', '/Applications/MAMP'];
            foreach ($localUnixPaths as $localPath) {
                if (strpos($basePath, $localPath) === 0) {
                    return true;
                }
            }
        }
        
        return false;
    }
    
    /**
     * Check if the environment is shared hosting-like (cPanel, etc.)
     */
    public function isSharedHostingLike(): bool
    {
        // Check base path for shared hosting indicators
        $basePath = base_path();
        $basePathLower = strtolower($basePath);
        
        // Shared hosting paths
        $sharedPaths = ['/home/', '/public_html', '/domains/', '/subdomains/'];
        foreach ($sharedPaths as $sharedPath) {
            if (strpos($basePathLower, $sharedPath) !== false) {
                return true;
            }
        }
        
        // Check for cPanel markers
        if (file_exists('/usr/local/cpanel') || 
            file_exists('/var/cpanel') ||
            isset($_SERVER['CPANEL']) ||
            isset($_SERVER['cpanel'])) {
            return true;
        }
        
        // Check if path matches /home/username/... pattern (typical shared hosting)
        if (preg_match('#^/home/[^/]+/#', $basePath)) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Get environment label: 'local' or 'shared'
     */
    public function label(): string
    {
        if ($this->isLocalLike()) {
            return 'local';
        }
        
        if ($this->isSharedHostingLike()) {
            return 'shared';
        }
        
        // Default to 'shared' if uncertain (safer for production)
        return 'shared';
    }
    
    /**
     * Get environment-specific defaults for .env file
     */
    public function getEnvDefaults(?bool $forceProductionOverride = null): array
    {
        $forceProduction = $forceProductionOverride ?? (strtolower((string) env('INSTALLER_FORCE_PRODUCTION', 'false')) === 'true');
        $isLocal = $this->isLocalLike();

        if ($isLocal && !$forceProduction) {
            return [
                'APP_ENV' => 'local',
                'APP_DEBUG' => 'true',
                'CACHE_DRIVER' => 'file',
                'SESSION_DRIVER' => 'file',
                'QUEUE_CONNECTION' => 'sync',
                'MAIL_MAILER' => 'log',
            ];
        }

        // Production-safe defaults (works on shared hosting, VPS, and dedicated)
        return [
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'CACHE_DRIVER' => 'file',
            'SESSION_DRIVER' => 'file',
            'QUEUE_CONNECTION' => 'sync',
            'MAIL_MAILER' => 'smtp',
        ];
    }
}
