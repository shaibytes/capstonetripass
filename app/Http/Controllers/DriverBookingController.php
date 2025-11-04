<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Jobs\FindDriverForBooking;
use App\Events\BookingStatusUpdated;
use App\Notifications\PassengerBookingNotification; // <-- Added this line
use Carbon\Carbon;

class DriverBookingController extends Controller
{
    // offers() method (No changes)
   public function offers()
    {
        $driver = Auth::user()->driver;
        if (!$driver) { abort(403, 'User is not a driver.'); }
        $offeredBookings = Booking::where('offered_driver_id', $driver->id)
                                    ->where('status', 'offered')
                                    ->with('passenger:id,first_name,last_name,contact_number')
                                    ->orderBy('scheduled_at', 'asc')
                                    ->get();
        return Inertia::render('Driver/BookingOffers', ['offers' => $offeredBookings]);
    }

    // accept() method (MODIFIED to add notification and audit log)
    public function accept(Request $request, Booking $booking)
    {
        $driver = Auth::user()->driver;
        if (!$driver) { return back()->withErrors(['error' => 'User is not a driver.']); }

        DB::beginTransaction();
        try {
            // Eager load passenger user for notification
            $bookingToAccept = Booking::with('passenger.user')->lockForUpdate()->find($booking->id);

            if ($bookingToAccept->status !== 'offered') {
                DB::rollBack();
                return redirect()->route('driver.booking.offers')->withErrors(['error' => 'This booking offer is no longer available.']);
            }
            if ($bookingToAccept->offered_driver_id !== $driver->id) {
                DB::rollBack();
                return redirect()->route('driver.booking.offers')->withErrors(['error' => 'This booking offer was not assigned to you.']);
            }

            // Update booking (Spatie logs status/driver_id change via trait)
            $bookingToAccept->driver_id = $driver->id;
            $bookingToAccept->status = 'accepted';
            $bookingToAccept->accepted_at = now();
            $bookingToAccept->offered_driver_id = null;
            $bookingToAccept->offered_at = null;
            $bookingToAccept->save();
            DB::commit();

            Log::info("Driver #{$driver->id} accepted Booking #{$bookingToAccept->id}.");
            event(new BookingStatusUpdated($bookingToAccept, 'accepted_at'));

            // === Passenger Notification ===
            if ($bookingToAccept->passenger && $bookingToAccept->passenger->user) {
                $passenger = $bookingToAccept->passenger->user;
                $driverName = $driver->first_name . ' ' . $driver->last_name;
                $passenger->notify(new PassengerBookingNotification(
                    'Driver Assigned',
                    "{$driverName} has been assigned to your ride to {$bookingToAccept->dropoff_address}.",
                    route('passenger.booking.show', $bookingToAccept->id),
                    'fa-user-check'
                ));
            } else {
                 Log::warning("Could not notify passenger for Booking #{$bookingToAccept->id} - Passenger/User relation missing.");
            }
            // === END Passenger Notification ===

            // === ADD CUSTOM AUDIT LOG (Accept) ===
            activity()
                ->causedBy(Auth::user()) // The Driver's User account
                ->performedOn($bookingToAccept) // Log against the booking
                ->log('Booking Offer Accepted'); // Clear log description
            // === END AUDIT LOG ===

            return redirect()->route('driver.booking.offers')->with('success', 'Booking accepted!');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error accepting Booking #{$booking->id} by Driver #{$driver->id}: " . $e->getMessage());
            return redirect()->route('driver.booking.offers')->withErrors(['error' => 'Could not accept the booking due to a server error.']);
        }
    } 
    

