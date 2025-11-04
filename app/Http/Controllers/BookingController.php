<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\HandlesLocation;
use App\Models\Booking;
use App\Models\Driver; // Still needed for potential future assignment
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log; // <-- Make sure Log facade is imported
use Inertia\Inertia;
use Carbon\Carbon; // Make sure Carbon is imported
use App\Jobs\FindDriverForBooking;
use App\Notifications\PassengerBookingNotification; // <-- Added this line
// *** ADD THIS LINE ***

class BookingController extends Controller
{
    use HandlesLocation;

    /**
     * Display a listing of the passenger's bookings.
     * NEW METHOD
     */
    public function index()
    {
        $passenger = Auth::user()->passenger;
        if (!$passenger) {
            // Or redirect to login with an error
            abort(403, 'User is not a passenger.');
        }

        // Fetch bookings for the logged-in passenger
        // Load driver details if present, order by most recent first
        $bookings = Booking::where('passenger_id', $passenger->id)
                            ->with('driver:id,first_name,last_name') // Only load necessary driver fields
                            ->orderBy('created_at', 'desc') // Show newest bookings first
                            ->get(); // Consider using paginate() for many bookings

        return Inertia::render('Passenger/BookingHistory', [
            'bookings' => $bookings,
        ]);
    }


    /**
     * Show the booking creation page.
     */
    public function create()
    {
        // This method might not be needed if the dashboard handles booking creation directly
        return Inertia::render('Passenger/BookRide', [ // Or redirect to dashboard?
            'geoapifyApiKey' => env('GEOAPIFY_API_KEY'),
            'mapCenter' => [
                'lat' => 9.2711, // Approximate latitude for Cantilan
                'lng' => 125.9750 // Approximate longitude for Cantilan
            ],
        ]);
    }

