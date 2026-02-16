<?php

namespace App\Helpers;

use App\Services\TranslationService;
use Illuminate\Support\Facades\App;

if (!function_exists('trans_db')) {
    /**
     * Translation helper that checks database first, then falls back to file translations
     * 
     * @param string $key
     * @param array $replace
     * @param string|null $locale
     * @return string
     */
    function trans_db($key, array $replace = [], $locale = null)
    {
        $translationService = app(TranslationService::class);
        $locale = $locale ?? App::getLocale();
        
        // For simple keys (not grouped), check database first
        if (strpos($key, '.') === false) {
            $dbTranslation = $translationService->get($key);
            
            // If database has a translation and it's different from the key, use it
            if ($dbTranslation !== $key && !empty($dbTranslation)) {
                // Apply replacements if any
                if (!empty($replace)) {
                    foreach ($replace as $search => $value) {
                        $dbTranslation = str_replace(
                            [':'.$search, ':'.strtoupper($search), ':'.ucfirst($search)],
                            [$value, strtoupper($value), ucfirst($value)],
                            $dbTranslation
                        );
                    }
                }
                return $dbTranslation;
            }
        }
        
        // Fall back to normal translation
        return __($key, $replace, $locale);
    }
}

