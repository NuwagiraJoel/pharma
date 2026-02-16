<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;

class AssetHelper
{
    /**
     * Safely get image asset URL with fallback
     * 
     * @param string|null $path Storage path (relative to storage/app/public)
     * @param string|null $fallback Fallback image path (relative to public/)
     * @return string Asset URL
     */
    public static function safeImage(?string $path, ?string $fallback = null): string
    {
        $url = static::publicStorageUrl($path);
        if ($url) {
            return $url;
        }

        return $fallback ? asset($fallback) : asset('images/products/default-medicine.png');
    }

    /**
     * Get a public URL for a file stored in storage/app/public.
     * Falls back to a direct file route if the storage symlink is missing.
     */
    public static function publicStorageUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        if (preg_match('#^https?://#i', $path)) {
            $parts = parse_url($path);
            if (!$parts) {
                if (preg_match('#^(https?://[^/]+)(/.*)?$#i', $path, $matches)) {
                    $base = $matches[1];
                    $rawPath = $matches[2] ?? '';
                    $segments = $rawPath !== '' ? explode('/', ltrim($rawPath, '/')) : [];
                    $encodedPath = $segments ? '/' . implode('/', array_map('rawurlencode', $segments)) : '';
                    return $base . $encodedPath;
                }
                return str_replace(' ', '%20', $path);
            }

            $encodedPath = '';
            if (!empty($parts['path'])) {
                $segments = explode('/', ltrim($parts['path'], '/'));
                $encodedSegments = array_map('rawurlencode', $segments);
                $encodedPath = '/' . implode('/', $encodedSegments);
            }

            $url = $parts['scheme'] . '://' . ($parts['host'] ?? '');
            if (!empty($parts['port'])) {
                $url .= ':' . $parts['port'];
            }
            $url .= $encodedPath;
            if (!empty($parts['query'])) {
                $url .= '?' . $parts['query'];
            }
            if (!empty($parts['fragment'])) {
                $url .= '#' . $parts['fragment'];
            }
            return $url;
        }

        // Clean the path (remove leading slashes and normalize separators)
        $path = ltrim($path, '/\\');
        $path = str_replace('\\', '/', $path);

        $fullPath = storage_path('app/public/' . str_replace('/', DIRECTORY_SEPARATOR, $path));
        if (!file_exists($fullPath)) {
            return null;
        }

