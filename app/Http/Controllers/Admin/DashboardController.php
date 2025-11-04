<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Activitylog\Models\Activity; // <-- Import the Activity model
use App\Models\Permit; // Assuming you need these for stats
use App\Models\Driver;
use App\Models\User;
use App\Models\InspectionSchedule;

class DashboardController extends Controller
{
    public function index()
    {
        // --- Fetch Stats (Assuming similar logic exists) ---
        $stats = [
            'pending_applications' => Permit::where('status', 'pending')->count(),
            'for_inspection' => Permit::whereIn('status', ['scheduled', 'rescheduled'])->count(),
            'verified_drivers' => Permit::where('status', 'active')->distinct('driver_id')->count('driver_id'), // Count unique active drivers
            'expired_permits' => Permit::where('status', 'expired')->count(),
            'registered_users' => User::count(), // Count all system users
        ];

        // --- Fetch Latest Audit Logs ---
        $latestActivities = Activity::with(['causer' => function ($query) {
                // Eager load user details, handle potential null causer
                $query->select('id', 'username'); // Select only needed fields
            }])
            ->latest() // Order by latest first
            ->limit(7) // Fetch the latest 7 entries (adjust as needed)
            ->get()
            ->map(function ($activity) {
                // Format for frontend display
                return [
                    'id' => $activity->id,
                    'description' => $activity->description,
                    'causer_name' => $activity->causer->username ?? 'System', // Show 'System' if no user caused it
                    'created_at_relative' => $activity->created_at->diffForHumans(), // e.g., '5 minutes ago'
                    'properties' => $activity->properties, // Pass properties if needed for details
                ];
            });


        return Inertia::render('Admin/Dashboard', [
            'stats' => $stats,
            'latestActivities' => $latestActivities, // <-- Pass logs to the component
        ]);
    }
}