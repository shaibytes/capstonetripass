<?php

namespace App\Http\Controllers\Inspector; // <-- Make sure namespace is correct

use App\Http\Controllers\Controller; // <-- Use base controller
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log; // Optional: for debugging

class InspectorNotificationController extends Controller // <-- Extend base Controller
{
    /**
     * Display a listing of the inspector's notifications.
     */
    public function index()
    {
        $user = Auth::user();

        // Ensure the user is authenticated and has an inspector profile
        if (!$user || !$user->inspector) {
             Log::warning('Attempted to access inspector notifications without being logged in as an inspector.', ['user_id' => $user?->id]);
            // Redirect to login or show an error
            return redirect()->route('portal')->withErrors(['error' => 'Please log in as an inspector.']); // Redirect to portal login
        }

        // Fetch paginated notifications for the User
        $notifications = $user->notifications()->paginate(15);

        // Mark all unread notifications associated with this user as read
        $user->unreadNotifications->markAsRead();
        Log::info("Marked notifications as read for Inspector User #{$user->id}");

        // Pass the paginated notifications object directly to Inertia
        return Inertia::render('Inspector/Notifications', [
            'notifications' => $notifications,
        ]);
    }
}