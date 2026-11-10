<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Spatie\Backup\Events\BackupWasSuccessful;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public const LAST_SUCCESSFUL_BACKUP_CACHE_KEY = 'system.last_successful_backup';

    public function boot(): void
    {
        // Feeds the System Health page's "last successful backup" row —
        // see SystemHealthController.
        Event::listen(BackupWasSuccessful::class, function () {
            Cache::forever(self::LAST_SUCCESSFUL_BACKUP_CACHE_KEY, now());
        });
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