        $publicPath = public_path('storage/' . str_replace('/', DIRECTORY_SEPARATOR, $path));
        if (file_exists($publicPath)) {
            $encodedPath = implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));
            $urlPath = 'storage/' . $encodedPath;
            $url = asset($urlPath);
            if (strpos($url, 'localhost') !== false && request()->getHost() !== 'localhost') {
                $url = '/' . ltrim(parse_url($url, PHP_URL_PATH), '/');
            }
            return $url;
        }

        if (function_exists('route')) {
            return route('storage.file', ['path' => $path]);
        }

        return null;
    }
    
    /**
     * Check if storage symlink exists
     * 
     * @return bool
     */
    public static function storageLinkExists(): bool
    {
        $linkPath = public_path('storage');
        
        // Check if symlink exists
        if (!file_exists($linkPath)) {
            return false;
        }

        if (is_dir($linkPath)) {
            return true;
        }

        return is_link($linkPath);
    }
    
    /**
     * Verify image exists before returning URL
     * 
     * @param string|null $path Storage path
     * @return bool
     */
    public static function imageExists(?string $path): bool
    {
        if (!$path) {
            return false;
        }
        
        $fullPath = storage_path('app/public/' . $path);
        return file_exists($fullPath);
    }
    
    /**
     * Get default product image
     * 
     * @return string
     */
    public static function defaultProductImage(): string
    {
        $defaultPath = 'images/products/default-medicine.png';
        
        if (file_exists(public_path($defaultPath))) {
            return asset($defaultPath);
        }
        
        // Return data URI as ultimate fallback
        return "data:image/svg+xml," . urlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" fill="#f3f4f6"/><text x="50" y="50" font-size="40" text-anchor="middle" fill="#9ca3af">💊</text></svg>');
    }

    /**
     * Resize image to fit within maximum dimensions while maintaining aspect ratio
     * 
     * @param string $filePath Full path to the image file
     * @param int $maxWidth Maximum width
     * @param int $maxHeight Maximum height
     * @return bool True if resized, false if no resize needed or failed
     */
    public static function resizeImage(string $filePath, int $maxWidth, int $maxHeight): bool
    {
        if (!function_exists('imagecreatefromjpeg') || !function_exists('imagecreatefrompng') || !function_exists('imagecreatefromgif')) {
            \Log::warning('GD library not available for image resizing', ['file' => $filePath]);
            return false;
        }

        if (!file_exists($filePath)) {
            return false;
        }

        $imageInfo = getimagesize($filePath);
        if (!$imageInfo) {
            return false;
        }

        [$originalWidth, $originalHeight, $imageType] = $imageInfo;

        // Check if resize is needed
        if ($originalWidth <= $maxWidth && $originalHeight <= $maxHeight) {
            return false; // No resize needed
        }

        // Calculate new dimensions maintaining aspect ratio
        $ratio = min($maxWidth / $originalWidth, $maxHeight / $originalHeight);
        $newWidth = (int)($originalWidth * $ratio);
        $newHeight = (int)($originalHeight * $ratio);

        // Load image based on type
        $sourceImage = null;
        switch ($imageType) {
            case IMAGETYPE_JPEG:
                $sourceImage = imagecreatefromjpeg($filePath);
                break;
            case IMAGETYPE_PNG:
                $sourceImage = imagecreatefrompng($filePath);
                break;
            case IMAGETYPE_GIF:
                $sourceImage = imagecreatefromgif($filePath);
                break;
            case IMAGETYPE_WEBP:
                if (function_exists('imagecreatefromwebp')) {
                    $sourceImage = imagecreatefromwebp($filePath);
                } else {
                    \Log::warning('WebP support not available in GD library', ['file' => $filePath]);
                    return false;
                }
                break;
            default:
                \Log::warning('Unsupported image type for resizing', ['type' => $imageType, 'file' => $filePath]);
                return false;
        }

        if (!$sourceImage) {
            return false;
        }

        // Create new image with calculated dimensions
        $newImage = imagecreatetruecolor($newWidth, $newHeight);

        // Preserve transparency for PNG, GIF, and WebP
        if ($imageType == IMAGETYPE_PNG || $imageType == IMAGETYPE_GIF || $imageType == IMAGETYPE_WEBP) {
            imagealphablending($newImage, false);
            imagesavealpha($newImage, true);
            $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
            imagefilledrectangle($newImage, 0, 0, $newWidth, $newHeight, $transparent);
        }

        // Resize image
        imagecopyresampled($newImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $originalWidth, $originalHeight);

        // Save resized image
        $success = false;
        switch ($imageType) {
            case IMAGETYPE_JPEG:
                $success = imagejpeg($newImage, $filePath, 90); // 90% quality
                break;
            case IMAGETYPE_PNG:
                $success = imagepng($newImage, $filePath, 9); // Compression level 0-9
                break;
            case IMAGETYPE_GIF:
                $success = imagegif($newImage, $filePath);
                break;
            case IMAGETYPE_WEBP:
                if (function_exists('imagewebp')) {
                    $success = imagewebp($newImage, $filePath, 90); // 90% quality
                } else {
                    \Log::warning('WebP save support not available in GD library', ['file' => $filePath]);
                    $success = false;
                }
                break;
        }

        // Clean up
        imagedestroy($sourceImage);
        imagedestroy($newImage);

        if ($success) {
            \Log::info('Image resized successfully', [
                'file' => $filePath,
                'original' => "{$originalWidth}x{$originalHeight}",
                'resized' => "{$newWidth}x{$newHeight}"
            ]);
        }

        return $success;
    }
}
