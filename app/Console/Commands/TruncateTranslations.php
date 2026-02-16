<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Translation;
use App\Models\Language;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class TruncateTranslations extends Command
{
    protected $signature = 'translations:truncate 
                            {--force : Force truncation without confirmation}
                            {--check : Only check for hardcoded references without truncating}';
    
    protected $description = 'Truncate (empty) all translations while keeping languages table intact. Use --check to scan for hardcoded references first.';

    public function handle()
    {
        if ($this->option('check')) {
            $this->checkHardcodedReferences();
            return 0;
        }

        if (!$this->option('force') && !app()->runningUnitTests()) {
            if (!$this->confirm('⚠️  WARNING: This will delete ALL translation data from the translations table. Languages will remain intact. Continue?')) {
                $this->info('Operation cancelled.');
                return 0;
            }
        }

        $this->info('Checking for hardcoded references...');
        $this->checkHardcodedReferences();

        if (!$this->option('force') && !app()->runningUnitTests()) {
            if (!$this->confirm('Proceed with truncation?')) {
                $this->info('Operation cancelled.');
                return 0;
            }
        }

        $this->info('Truncating translations table...');
        
        DB::beginTransaction();
        try {
            $count = Translation::count();
            Translation::truncate();
            
            // Clear all translation caches
            Cache::flush();
            
            DB::commit();
            
            $this->info("✅ Successfully truncated {$count} translation records.");
            $this->info('✅ Translation cache cleared.');
            $this->info('');
            $this->info('Next steps:');
            $this->info('1. Run: php artisan optimize:clear');
            $this->info('2. Run: php artisan view:clear');
            $this->info('3. Run: php artisan cache:clear');
            $this->info('4. Start re-translating your keys using the Language Management UI.');
            
            return 0;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('❌ Error truncating translations: ' . $e->getMessage());
            return 1;
        }
    }

    protected function checkHardcodedReferences()
    {
        $this->info('Scanning for potential hardcoded translation references...');
        $this->info('');
        
        // Check for common patterns that might cause issues
        $patterns = [
            'trans(' => 'trans() function calls',
            '@lang(' => '@lang directive',
            '__(' => '__() helper calls',
        ];
        
        $issues = [];
        $viewPath = resource_path('views');
        $appPath = app_path();
        
        foreach ($patterns as $pattern => $description) {
            $this->line("Checking for {$description}...");
            
            // Search in views
            $viewFiles = glob($viewPath . '/**/*.blade.php');
            foreach ($viewFiles as $file) {
                $content = file_get_contents($file);
                if (strpos($content, $pattern) !== false) {
                    $issues[] = [
                        'file' => str_replace(base_path(), '', $file),
                        'pattern' => $pattern,
                        'description' => $description,
                    ];
                }
            }
            
            // Search in app directory
            $appFiles = glob($appPath . '/**/*.php');
            foreach ($appFiles as $file) {
                $content = file_get_contents($file);
                if (strpos($content, $pattern) !== false && strpos($content, 'Translation') !== false) {
                    $issues[] = [
                        'file' => str_replace(base_path(), '', $file),
                        'pattern' => $pattern,
                        'description' => $description,
                    ];
                }
            }
        }
        
        if (empty($issues)) {
            $this->info('✅ No obvious hardcoded translation references found.');
            $this->info('   (Note: This is a basic scan. Review your code manually for safety.)');
        } else {
            $this->warn('⚠️  Found files with translation references:');
            foreach (array_unique(array_column($issues, 'file')) as $file) {
                $this->line("   - {$file}");
            }
            $this->info('');
            $this->info('💡 Tip: These files use translation helpers, which is good!');
            $this->info('   Just make sure all visible text strings use __() helper.');
        }
        
        $this->info('');
        
        // Check languages table
        $languages = Language::count();
        $this->info("Languages in database: {$languages}");
        
        if ($languages > 0) {
            $this->info('✅ Languages table is intact.');
        } else {
            $this->warn('⚠️  No languages found in database. You may need to seed languages first.');
        }
    }
}
