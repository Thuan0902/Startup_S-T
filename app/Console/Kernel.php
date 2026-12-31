<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Cleanup analytics data older than 3 days - chạy hàng ngày lúc 2:00 AM
        $schedule->command('analytics:cleanup --days=3')
                 ->dailyAt('02:00')
                 ->withoutOverlapping()
                 ->runInBackground();

        if (config('marketplaces.catalog_endpoint')) {
            $schedule->command('marketplace:sync')
                ->everySixHours()
                ->withoutOverlapping()
                ->runInBackground();
        }

        $schedule->command('price-sync:dispatch')
            ->cron('0 */6 * * *')
            ->withoutOverlapping()
            ->runInBackground();

        $schedule->command('price-sync:dispatch-outbox')
            ->everyMinute()
            ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
