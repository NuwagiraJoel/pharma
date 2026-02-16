<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class MultiStoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $providerPath = $this->resolveProviderPath();
        if (!$providerPath) {
            return;
        }

        require_once $providerPath;

        if (class_exists(\Modules\MultiStore\Providers\MultiStoreServiceProvider::class)) {
            $this->app->register(\Modules\MultiStore\Providers\MultiStoreServiceProvider::class);
        }
    }

    protected function resolveProviderPath(): ?string
    {
        $candidates = [
            base_path('Modules/MultiStore/Providers/MultiStoreServiceProvider.php'),
            base_path('app/Modules/MultiStore/Providers/MultiStoreServiceProvider.php'),
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
