<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],

        // --- Core Events ---
        // Events and Listeners specific to each module (Inventory, Sales, etc.)
        // should primarily be defined within that module's own Service Provider
        // to keep the Core AppServiceProvider clean.
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     *
     * @return bool
     */
    public function shouldDiscoverEvents(): bool
    {
        // Automatically discovers listeners in specified directories.
        return true;
    }

    /**
     * Get the listener directories that should be scanned.
     *
     * @return array
     */
    protected function discoverEventsWithin(): array
    {
        return [
            // FIX: Using base_path() to resolve 'app/Listeners' and 'app/Modules' paths cleanly.
            base_path('app/Listeners'),
            base_path('app/Modules'), // Crucial for scanning all modules for event listeners
        ];
    }
}
    