<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Models\Driver;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon; // Ensure Carbon is imported
use App\Http\Controllers\Traits\HandlesLocation;
use App\Notifications\DriverNotification; // <-- Import the notification class
use Illuminate\Support\Facades\DB; // <--- Add this line
// *** ADD THIS LINE ***


class FindDriverForBooking implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, HandlesLocation;

    /**
     * Create a new job instance.
     */
    public function __construct(public Booking $booking)
    {
        // Constructor property promotion used
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // --- Make sure relationships needed later are loaded ---
        // Load passenger for potential context, driver for user lookup
        $this->booking->loadMissing('passenger', 'driver.user');

        Log::info("Job started: FindDriverForBooking for Booking #{$this->booking->id}");

        // 1. Check if booking still needs a driver offer
        // Reload booking state from DB to ensure it hasn't changed since dispatch
        $this->booking->refresh();
        if ($this->booking->driver_id || !in_array($this->booking->status, ['pending', 'unassigned'])) {
            Log::info("Booking #{$this->booking->id} already assigned or status not pending/unassigned ('{$this->booking->status}'). Job exiting.");
            return;
        }

        // 2. Define Time Buffer for Conflict Check
        $bufferMinutes = 60;
        $scheduledTime = Carbon::parse($this->booking->scheduled_at); // Already Carbon due to model casting
        $conflictStartTime = $scheduledTime->copy()->subMinutes($bufferMinutes);
        $conflictEndTime = $scheduledTime->copy()->addMinutes($bufferMinutes);

        // 3. Find Potential Drivers
        // Eager load the 'user' relationship to avoid N+1 queries later when notifying
        $availableDrivers = Driver::with('user')
            ->where('available', true)
            ->whereNotNull(['last_known_lat', 'last_known_lng'])
            // ->where('location_updated_at', '>', now()->subMinutes(15)) // Optional
            // TODO: Exclude drivers already offered this booking if needed
            ->get();

        Log::debug("Found " . $availableDrivers->count() . " potentially available drivers for Booking #{$this->booking->id}");

        $suitableDrivers = [];
        foreach ($availableDrivers as $driver) {
            // Skip if driver doesn't have an associated user (needed for notification)
             if (!$driver->user) {
                 Log::warning("Skipping Driver #{$driver->id} - No associated user account found.");
                 continue;
             }

            // 4. Check Schedule Conflicts
            $hasConflict = Booking::where('driver_id', $driver->id)
                ->whereIn('status', ['accepted', 'scheduled', 'en_route_pickup', 'arrived_pickup', 'ongoing']) // Added more active statuses
                ->where(function ($query) use ($conflictStartTime, $conflictEndTime, $scheduledTime) {
                     // Basic overlap check - assumes fixed duration (e.g., bufferMinutes * 2)
                     // A more robust check would estimate duration based on distance/traffic
                     $estimatedEndTime = $scheduledTime->copy()->addMinutes(config('app.booking_estimated_duration', 60)); // Add estimated duration (e.g., 60 mins)

                     // Check if existing booking's START falls within the new booking's buffer
                    $query->whereBetween('scheduled_at', [$conflictStartTime, $conflictEndTime])
                          // Check if existing booking's estimated END falls within the new booking's buffer
                          // Note: This requires an estimated_end_time or similar logic if duration varies
                           // ->orWhereBetween(DB::raw('DATE_ADD(scheduled_at, INTERVAL estimated_duration_minutes MINUTE)'), [$conflictStartTime, $conflictEndTime]) // Example if you store duration
                          // Check if the NEW booking's timespan overlaps with an existing booking
                          ->orWhere(function ($q) use ($scheduledTime, $estimatedEndTime) {
                              $q->where('scheduled_at', '<', $estimatedEndTime) // Existing starts before new ends
                                ->where(DB::raw('DATE_ADD(scheduled_at, INTERVAL ' . config('app.booking_estimated_duration', 60) . ' MINUTE)'), '>', $scheduledTime); // Existing ends after new starts
                          });
                })
                ->exists();


            if (!$hasConflict) {
                // 5. Calculate Distance
                $distanceToPickup = $this->haversineDistance(
                    $driver->last_known_lat,
                    $driver->last_known_lng,
                    $this->booking->pickup_lat,
                    $this->booking->pickup_lng
                );

                // Optional: Add a maximum distance filter
                 $maxDistanceKm = config('app.driver_search_radius_km', 25); // Set max radius in config or .env
                 if ($distanceToPickup <= $maxDistanceKm) {
                     $suitableDrivers[] = [
                         'driver' => $driver, // Driver model includes user relationship
                         'distance' => $distanceToPickup,
                     ];
                     Log::debug("Driver #{$driver->id} is suitable. Distance: {$distanceToPickup} km");
                 } else {
                     Log::debug("Driver #{$driver->id} is too far. Distance: {$distanceToPickup} km (Max: {$maxDistanceKm} km)");
                 }
            } else {
                 Log::debug("Driver #{$driver->id} has a schedule conflict.");
            }
        }

        // 6. Select Nearest Suitable Driver
        if (empty($suitableDrivers)) {
            Log::warning("No suitable drivers found for Booking #{$this->booking->id}. Setting status to 'unassigned'.");
            // Set status to unassigned only if it was pending
             if($this->booking->status === 'pending') {
                 $this->booking->status = 'unassigned';
                 $this->booking->save();
                 Log::info("Booking #{$this->booking->id} status set to unassigned.");
                 // TODO: Notify Passenger that no driver was found?
            }
            // TODO: Notify admin or queue a retry with wider radius/different logic?
            return;
        }

        // Sort drivers by distance (ascending)
        usort($suitableDrivers, fn($a, $b) => $a['distance'] <=> $b['distance']);
        $nearestDriverData = $suitableDrivers[0];
        $offeredDriver = $nearestDriverData['driver']; // Driver model including User relationship

        // 7. Offer Booking & Set Fields
        $this->booking->status = 'offered';
        $this->booking->offered_driver_id = $offeredDriver->id;
        $this->booking->offered_at = now();
        $this->booking->save();

        Log::info("Offered Booking #{$this->booking->id} to Driver #{$offeredDriver->id}. Status set to 'offered'. Distance: {$nearestDriverData['distance']} km");

        // === NOTIFY THE OFFERED DRIVER ===
        $driverUser = $offeredDriver->user; // Get the associated User model (already loaded)
        if ($driverUser) {
            $scheduleTimeFormatted = Carbon::parse($this->booking->scheduled_at)->format('g:i A'); // Format time like 3:15 PM

            $driverUser->notify(new DriverNotification(
                title: 'New Booking Offer!',
                message: "Offer: {$this->booking->pickup_address} to {$this->booking->dropoff_address} at {$scheduleTimeFormatted}. Fare: ₱" . number_format($this->booking->fare, 2),
                url: route('driver.booking.offers'), // Link to the offers page
                icon: 'fa-taxi', // Or fa-route, fa-map-marker-alt
                additionalData: ['booking_id' => $this->booking->id] // Include booking ID for context
            ));
             Log::info("Sent booking offer notification to Driver User #{$driverUser->id} for Booking #{$this->booking->id}");
        } else {
             // This check is slightly redundant due to the check earlier, but good for safety.
             Log::warning("Could not find User for Driver #{$offeredDriver->id} to send booking offer notification.");
        }
        // === END NOTIFICATION ===

    }
}