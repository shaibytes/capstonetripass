<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log; // Optional: for debugging

class PassengerNotificationController extends Controller
{
    /**
     * Display a listing of the passenger's notifications.
     */
    public function index()
    {
        $user = Auth::user();

        // Ensure the user is authenticated and has a passenger profile
        if (!$user || !$user->passenger) {
             Log::warning('Attempted to access passenger notifications without being logged in as a passenger.', ['user_id' => $user?->id]);
            // Redirect to login or show an error
            return redirect()->route('login')->withErrors(['error' => 'Please log in as a passenger.']);
        }

        // Fetch paginated notifications (e.g., 15 per page)
        // Note: Laravel's default pagination works well with Inertia
        $notifications = $user->notifications()->paginate(15);

        // Mark all unread notifications associated with this user as read
        $user->unreadNotifications->markAsRead();
        Log::info("Marked notifications as read for User #{$user->id}");

        // Pass the paginated notifications object directly to Inertia
        return Inertia::render('Passenger/Notifications', [
            'notifications' => $notifications,
        ]);
    }
}