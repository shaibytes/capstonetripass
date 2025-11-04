<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\RideFeedback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Notifications\PassengerBookingNotification;
// No need to import ActivityLogger if using the global activity() helper

class FeedbackController extends Controller
{
    /**
     * Store feedback (rating and comment) for a completed booking.
     */
    public function store(Request $request, Booking $booking)
    {
        $passenger = Auth::user()->passenger;

        // 1. Authorization
        if (!$passenger || $booking->passenger_id !== $passenger->id) {
            return back()->withErrors(['error' => 'You are not authorized to rate this ride.']);
        }

        // 2. Check if already rated
        if ($booking->rating !== null) {
            return back()->withErrors(['error' => 'This ride has already been rated.']);
        }

        // 3. Check status
        if ($booking->status !== 'completed') {
            return back()->withErrors(['error' => 'Cannot rate a ride that is not completed.']);
        }

        // 4. Validate (Only for rating/feedback)
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            // 5. Create Feedback Record
            $feedbackRecord = RideFeedback::create([ // Store the created record
                'booking_id' => $booking->id,
                'passenger_id' => $passenger->id,
                'driver_id' => $booking->driver_id,
                'rating' => $data['rating'],
                'feedback' => $data['feedback'] ?? null,
            ]);

            // 6. Update the booking itself with the rating (Spatie logs this change via the Booking model trait)
            $booking->rating = $data['rating'];
            $booking->save();

            Log::info("Feedback submitted for Booking #{$booking->id} by Passenger #{$passenger->id}");

            // 7. Passenger Notification (remains the same)
            Auth::user()->notify(new PassengerBookingNotification(
                'Thank You for Your Feedback!',
                "Your {$data['rating']}-star rating helps us improve our service.",
                route('passenger.bookings.history'),
                'fa-star'
            ));

            // === 8. ADD CUSTOM AUDIT LOG for Rating ===
            activity()
                ->causedBy(Auth::user()) // The Passenger's User account
                ->performedOn($booking) // Log against the specific Booking
                ->withProperties([      // Store important details
                    'rating_given' => $data['rating'],
                    'feedback_text' => $data['feedback'] ?? null,
                    'rated_driver_id' => $booking->driver_id,
                    'ride_feedback_id' => $feedbackRecord->id // Use the ID from the created record
                ])
                ->log('Passenger Submitted Ride Rating'); // Clear log description
            // === END AUDIT LOG ===

            return redirect()->back()->with('success', 'Thank you for your feedback!');

        } catch (\Exception $e) {
            Log::error("Failed to submit feedback for Booking #{$booking->id}: " . $e->getMessage());
            return back()->withErrors(['error' => 'Server error. Could not save feedback.']);
        }
    }

    /**
     * Store a report for a booking.
     */
    public function report(Request $request, Booking $booking)
    {
        $passenger = Auth::user()->passenger;

        // 1. Authorization
        if (!$passenger || $booking->passenger_id !== $passenger->id) {
            return back()->withErrors(['error' => 'You are not authorized to report this ride.']);
        }

        // 2. Validate
        $data = $request->validate([
            'report_reason' => ['required', 'string', 'max:255'],
            'report_details' => ['required', 'string', 'max:2000'],
        ]);

        try {
            // 3. Find or Create Feedback Record
            $feedbackRecord = RideFeedback::firstOrNew( // Store the record
                ['booking_id' => $booking->id],
                ['passenger_id' => $passenger->id, 'driver_id' => $booking->driver_id]
            );

            // 4. Save Report Details
            $feedbackRecord->report_reason = $data['report_reason'];
            $feedbackRecord->report_details = $data['report_details'];
            if (is_null($feedbackRecord->rating)) {
                 $feedbackRecord->rating = 0; // Or keep null
            }
            $feedbackRecord->save();

            Log::info("Report submitted for Booking #{$booking->id} by Passenger #{$passenger->id}");

            // === 5. ADD CUSTOM AUDIT LOG for Report ===
            activity()
                ->causedBy(Auth::user()) // The Passenger's User account
                ->performedOn($booking) // Log against the specific Booking
                ->withProperties([      // Store important details
                    'report_reason' => $data['report_reason'],
                    'report_details' => $data['report_details'],
                    'reported_driver_id' => $booking->driver_id,
                    'ride_feedback_id' => $feedbackRecord->id // Link to the feedback record
                ])
                ->log('Passenger Safety Report Submitted'); // Clear log description
            // === END AUDIT LOG ===

            return redirect()->back()->with('success', 'Report submitted successfully.');

        } catch (\Exception $e) {
            Log::error("Failed to submit report for Booking #{$booking->id}: " . $e->getMessage());
            return back()->withErrors(['error' => 'Server error. Could not save report.']);
        }
    }
}