<?php

namespace App\Services;

use App\Models\Language;
use App\Models\Translation;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class TranslationExtractorService
{
    /**
     * Extract translatable strings from Blade views
     * Also scans installed modules for translation keys
     */
    public function extractFromViews(): array
    {
        $keys = [];

        // Scan all Blade files
        $viewPaths = [
            resource_path('views'),
        ];

        // Scan core modules
        $coreModulesPath = app_path('Modules');
        if (is_dir($coreModulesPath)) {
            $modules = File::directories($coreModulesPath);
            foreach ($modules as $modulePath) {
                $viewsPath = $modulePath . '/Resources/views';
                if (is_dir($viewsPath)) {
                    $viewPaths[] = $viewsPath;
                }
            }
        }

        // Scan installed modules from Modules/ directory
        $installedModulesPath = base_path('Modules');
        if (is_dir($installedModulesPath)) {
            $modules = File::directories($installedModulesPath);
            foreach ($modules as $modulePath) {
                $viewsPath = $modulePath . '/Resources/views';
                if (is_dir($viewsPath)) {
                    $viewPaths[] = $viewsPath;
                }
                
                // Also extract from module.json if it has translation keys
                $moduleJsonPath = $modulePath . '/module.json';
                if (File::exists($moduleJsonPath)) {
                    $moduleData = json_decode(File::get($moduleJsonPath), true);
                    if (isset($moduleData['translations']) && is_array($moduleData['translations'])) {
                        $keys = array_merge($keys, $moduleData['translations']);
                    }
                }
            }
        }

        foreach ($viewPaths as $path) {
            $files = File::glob($path . '/**/*.blade.php');

            foreach ($files as $file) {
                $content = File::get($file);
                $extracted = $this->extractStrings($content);
                $keys = array_merge($keys, $extracted);
            }
        }

        return array_unique($keys);
    }

    /**
     * Extract strings from content
     */
    protected function extractStrings(string $content): array
    {
        $keys = [];

        // Extract from {{ __('key') }} or {{ __('key', ['param' => 'value']) }}
        preg_match_all("/\{\{\s*__\(['\"]([^'\"]+)['\"]\)\s*\}\}/", $content, $matches);
        if (!empty($matches[1])) {
            $keys = array_merge($keys, $matches[1]);
        }

        // Extract from @lang('key')
        preg_match_all("/@lang\(['\"]([^'\"]+)['\"]\)/", $content, $matches);
        if (!empty($matches[1])) {
            $keys = array_merge($keys, $matches[1]);
        }

        // Extract from trans('key')
        preg_match_all("/trans\(['\"]([^'\"]+)['\"]\)/", $content, $matches);
        if (!empty($matches[1])) {
            $keys = array_merge($keys, $matches[1]);
        }

        // Extract text content from labels, buttons, etc. (simple extraction)
        preg_match_all("/<label[^>]*>([^<]+)<\/label>/i", $content, $matches);
        if (!empty($matches[1])) {
            foreach ($matches[1] as $text) {
                $text = trim(strip_tags($text));
                if (strlen($text) > 2 && strlen($text) < 100) {
                    $keys[] = Str::slug($text, '_');
                }
            }
        }

        return $keys;
    }

    /**
     * Auto-add missing translation keys for all languages
     */
    public function autoAddKeys(array $keys = null): int
    {
        if ($keys === null) {
            $keys = $this->extractFromViews();
        }

        $languages = Language::active()->get();
        $added = 0;

        foreach ($languages as $language) {
            foreach ($keys as $key) {
                // Check if translation already exists
                $exists = Translation::where('language_id', $language->id)
                    ->where('key', $key)
                    ->exists();

                if (!$exists) {
                    Translation::create([
                        'language_id' => $language->id,
                        'key' => $key,
                        'value' => $key, // Default to key itself
                    ]);
                    $added++;
                }
            }
        }

        return $added;
    }

    /**
     * Extract and add keys from a specific view file
     */
    public function extractFromFile(string $filePath): int
    {
        if (!File::exists($filePath)) {
            return 0;
        }

        $content = File::get($filePath);
        $keys = $this->extractStrings($content);

        return $this->autoAddKeys($keys);
    }
}
