<?php

namespace App\Console;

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
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Process WhatsApp webhooks every minute
        $schedule->command('whatsapp:webhooks:process')
            ->everyMinute()
            ->name('process_webhooks_via_cron')
            ->withoutOverlapping(1);

        // Process campaigns every 5 minutes
        $schedule->command('whatsapp:campaign:process')
            ->everyFiveMinutes()
            ->name('process_messages_via_cron')
            ->withoutOverlapping(3);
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