    // reject() method (MODIFIED to add audit log)
    public function reject(Request $request, Booking $booking)
    {
        $driver = Auth::user()->driver;
        if (!$driver) { return redirect()->route('driver.booking.offers')->withErrors(['error' => 'User is not a driver.']); }

        DB::beginTransaction();
        try {
            $bookingToReject = Booking::lockForUpdate()->find($booking->id);

            if ($bookingToReject->status !== 'offered') {
                 DB::rollBack();
                return redirect()->route('driver.booking.offers')->withErrors(['error' => 'This booking offer is no longer available to reject.']);
            }
            if ($bookingToReject->offered_driver_id !== $driver->id) {
                 DB::rollBack();
                return redirect()->route('driver.booking.offers')->withErrors(['error' => 'This booking offer was not assigned to you.']);
            }

            // Update booking (Spatie logs status change via trait)
            $bookingToReject->status = 'unassigned';
            $bookingToReject->offered_driver_id = null;
            $bookingToReject->offered_at = null;
            $bookingToReject->save();
            DB::commit();

            Log::info("Driver #{$driver->id} rejected Booking #{$bookingToReject->id}.");

            // Re-queue the job
            FindDriverForBooking::dispatch($bookingToReject)->delay(now()->addSeconds(10));
            Log::info("Re-dispatched FindDriverForBooking job for Booking #{$bookingToReject->id}.");

            // === ADD CUSTOM AUDIT LOG (Reject) ===
            activity()
                ->causedBy(Auth::user()) // The Driver's User account
                ->performedOn($bookingToReject) // Log against the booking
                ->log('Booking Offer Rejected'); // Clear log description
            // === END AUDIT LOG ===

            return redirect()->route('driver.booking.offers')->with('success', 'Booking rejected.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error rejecting Booking #{$booking->id} by Driver #{$driver->id}: " . $e->getMessage());
            return redirect()->route('driver.booking.offers')->withErrors(['error' => 'Could not reject the booking due to a server error.']);
        }
    }

    // schedule() method (No changes)
    public function schedule()
    {
        // 1. Get the authenticated driver
        $driver = Auth::user()->driver;
        if (!$driver) {
            abort(403, 'User is not a driver.');
        }

        // 2. Define statuses for each list
        $upcomingStatuses = ['accepted', 'scheduled'];
        $pastStatuses = ['completed', 'cancelled_by_passenger', 'cancelled_by_driver'];
        $activeStatuses = ['en_route_pickup', 'arrived_pickup', 'ongoing', 'arrived_destination'];

        // 3. Query for Upcoming Rides
        $upcomingRides = Booking::where('driver_id', $driver->id)
            ->whereIn('status', $upcomingStatuses)
            ->with('passenger:id,first_name,last_name,contact_number') // Kept your passenger load
            ->orderBy('scheduled_at', 'asc') // Show soonest ride first
            ->get();

        // 4. Query for Past Rides
        $pastRides = Booking::where('driver_id', $driver->id)
            ->whereIn('status', $pastStatuses)
            ->with('passenger:id,first_name,last_name,contact_number')
            ->orderBy('created_at', 'desc') // Show most recent past ride first
            ->get();

        // 5. Check for an active ride
        $hasActiveRide = Booking::where('driver_id', $driver->id)
            ->whereIn('status', $activeStatuses)
            ->exists(); // exists() is more efficient

        // 6. Recalculate summary stats based *only* on upcoming rides
        $now = Carbon::now();
        $todayRides = $upcomingRides->filter(fn($ride) => Carbon::parse($ride->scheduled_at)->isToday())->count();
        $thisWeekRides = $upcomingRides->filter(fn($ride) => Carbon::parse($ride->scheduled_at)->isSameWeek($now))->count();
        $expectedEarnings = $upcomingRides->sum('fare');

        $summary = [
            'today_rides' => $todayRides,
            'this_week_rides' => $thisWeekRides,
            'expected_earnings' => number_format($expectedEarnings, 2, '.', ''),
        ];

        // 7. Render the Inertia page with the new props
        return Inertia::render('Driver/Schedule', [ // Or 'Driver/MySchedule' if that's the file name
            'upcomingRides' => $upcomingRides, // Replaced 'upcomingSchedule'
            'pastRides' => $pastRides,       // New prop
            'hasActiveRide' => $hasActiveRide,
            'summary' => $summary,
        ]);
    }

    // showActiveRide() method (No changes)
    public function showActiveRide()
    {
        $driver = Auth::user()->driver;
        if (!$driver) { abort(403, 'User is not a driver.'); }

        $activeStatuses = ['en_route_pickup', 'arrived_pickup', 'ongoing', 'arrived_destination'];
        $upcomingStatuses = ['accepted', 'scheduled'];

        $activeBooking = Booking::where('driver_id', $driver->id)->whereIn('status', $activeStatuses)->with('passenger:id,first_name,last_name,contact_number')->orderBy('scheduled_at', 'asc')->first();
        
        if (!$activeBooking) {
             $activeBooking = Booking::where('driver_id', $driver->id)->whereIn('status', $upcomingStatuses)->with('passenger:id,first_name,last_name,contact_number')->orderBy('scheduled_at', 'asc')->first();
        }
        if (!$activeBooking) {
            return redirect()->route('driver.schedule');
        }
        return Inertia::render('Driver/ActiveRide', ['booking' => $activeBooking]);
    }

    // === METHOD WITH CHANGES (MODIFIED to add notifications) ===
    /**
     * Helper function to authorize driver and update status.
     */
    private function updateBookingStatus(Booking $booking, string $newStatus, string $timestampField = null)
    {
        $driver = Auth::user()->driver;

        // 1. Authorization check
        if ($booking->driver_id !== $driver->id) {
            Log::warning("Driver #{$driver->id} unauthorized status update on Booking #{$booking->id}");
            return redirect()->back()->withErrors(['error' => 'You are not authorized for this booking.']);
        }
        
        // 2. TODO: Add status logic validation (e.g., prevent skipping steps)

        DB::beginTransaction();
        try {
            $booking->status = $newStatus;
            if ($timestampField) { $booking->$timestampField = now(); }
            $booking->save();
            DB::commit();

            Log::info("Booking #{$booking->id} status updated to '{$newStatus}' by Driver #{$driver->id}.");

            // 3. Broadcast the event
            event(new BookingStatusUpdated($booking, $timestampField));

            // === 4. NEW: SEND DATABASE NOTIFICATION TO PASSENGER ===
            $passenger = $booking->passenger->user; // Get the User model for the passenger
            $driverName = $driver->first_name;

            $notificationData = match($newStatus) {
                'en_route_pickup' => [
                    'title'   => 'Your driver is on the way!',
                    'message' => "{$driverName} is heading to your pickup location.",
                    'icon'    => 'fa-route'
                ],
                'arrived_pickup' => [
                    'title'   => 'Your driver has arrived',
                    'message' => "{$driverName} is at your pickup location.",
                    'icon'    => 'fa-map-marker-alt'
                ],
                'ongoing' => [
                    'title'   => 'Your ride has started',
                    'message' => "Enjoy your trip to {$booking->dropoff_address}.",
                    'icon'    => 'fa-car'
                ],
                'completed' => [
                    'title'   => 'Trip Completed',
                    'message' => "Your trip has been completed. Total fare: ₱{$booking->fare}",
                    'icon'    => 'fa-flag-checkered'
                ],
                'cancelled_by_driver' => [
                    'title'   => 'Ride Cancelled',
                    'message' => "Unfortunately, {$driverName} had to cancel your ride.",
                    'icon'    => 'fa-times-circle'
                ],
                // Default case: do not send a notification
                default => null 
            };

            if ($notificationData) {
                $passenger->notify(new PassengerBookingNotification(
                    $notificationData['title'],
                    $notificationData['message'],
                    route('passenger.booking.show', $booking->id),
                    $notificationData['icon']
                ));
            }
            // === END OF NEW NOTIFICATION LOGIC ===

            // --- 5. REDIRECT LOGIC UPDATED ---
            // If the ride is finished (completed or cancelled), go back to the main schedule page.
            if ($newStatus === 'completed' || $newStatus === 'cancelled_by_driver') {
                return redirect()->route('driver.schedule')->with('success', "Ride {$newStatus}!");
            }
            
            // Otherwise, stay on the active ride page to show the next step
            return redirect()->route('driver.ride.active')->with('success', "Ride status updated to {$newStatus}!");
            // --- END OF UPDATE ---

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to update Booking #{$booking->id} status: " . $e->getMessage());
            return redirect()->back()->withErrors(['error' => 'Failed to update status.']);
        }
    }
    // === END OF CHANGES ===

    // (startPickup, arriveAtPickup, beginRide, arriveAtDestination, completeRide, cancelRide methods)
    // ... These methods call the helper above and remain unchanged ...
    public function startPickup(Booking $booking) { return $this->updateBookingStatus($booking, 'en_route_pickup', 'en_route_pickup_at'); } // Note: No timestamp for en_route_pickup in DB? Added one.
    public function arriveAtPickup(Booking $booking) { return $this->updateBookingStatus($booking, 'arrived_pickup', 'arrived_pickup_at'); } // Note: No timestamp for arrived_pickup in DB? Added one.
    public function beginRide(Booking $booking) { return $this->updateBookingStatus($booking, 'ongoing', 'ongoing_at'); }
    public function arriveAtDestination(Booking $booking) { return $this->updateBookingStatus($booking, 'arrived_destination', 'arrived_destination_at'); } // Note: No timestamp for arrived_destination in DB? Added one.
    public function completeRide(Booking $booking) { return $this->updateBookingStatus($booking, 'completed', 'completed_at'); }
    public function cancelRide(Request $request, Booking $booking) { 
        $booking->cancellation_reason = $request->input('reason', 'Cancelled by driver'); 
        // Need to save the reason before calling updateBookingStatus if not done inside
        $booking->save(); 
        return $this->updateBookingStatus($booking, 'cancelled_by_driver', 'cancelled_at'); 
    }
}