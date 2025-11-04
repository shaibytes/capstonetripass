<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule; // <-- Import the Schedule facade
use App\Console\Commands\CheckPermitExpiry; // <-- Make sure to import your command classes
use App\Console\Commands\SendRideReminders; // <-- Make sure to import your command classes

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


// === SCHEDULED TASKS DEFINITIONS ===

Schedule::call(function () {
    // Check permit expiry daily (e.g., at 2 AM server time)
    Schedule::command(CheckPermitExpiry::class)->dailyAt('02:00');
    
    // Send ride reminders every 15 minutes
    Schedule::command(SendRideReminders::class)->everyFifteenMinutes();

})->name('daily_and_ride_schedules'); // Define a unique name for this closure if needed, though for standard scheduling, simply using the commands directly is cleaner.

// Cleaner way without the outer closure (If you have a clean file):
// Schedule::command(CheckPermitExpiry::class)->dailyAt('02:00');
// Schedule::command(SendRideReminders::class)->everyFifteenMinutes();

// ===================================