    /**
     * Store a newly created booking in storage.
     */
    public function store(Request $request)
    {
        $passenger = Auth::user()->passenger;
        if (!$passenger) {
            return back()->withErrors(['error' => 'User is not a passenger.']);
        }

        $data = $request->validate([
            'pickup_lat' => ['required', 'numeric', 'min:-90', 'max:90'],
            'pickup_lng' => ['required', 'numeric', 'min:-180', 'max:180'],
            'pickup_address' => ['required', 'string', 'max:255'],
            'dropoff_lat' => ['required', 'numeric', 'min:-90', 'max:90'],
            'dropoff_lng' => ['required', 'numeric', 'min:-180', 'max:180'],
            'dropoff_address' => ['required', 'string', 'max:255'],
            'scheduled_at' => [
                'required',
                'date',
                // --- REVISED VALIDATION RULE ---
                function ($attribute, $value, $fail) {
                    $appTimezone = config('app.timezone', 'UTC'); // Get timezone, default to UTC
                    try {
                        $scheduledTime = Carbon::parse($value, $appTimezone);
                        $currentTime = now($appTimezone);

                        // Check if time is in the past (allow a small buffer like 1 minute for processing)
                        if ($scheduledTime->lt($currentTime->subMinute())) {
                            Log::warning('Validation Failed: Time is in the past based on comparison.', [
                                'scheduled' => $scheduledTime->toIso8601String(),
                                'current' => $currentTime->toIso8601String(),
                                'timezone' => $appTimezone
                            ]);
                            $fail('The selected pickup time cannot be in the past.');
                            return;
                        }

                        // Check if time is at least 60 minutes away
                        $minutesDifference = $currentTime->diffInMinutes($scheduledTime, false); // Get signed difference
                         // If scheduledTime is in the future, minutesDifference will be positive
                        if ($minutesDifference < 60) {
                            Log::warning('Validation Failed: Time is less than 60 minutes away.', ['diff' => $minutesDifference]);
                            $fail('The pickup time must be at least 1 hour from now.');
                        }
                    } catch (\Exception $e) {
                         Log::error("Failed to parse scheduled_at value: {$value}. Error: " . $e->getMessage());
                         $fail('The selected pickup time is not a valid date/time format.');
                     }
                },
                // --- END OF REVISED RULE ---
            ],
            'seats' => ['required', 'integer', 'min:1', 'max:4'],
            'distance_km' => ['required', 'numeric', 'min:0'], // Validate distance from request
            'fare' => ['required', 'numeric', 'min:0'], // Validate fare from request
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        // --- Location Validation (Keep as is) ---
        if (!$this->isLocationInCantilan($data['pickup_lat'], $data['pickup_lng'])) {
             return back()->withErrors(['pickup_lat' => 'Pickup location must be within Cantilan.'])->withInput();
         }
        if (!$this->isLocationInCarcanmadcarlan($data['dropoff_lat'], $data['dropoff_lng'])) {
             return back()->withErrors(['dropoff_lat' => 'Dropoff location must be within CARCANMADCARLAN area.'])->withInput();
         }

        // --- Create Booking ---
        try {
            $appTimezone = config('app.timezone', 'UTC');
            // Parse scheduled_at ensuring it uses the application's timezone
            $scheduledAtCarbon = Carbon::parse($data['scheduled_at'], $appTimezone);

            $booking = Booking::create([
                'passenger_id' => $passenger->id,
                'driver_id' => null, // Driver assigned later by the job
                'status' => 'pending', // Initial status
                'pickup_lat' => $data['pickup_lat'],
                'pickup_lng' => $data['pickup_lng'],
                'pickup_address' => $data['pickup_address'],
                'dropoff_lat' => $data['dropoff_lat'],
                'dropoff_lng' => $data['dropoff_lng'],
                'dropoff_address' => $data['dropoff_address'],
                'distance_km' => round($data['distance_km'], 2), // Use distance from request
                'fare' => round($data['fare'], 2), // Use fare from request
                'seats' => $data['seats'],
                'notes' => $data['notes'],
                'booked_at' => now(), // Set when the record is created
                'scheduled_at' => $scheduledAtCarbon, // Store the parsed Carbon instance
                'payment_method' => 'cash', // Default or get from request if needed
            ]);

            // --- Dispatch the Job ---
            FindDriverForBooking::dispatch($booking);
            Log::info("Booking #{$booking->id} created. Dispatched FindDriverForBooking job.");
            // --- End Dispatch ---

            // === ADDED THIS NOTIFICATION ===
            Auth::user()->notify(new PassengerBookingNotification(
                'Booking Confirmed', // Title
                "We're finding a driver for your ride to {$booking->dropoff_address}.", // Message
                route('passenger.booking.show', $booking->id), // Link
                'fa-check-circle' // Icon
            ));
            // === END OF NOTIFICATION ===

            // Redirect to the booking status page
            return redirect()->route('passenger.booking.show', $booking->id)
                ->with('success', 'Booking requested! Searching for available drivers...');

        } catch (\Exception $e) {
             Log::error('Booking creation failed: ' . $e->getMessage(), ['exception' => $e]);
             return back()->withErrors(['error' => 'Failed to create booking due to a server error. Please try again.'])->withInput();
         }
    }


    /**
     * Display the specified booking.
     */
    public function show(Booking $booking)
    {
        $passenger = Auth::user()->passenger;
        if (!$passenger) { abort(403, 'User is not a passenger.'); }
        if ($booking->passenger_id !== $passenger->id) { abort(403, 'Unauthorized access to booking.'); }

        // Load the driver relationship along with the driver's user details if driver_id is not null
        $booking->load(['driver' => function ($query) {
            $query->select('id', 'user_id', 'first_name', 'last_name', 'available', 'last_known_lat', 'last_known_lng', 'contact_number','profile_photo_path'); // Select necessary fields
        }]);

        return Inertia::render('Passenger/BookingStatus', [
            'booking' => $booking,
            // Pass necessary config/env variables if needed by the component
            // 'pusherKey' => config('broadcasting.connections.pusher.key'),
            // 'pusherCluster' => config('broadcasting.connections.pusher.options.cluster'),
        ]);
    }

     /**
     * Cancel a booking (by passenger).
     * NEW METHOD
     */
    public function cancel(Request $request, Booking $booking)
    {
        $passenger = Auth::user()->passenger;
        if (!$passenger || $booking->passenger_id !== $passenger->id) {
            return back()->withErrors(['error' => 'You are not authorized to cancel this booking.']);
        }

        // Define statuses where cancellation is allowed by passenger
        $cancellableStatuses = ['pending', 'offered', 'accepted', 'scheduled', 'unassigned', 'en_route_pickup'];

        if (!in_array($booking->status, $cancellableStatuses)) {
            return back()->withErrors(['error' => 'This booking cannot be cancelled at its current stage.']);
        }

        try {
            $booking->status = 'cancelled_by_passenger';
            $booking->cancelled_at = now();
            $booking->cancellation_reason = $request->input('reason', 'Cancelled by passenger'); // Optional reason
            $booking->save();

            // Optionally notify the assigned/offered driver if there was one
            // event(new BookingCancelledByPassenger($booking)); // You'd need to create this event

            Log::info("Booking #{$booking->id} cancelled by Passenger #{$passenger->id}.");

            return redirect()->route('passenger.bookings.history')->with('success', 'Booking cancelled successfully.');

        } catch (\Exception $e) {
            Log::error("Failed to cancel Booking #{$booking->id} by Passenger #{$passenger->id}: " . $e->getMessage());
            return back()->withErrors(['error' => 'Could not cancel the booking due to a server error.']);
        }
    }

}