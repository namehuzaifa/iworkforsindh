<?php

namespace App\Console;

use App\Console\Commands\ResetDB;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        ResetDB::class,
        'App\Console\Commands\UpdateJobStatus',
    ];

    /**
     * Define the application's command schedule.
     *
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('reset:db')->everyMinute();
        // $schedule->command('reset:db')->everyThirtyMinutes();
        $schedule->command('jobs:updatestatus')
            ->dailyAt('13:00')->runInBackground();
        $schedule->command('update:exchange-rates')->daily();
        // Safety net for job alert pushes that were missed or failed.
        $schedule->command('jobs:push-alerts')->everyFiveMinutes()->withoutOverlapping();
        // "Last day to apply" for bookmarked jobs, before the 13:00 UTC expiry run.
        $schedule->command('jobs:last-day-alerts')->dailyAt('09:00')->timezone('Asia/Karachi')->withoutOverlapping();
        // "Your counseling session is today" emails, from 07:00 Pakistan time; hourly so a missed run catches up.
        $schedule->command('counseling:send-reminders')->hourly()->between('7:00', '21:00')->timezone('Asia/Karachi')->withoutOverlapping();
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
