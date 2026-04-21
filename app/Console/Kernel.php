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
        Commands\DemoCron::class,
    ];
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('openai:cron')->everyMinute();

        $schedule->command('chat:reset-limits')->dailyAt('00:00');
        
        // Update student learning feedback daily at 12:00:00
        // Note: You need to implement logic to get all students and update them
        // For now, this is a placeholder. You can call it manually for specific students
        // Example: php artisan learning:update-feedback {idStudent} {idStudentCode}
        // $schedule->command('learning:update-feedback --all')->dailyAt('12:00');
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
