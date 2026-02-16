<?php

namespace App\Helpers;

use Illuminate\Support\Facades\File;

/**
 * Vite Asset Helper
 * Handles automatic asset pathing based on environment
 */
class ViteAssetHelper
{
    /**
     * Check if Vite dev server is running
     * 
     * @return bool
     */
    public static function isDevServerRunning(): bool
    {
        $hotFile = public_path('hot');
        return File::exists($hotFile);
    }
    
    /**
     * Get Vite dev server URL from hot file
     * 
     * @return string|null
     */
    public static function getDevServerUrl(): ?string
    {
        $hotFile = public_path('hot');
        if (File::exists($hotFile)) {
            $url = trim(File::get($hotFile));
            return $url ?: null;
        }
        return null;
    }
    
    /**
     * Check if production assets exist
     * 
     * @return bool
     */
    public static function hasProductionAssets(): bool
    {
        $manifestPath = public_path('build/manifest.json');
        return File::exists($manifestPath);
    }
    
    /**
     * Get asset strategy based on environment
     * 
     * @return string 'dev' or 'production'
     */
    public static function getStrategy(): string
    {
        // If local and hot file exists, use dev server
        if (EnvironmentHelper::isLocal() && self::isDevServerRunning()) {
            return 'dev';
        }
        
        // Otherwise use production assets
        return 'production';
    }
    
    /**
     * Ensure hot file is removed in production builds
     * This should be called during build process
     * 
     * @return bool
     */
    public static function ensureHotFileRemoved(): bool
    {
        if (!EnvironmentHelper::isLocal()) {
            $hotFile = public_path('hot');
            if (File::exists($hotFile)) {
                try {
                    File::delete($hotFile);
                    return true;
                } catch (\Exception $e) {
                    return false;
                }
            }
        }
        return true;
    }
}

