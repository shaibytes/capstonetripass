<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia; // If rendering a full page later
use Spatie\Activitylog\Models\Activity; // Import the Activity model

class AuditLogController extends Controller
{
    /**
     * Fetch paginated audit log entries.
     * Intended for AJAX calls or initial modal load.
     */
    public function index(Request $request)
    {
        // Fetch paginated logs, newest first
        // Eager load the 'causer' (User) relationship
        $logs = Activity::with(['causer' => function ($query) {
                // Select only necessary fields from the user table
                $query->select('id', 'username'); // Adjust fields as needed (e.g., add name if you use that)
            }])
            ->latest() // Order by created_at descending
            ->paginate(15) // Paginate results (e.g., 15 per page)
            ->withQueryString(); // Append existing query string parameters (like page number)

        // If the request expects JSON (e.g., from Inertia partial reload or AJAX)
        // Or if rendering a dedicated page: return Inertia::render('Admin/AuditLogIndex', ['logs' => $logs]);
        // For now, assume it's used for partial reloads/modals
        return response()->json($logs); // Or return logs directly if Inertia handles JSON response automatically
        
        // If Inertia needs a specific format for partial reloads:
        // return Inertia::render('Admin/Dashboard', ['logs' => $logs]); // Assuming you fetch into Dashboard
    }
}