<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();

        $schedule->command('schedule:heartbeat')->everyMinute();
        $schedule->command('chat:handover-due')->everyMinute();
        $schedule->command('notifications:send-due')->everyFifteenMinutes();
        $schedule->command('workflows:process-due')->everyFifteenMinutes();

        $schedule->command('workers:expiry-check')->daily();
        $schedule->command('marketing:process-campaigns')->everyFifteenMinutes();

        $schedule->command('backup:run --only-db')->dailyAt('02:00');
        $schedule->command('backup:clean')->dailyAt('02:30');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
