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
        $schedule->call('App\Http\Controllers\MeterReadingController@call_reading_api')->everyTwoMinutes()->emailOutputOnFailure('nouman.hmnt@gmail.com');
    $schedule->call('App\Http\Controllers\MeterReadingController@update_reading_to_sql_server')->everyFiveMinutes()->emailOutputOnFailure('nouman.hmnt@gmail.com');
    $schedule->call('App\Http\Controllers\MeterAnalysisController@processPendingMeterReadings')
    ->everyMinute()
    ->emailOutputOnFailure('nouman.hmnt@gmail.com');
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
