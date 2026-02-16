<?php

namespace App\Translation;

use App\Services\TranslationService;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Translation\Translator;

class DatabaseTranslationDecorator extends Translator
{
    protected $originalTranslator;
    protected $translationService;

    public function __construct(Loader $loader, Translator $originalTranslator, TranslationService $translationService)
    {
        // Call parent constructor with our custom loader and the original translator's locale
        parent::__construct($loader, $originalTranslator->getLocale());
        
        $this->originalTranslator = $originalTranslator;
        $this->translationService = $translationService;
        
        // Copy fallback locale from original translator
        try {
            $reflection = new \ReflectionClass($originalTranslator);
            if ($reflection->hasMethod('getFallback')) {
                $this->setFallback($originalTranslator->getFallback());
            }
        } catch (\Exception $e) {
            // Fallback method might not exist, ignore
        }
    }

    public function get($key, array $replace = [], $locale = null, $fallback = true)
    {
        // For simple keys (no dots), try database lookup first
        // This handles cases where Laravel might treat the key as a group
        if (strpos($key, '.') === false) {
            // Try exact match first
            $dbTranslation = $this->translationService->get($key);
            if ($dbTranslation !== $key && !empty($dbTranslation)) {
                return $this->applyReplacements($dbTranslation, $replace);
            }
            
            // Try case-insensitive lookup
            $locale = $locale ?? $this->getLocale();
            $language = \App\Models\Language::where('code', $locale)->where('is_active', true)->first();
            if ($language) {
                $translation = \App\Models\Translation::where('language_id', $language->id)
                    ->whereRaw('LOWER(`key`) = ?', [strtolower($key)])
                    ->first();
                if ($translation) {
                    return $this->applyReplacements($translation->value, $replace);
                }
            }
        }
        
        // Fall back to parent::get() which uses our custom loader
        $result = parent::get($key, $replace, $locale, $fallback);
        
        // Ensure we return a string, not an array
        if (is_array($result)) {
            // If result is an array, it means the key was treated as a group
            // Try to get the translation directly from database
            if (strpos($key, '.') === false) {
                $dbTranslation = $this->translationService->get($key);
                if ($dbTranslation !== $key && !empty($dbTranslation)) {
                    return $this->applyReplacements($dbTranslation, $replace);
                }
            }
            // If still an array, return the key itself (Laravel's default behavior)
            return $key;
        }
        
        return $result;
    }
    
    /**
     * Apply replacements to a translation string
     */
    protected function applyReplacements(string $translation, array $replace): string
    {
        if (empty($replace)) {
            return $translation;
        }
        
        foreach ($replace as $search => $value) {
            $translation = str_replace(
                [':'.$search, ':'.strtoupper($search), ':'.ucfirst($search)],
                [$value, strtoupper($value), ucfirst($value)],
                $translation
            );
        }
        
        return $translation;
    }
}

