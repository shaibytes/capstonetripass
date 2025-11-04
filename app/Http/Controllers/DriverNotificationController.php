<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth; // <-- Add this
use Inertia\Inertia; // <-- Add this

class DriverNotificationController extends Controller
{
    /**
     * Display a paginated list of the driver's notifications.
     */
    public function index()
    {
        $user = Auth::user();
        
        // 1. Mark all unread notifications as read
        $user->unreadNotifications->markAsRead();
        
        // 2. Get all notifications (paginated)
        $notifications = $user->notifications()->paginate(15);
        
        // 3. Pass them to the Vue component
        return Inertia::render('Driver/Notifications', [
            'notifications' => $notifications,
        ]);
    }
}