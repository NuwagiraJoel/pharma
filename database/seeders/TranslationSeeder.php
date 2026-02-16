<?php

namespace Database\Seeders;

use App\Models\Language;
use App\Models\Translation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class TranslationSeeder extends Seeder
{
    public function run(): void
    {
        $dataPath = database_path('seeders/data');
        $keysPath = $dataPath . '/translation_keys.json';
        $bnPath = $dataPath . '/translations_bn.json';
        $hiPath = $dataPath . '/translations_hi.json';

        if (!File::exists($keysPath)) {
            return;
        }

        $keys = json_decode(File::get($keysPath), true) ?: [];
        $bn = File::exists($bnPath) ? (json_decode(File::get($bnPath), true) ?: []) : [];
        $hi = File::exists($hiPath) ? (json_decode(File::get($hiPath), true) ?: []) : [];

        $languages = Language::whereIn('code', ['en', 'bn', 'hi'])->get();

        foreach ($languages as $language) {
            foreach ($keys as $key) {
                $value = $key;
                if ($language->code === 'bn') {
                    $value = $bn[$key] ?? $key;
                } elseif ($language->code === 'hi') {
                    $value = $hi[$key] ?? $key;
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
            }
        }
    }
}
