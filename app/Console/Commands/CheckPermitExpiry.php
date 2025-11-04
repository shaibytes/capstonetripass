<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Permit;
use App\Models\Driver;
use App\Notifications\DriverNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CheckPermitExpiry extends Command
{
    /**
     * The name and signature of the console command.
     * @var string
     */
    protected $signature = 'permit:check-expiry';

    /**
     * The console command description.
     * @var string
     */
    protected $description = 'Check for expiring/expired permits and notify drivers.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = Carbon::today();
        $currentYear = $today->year;
        $currentMonth = $today->month;

        Log::info("Running Permit Expiry Check for {$today->toDateString()}...");

        // --- January Reminders ---
        if ($currentMonth === 1) { // It's January
            $expiryDateThisYear = Carbon::create($currentYear, 1, 31)->endOfDay();

            // Find active permits expiring this January 31st
            $expiringPermits = Permit::where('status', 'active')
                ->whereDate('expiry_date', $expiryDateThisYear)
                ->with('driver.user') // Eager load for notification
                ->get();

            if ($expiringPermits->isNotEmpty()) {
                $this->info("Found {$expiringPermits->count()} permits expiring on {$expiryDateThisYear->toDateString()}. Sending reminders...");
                foreach ($expiringPermits as $permit) {
                    if ($permit->driver && $permit->driver->user) {
                        $permit->driver->user->notify(new DriverNotification(
                            title: 'Permit Renewal Reminder',
                            message: "Your permit (#{$permit->permit_number}) expires on Jan 31, {$currentYear}. Please apply for renewal soon.",
                            url: route('driver.permit.apply'), // Link to application page
                            icon: 'fa-calendar-times'
                        ));
                         Log::info("Sent renewal reminder to Driver User #{$permit->driver->user->id} for Permit #{$permit->id}");
                    }
                }
            } else {
                 $this->info("No active permits found expiring this January 31st.");
            }
        }

        // --- February Fine Notifications & Status Update ---
        if ($currentMonth >= 2) { // It's February or later
             // Find permits that *should* have been renewed (expired from previous year)
             // AND for which no *new* (current year) permit application exists or is active/paid.
             $lastYear = $currentYear - 1;
             $lastYearExpiry = Carbon::create($currentYear, 1, 31)->endOfDay(); // Jan 31st of CURRENT year

            // Find drivers who had a permit last year...
            $driversWithOldPermits = Driver::whereHas('permits', function ($query) use ($lastYear) {
                $query->where('cycle_year', $lastYear)
                      ->whereIn('status', ['active', 'expired']); // They had a valid permit last year
            })
            // ...but DO NOT have a permit for the CURRENT year that is already approved, scheduled, passed, active etc.
            ->whereDoesntHave('permits', function ($query) use ($currentYear) {
                $query->where('cycle_year', $currentYear)
                      ->whereIn('status', [
                          'pending', 'approved', 'scheduled', 'rescheduled',
                          'passed', 'ready_for_verification', 'active'
                          ]); // Exclude if they have already applied or finished renewal
            })
            ->with('user') // Eager load user for notification
            ->get();


            if ($driversWithOldPermits->isNotEmpty()) {
                 $this->info("Found {$driversWithOldPermits->count()} drivers who haven't renewed for {$currentYear}. Sending fine notifications...");
                 foreach ($driversWithOldPermits as $driver) {
                     if ($driver->user) {
                         // Find the specific expired permit to potentially update its status
                         $expiredPermit = $driver->permits()
                             ->where('cycle_year', $lastYear)
                             ->whereIn('status', ['active', 'expired'])
                             ->first();

                         // Update the status of the old permit to 'expired' if it wasn't already
                         if ($expiredPermit && $expiredPermit->status !== 'expired') {
                             $expiredPermit->update(['status' => 'expired']);
                             Log::info("Marked Permit #{$expiredPermit->id} as expired.");
                         }

                         // Send fine notification
                         $driver->user->notify(new DriverNotification(
                             title: 'Permit Expired - Fine Applicable',
                             message: "Your permit for {$lastYear} has expired. A fine is applicable for late renewal. Please apply for renewal immediately.",
                             url: route('driver.permit.apply'),
                             icon: 'fa-exclamation-triangle'
                         ));
                          Log::info("Sent late renewal/fine notification to Driver User #{$driver->user->id}");
                     }
                 }
            } else {
                 $this->info("No drivers found requiring late renewal fines for {$currentYear}.");
            }
        }

        $this->info('Permit Expiry Check completed.');
        return Command::SUCCESS;
    }
}