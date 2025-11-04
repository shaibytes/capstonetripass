<?php

namespace App\Http\Controllers\Inspector;

use App\Http\Controllers\Controller;
use App\Models\InspectionSchedule;
use App\Models\InspectionResult;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage; 
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class InspectorDashboardController extends Controller
{
    /**
     * Display the inspector's dashboard with today's statistics and total pending.
     */
    public function index()
    {
        $inspectorId = Auth::user()->inspector->id;

        // --- (YOUR EXISTING STATS LOGIC) ---
        $resultsSubmittedToday = InspectionResult::where('inspector_id', $inspectorId)
            ->whereDate('submitted_at', Carbon::today())
            ->get();
        $totalSubmittedToday = $resultsSubmittedToday->count();
        $passedToday = $resultsSubmittedToday->where('result', 'pass')->count();
        $failedToday = $resultsSubmittedToday->where('result', 'fail')->count();
        $totalPending = InspectionSchedule::where('assigned_inspector_id', $inspectorId)
            ->whereDoesntHave('result')
            ->count();
        // --- (END OF STATS LOGIC) ---


        // ✅ --- NEW: FETCH UPCOMING INSPECTIONS ---
        // Get the first 5 pending schedules, ordered by the soonest
        $pendingSchedules = InspectionSchedule::where('assigned_inspector_id', $inspectorId)
            ->whereDoesntHave('result') // 'pending' means no result yet
            ->with('driver') // Load the driver's info
            ->orderBy('scheduled_at', 'asc')
            ->limit(5)
            ->get();

        // Format the data to be cleaner for the frontend
        $upcomingInspections = $pendingSchedules->map(function ($schedule) {
            return [
                'id' => $schedule->id,
                // Combine first and last name from the 'driver' relationship
                'driver_name' => $schedule->driver->first_name . ' ' . $schedule->driver->last_name,
                'driver_profile_photo_url' => $schedule->driver->profile_photo_url,
                // --- 👇 ADD THIS NEW LINE ---
                'driver_initial' => $schedule->driver->initial,
                'status' => ucfirst($schedule->status), // 'Scheduled'
                // Format the date like your screenshot (e.g., "Today, 10:30 AM")
                'scheduled_at_formatted' => $schedule->scheduled_at->calendar(),
                'place' => $schedule->place,
            ];
        });
        // --- (END OF NEW LOGIC) ---


        return Inertia::render('Inspector/Dashboard', [
            'stats' => [
                'total'   => $totalSubmittedToday,
                'passed'  => $passedToday,
                'failed'  => $failedToday,
                'pending' => $totalPending,
            ],
            // ✅ Pass the new list to the component
            'upcomingInspections' => $upcomingInspections,
        ]);
    }
}