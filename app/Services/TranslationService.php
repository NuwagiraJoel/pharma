<?php

namespace App\Services;

use App\Models\Translation;
use App\Models\Language;
use Illuminate\Support\Facades\Cache;

class TranslationService
{
    /**
     * Get translation for a key in current locale with smart fallback
     * If translation is missing in current locale, falls back to English
     */
    public function get(string $key, ?string $default = null): string
    {
        $locale = app()->getLocale();
        $fallbackLocale = config('app.fallback_locale', 'en');
        
        $language = Language::where('code', $locale)->first();

        if (!$language) {
            return $default ?? $key;
        }

        $cacheKey = "translation_{$locale}_{$key}";

        return Cache::remember($cacheKey, 3600, function () use ($language, $key, $default, $locale, $fallbackLocale) {
            // Try current locale first
            $translation = Translation::where('language_id', $language->id)
                ->where('key', $key)
                ->first();

            if ($translation && !empty($translation->value)) {
                return $translation->value;
            }

            // Smart fallback: If current locale is not English, try English
            if ($locale !== $fallbackLocale) {
                $fallbackLanguage = Language::where('code', $fallbackLocale)->first();
                if ($fallbackLanguage) {
                    $fallbackTranslation = Translation::where('language_id', $fallbackLanguage->id)
                        ->where('key', $key)
                        ->first();

                    if ($fallbackTranslation && !empty($fallbackTranslation->value)) {
                        return $fallbackTranslation->value;
                    }
                }
            }

            // Final fallback: return default or key
            return $default ?? $key;
        });
    }

    /**
     * Set translation for a key
     */
    public function set(string $key, string $value, ?string $locale = null): void
    {
        $locale = $locale ?? app()->getLocale();
        $language = Language::where('code', $locale)->first();

        if (!$language) {
            return;
        }

        Translation::updateOrCreate(
            [
                'language_id' => $language->id,
                'key' => $key,
            ],
            [
                'value' => $value,
            ]
        );

        // Clear individual key cache
        Cache::forget("translation_{$locale}_{$key}");
        
        // Clear group cache - determine group from key
        if (strpos($key, '.') === false) {
            // Simple key - clear '*' group cache
            Cache::forget("db_translations_{$locale}_*");
        } else {
            // Grouped key - extract group (e.g., "messages.Dashboard" -> "messages")
            $group = explode('.', $key)[0];
            Cache::forget("db_translations_{$locale}_{$group}");
        }
    }

    /**
     * Clear translation cache for a specific key
     */
    public function clearKeyCache(string $key, ?string $locale = null): void
    {
        $locale = $locale ?? app()->getLocale();
        
        // Clear individual key cache
        Cache::forget("translation_{$locale}_{$key}");
        
        // Clear group cache
        if (strpos($key, '.') === false) {
            // Simple key - clear '*' group cache
            Cache::forget("db_translations_{$locale}_*");
        } else {
            // Grouped key - extract group
            $group = explode('.', $key)[0];
            Cache::forget("db_translations_{$locale}_{$group}");
        }
    }

    /**
     * Clear translation cache
     */
    public function clearCache(?string $locale = null): void
    {
        if ($locale) {
            // Clear all translation caches for a locale
            // Note: This is a simplified approach - in production you might want to use cache tags
            $patterns = [
                "translation_{$locale}_*",
                "db_translations_{$locale}_*",
            ];
            
            // Since we can't pattern delete easily, we'll flush if needed
            // In production, consider using cache tags for better control
            Cache::flush();
        } else {
            Cache::flush();
        }
    }
}
