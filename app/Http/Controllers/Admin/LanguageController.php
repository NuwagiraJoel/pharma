<?php

/**
 * Medicine Care - Pharmacy Management System
 * * This file is part of the Medicine Care PMS project.
 *
 * @package    MedicineCare
 * @author     Masud Hossen <https://codecanyon.net/user/ayaantec>
 * @copyright  2025 Masud Hossen (ayaantec)
 * @license    Envato Market Regular/Extended License
 * @version    2.0.0
 * @link       https://codecanyon.net/user/ayaantec
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\Translation;
use App\Services\TranslationExtractorService;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $languages = Language::all();
        return view('admin.languages.index', compact('languages'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.languages.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:10|unique:languages,code',
            'name' => 'required|string|max:255',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'is_active' => 'boolean',
        ]);

        if ($request->hasFile('icon')) {
            $iconPath = $request->file('icon')->store('language-icons', 'public');
            $validated['icon'] = $iconPath;
        }

        Language::create($validated);

        return redirect()->route('admin.languages.index')
            ->with('success', 'Language created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Language $language)
    {
        $translations = Translation::where('language_id', $language->id)
            ->orderBy('key')
            ->paginate(50);

        // Get translation status statistics
        $fallbackLocale = config('app.fallback_locale', 'en');
        $fallbackLanguage = Language::where('code', $fallbackLocale)->first();
        
        $totalKeys = 0;
        $translatedKeys = 0;
        $usingFallback = 0;
        
        if ($fallbackLanguage) {
            // Get all unique keys from fallback language
            $allKeys = Translation::where('language_id', $fallbackLanguage->id)
                ->pluck('key')
                ->unique()
                ->toArray();
            
            $totalKeys = count($allKeys);
            
            // Get translated keys in current language
            $translatedKeys = Translation::where('language_id', $language->id)
                ->whereIn('key', $allKeys)
                ->whereNotNull('value')
                ->where('value', '!=', '')
                ->count();
            
            $usingFallback = $totalKeys - $translatedKeys;
        }
        
        // Also count keys that exist only in current language (not in fallback)
        $uniqueKeys = Translation::where('language_id', $language->id)
            ->whereNotIn('key', $fallbackLanguage ? Translation::where('language_id', $fallbackLanguage->id)->pluck('key') : [])
            ->count();
        
        $translationStatus = [
            'total_keys' => $totalKeys,
            'translated_keys' => $translatedKeys,
            'using_fallback' => $usingFallback,
            'unique_keys' => $uniqueKeys,
            'completion_percentage' => $totalKeys > 0 ? round(($translatedKeys / $totalKeys) * 100, 2) : 0,
        ];

        return view('admin.languages.show', compact('language', 'translations', 'translationStatus'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Language $language)
    {
        return view('admin.languages.edit', compact('language'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Language $language)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:10|unique:languages,code,' . $language->id,
            'name' => 'required|string|max:255',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'is_active' => 'boolean',
        ]);

        if ($request->hasFile('icon')) {
            // Delete old icon if exists
            if ($language->icon && \Storage::disk('public')->exists($language->icon)) {
                \Storage::disk('public')->delete($language->icon);
            }
            $iconPath = $request->file('icon')->store('language-icons', 'public');
            $validated['icon'] = $iconPath;
        }

        $language->update($validated);

        return redirect()->route('admin.languages.index')
            ->with('success', 'Language updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Language $language)
    {
        $language->delete();

        return redirect()->route('admin.languages.index')
            ->with('success', 'Language deleted successfully.');
    }

    /**
     * Store or update translation
     */
    public function storeTranslation(Request $request, Language $language)
    {
        $validated = $request->validate([
            'key' => 'required|string|max:255',
            'value' => 'required|string',
        ]);

        // Auto-extract if key doesn't exist in other languages
        $extractor = app(TranslationExtractorService::class);
        $extractor->autoAddKeys([$validated['key']]);

        Translation::updateOrCreate(
            [
                'language_id' => $language->id,
                'key' => $validated['key'],
            ],
            [
                'value' => $validated['value'],
            ]
        );

        // Clear translation cache
        $this->clearTranslationCache($validated['key'], $language->code);

        return redirect()->back()
            ->with('success', 'Translation saved successfully.');
    }

    /**
     * Update a single translation
     */
    public function updateTranslation(Request $request, Language $language, Translation $translation)
    {
        $validated = $request->validate([
            'value' => 'required|string',
        ]);

        $translation->update([
            'value' => $validated['value'],
        ]);

        // Clear translation cache
        $this->clearTranslationCache($translation->key, $language->code);

        return redirect()->back()
            ->with('success', 'Translation updated successfully.');
    }

    /**
     * Update multiple translations
     */
    public function updateTranslations(Request $request, Language $language)
    {
        $validated = $request->validate([
            'translations' => 'required|array',
            'translations.*.key' => 'required|string',
            'translations.*.value' => 'required|string',
        ]);

        foreach ($validated['translations'] as $translation) {
            Translation::updateOrCreate(
                [
                    'language_id' => $language->id,
                    'key' => $translation['key'],
                ],
                [
                    'value' => $translation['value'],
                ]
            );
            
            // Clear translation cache for each key
            $this->clearTranslationCache($translation['key'], $language->code);
        }

        return redirect()->back()
            ->with('success', 'Translations updated successfully.');
    }

    /**
     * Delete translation
     */
    public function deleteTranslation(Translation $translation)
    {
        $languageId = $translation->language_id;
        $language = $translation->language;
        $key = $translation->key;
        
        $translation->delete();

        // Clear translation cache
        $this->clearTranslationCache($key, $language->code);

        return redirect()->route('admin.languages.show', $languageId)
            ->with('success', 'Translation deleted successfully.');
    }

    /**
     * Clear translation cache for a key
     */
    protected function clearTranslationCache(string $key, string $locale): void
    {
        \Illuminate\Support\Facades\Cache::forget("translation_{$locale}_{$key}");
        
        // Clear group cache
        if (strpos($key, '.') === false) {
            // Simple key - clear '*' group cache
            \Illuminate\Support\Facades\Cache::forget("db_translations_{$locale}_*");
        } else {
            // Grouped key - extract group
            $group = explode('.', $key)[0];
            \Illuminate\Support\Facades\Cache::forget("db_translations_{$locale}_{$group}");
        }
    }

    /**
     * Auto-extract translation keys from views
     */
    public function extractKeys(TranslationExtractorService $extractor)
    {
        $added = $extractor->autoAddKeys();

        return redirect()->back()
            ->with('success', "Extracted and added {$added} new translation keys.");
    }

    /**
     * Clear translation cache for a language
     */
    public function clearCache(Language $language)
    {
        $locale = $language->code;
        
        // Clear all translation-related caches
        // Clear individual key caches
        $translations = Translation::where('language_id', $language->id)->get();
        foreach ($translations as $translation) {
            \Illuminate\Support\Facades\Cache::forget("translation_{$locale}_{$translation->key}");
        }
        
        // Clear group caches - get all unique groups from translation keys
        $groups = Translation::where('language_id', $language->id)
            ->selectRaw("CASE WHEN `key` LIKE '%.%' THEN SUBSTRING_INDEX(`key`, '.', 1) ELSE '*' END as group_name")
            ->distinct()
            ->pluck('group_name');
            
        foreach ($groups as $group) {
            \Illuminate\Support\Facades\Cache::forget("db_translations_{$locale}_{$group}");
        }
        
        // Also clear '*' group cache for simple keys
        \Illuminate\Support\Facades\Cache::forget("db_translations_{$locale}_*");

        return redirect()->back()
            ->with('success', __('Translation cache cleared successfully. Please refresh the page to see updated translations.'));
    }

    /**
     * Clear all caches (optimize, view, cache)
     */
    public function clearAllCache()
    {
        try {
            \Artisan::call('optimize:clear');
            \Artisan::call('view:clear');
            \Artisan::call('cache:clear');
            
            return redirect()->back()
                ->with('success', __('All caches cleared successfully: optimize, view, and cache.'));
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', __('Error clearing caches: ') . $e->getMessage());
        }
    }
}
