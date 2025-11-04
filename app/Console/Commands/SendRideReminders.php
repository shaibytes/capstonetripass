<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Booking;
use App\Notifications\DriverNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache; // For preventing duplicate notifications

class SendRideReminders extends Command
{
    /**
     * The name and signature of the console command.
     * @var string
     */
    protected $signature = 'reminders:send-rides';

    /**
     * The console command description.
     * @var string
     */
    protected $description = 'Send reminders to drivers for upcoming scheduled rides.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now();
        $reminderWindowStart = $now->copy()->addMinutes(30);
        $reminderWindowEnd = $now->copy()->addMinutes(45);

        Log::info("Running Ride Reminder Check between {$reminderWindowStart->toTimeString()} and {$reminderWindowEnd->toTimeString()}...");

        $upcomingBookings = Booking::whereIn('status', ['accepted', 'scheduled'])
            ->whereBetween('scheduled_at', [$reminderWindowStart, $reminderWindowEnd])
            ->with('driver.user', 'passenger:id,first_name,last_name') // Eager load needed info
            ->get();

        if ($upcomingBookings->isEmpty()) {
            $this->info('No upcoming bookings found in the reminder window.');
            return Command::SUCCESS;
        }

        $this->info("Found {$upcomingBookings->count()} upcoming bookings. Sending reminders...");

        foreach ($upcomingBookings as $booking) {
            // Prevent sending multiple reminders using Cache
            $cacheKey = "ride_reminder_sent_{$booking->id}";
            if (Cache::has($cacheKey)) {
                Log::info("Reminder already sent for Booking #{$booking->id}. Skipping.");
                continue; // Skip if reminder already sent recently
            }

            if ($booking->driver && $booking->driver->user) {
                $driverUser = $booking->driver->user;
                $passengerName = $booking->passenger->first_name ?? 'Passenger'; // Use passenger name if available
                $pickupTime = Carbon::parse($booking->scheduled_at)->format('g:i A'); // Format time e.g., 5:30 PM

                $driverUser->notify(new DriverNotification(
                    title: 'Upcoming Ride Reminder',
                    message: "Reminder: Pickup for {$passengerName} at {$booking->pickup_address} is scheduled for {$pickupTime}.",
                    url: route('driver.ride.active'), // Link to active ride or schedule page
                    icon: 'fa-clock',
                    additionalData: ['booking_id' => $booking->id]
                ));

                // Mark reminder as sent in cache for 1 hour to prevent duplicates
                Cache::put($cacheKey, true, now()->addHour());
                 Log::info("Sent ride reminder to Driver User #{$driverUser->id} for Booking #{$booking->id}");

            } else {
                 Log::warning("Cannot send reminder for Booking #{$booking->id}. Missing Driver or User relationship.");
            }
        }

        $this->info('Ride Reminder Check completed.');
        return Command::SUCCESS;
    }
}