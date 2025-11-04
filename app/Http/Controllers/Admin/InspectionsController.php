<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permit;
use App\Models\InspectionResult;
use App\Models\Inspector; // ⬅️ ADD THIS IMPORT
use Illuminate\Http\Request;
use Inertia\Inertia;

class InspectionsController extends Controller
{
    /**
     * Display the main inspections page.
     */
    public function index()
    {
        // ✅ FETCH INSPECTOR LIST
        // (Copied from your InspectionSchedulingController)
        $inspectors = Inspector::orderBy('last_name')->get(['id','first_name','middle_name','last_name']);
        $inspectorList = $inspectors->map(fn($i) => [
            'id'   => $i->id,
            'name' => trim($i->first_name.' '.($i->middle_name ? $i->middle_name.' ' : '').$i->last_name),
        ])->values();
        
        return Inertia::render('Admin/Inspections', [
            'permits' => $this->getInspectionsData(),
            'inspectors' => $inspectorList, // ⬅️ PASS INSPECTORS TO THE PAGE
        ]);
    }
    /**
     * Show the details of a single completed inspection (for the modal).
     */
    public function show(InspectionResult $result)
    {
        $result->load([
            'inspector:id,first_name,last_name',
            'schedule.driver:id,first_name,last_name',
            'schedule.permit:id,type,permit_number'
        ]);

        return response()->json($result);
    }

    /**
     * Fetch and return inspection data as JSON (for auto-refresh).
     */
    public function fetchData()
    {
        // ✅ FIX: Changed 'fetchInspectionsData' to 'getInspectionsData'
        $permits = $this->getInspectionsData(); 
        return response()->json($permits);
    }

    /**
     * Private function to hold the query logic.
     * (This function name is correct)
     */
private function getAllInspectionResultsData()
    {
        // 1. Query the InspectionSchedule table to get historical schedules
        return \App\Models\InspectionSchedule::whereIn('status', ['completed', 'pass', 'fail']) // Filter for completed results
            ->latest('scheduled_at') // Sort by when it was scheduled
            ->with([
                // Eager load relationships needed for display
                'permit.driver:id,first_name,last_name,contact_number,profile_photo_path', 
                'inspector:id,first_name,last_name',
                'result' // Load the full result data
            ])
            ->get()
            ->map(function ($schedule) {
                // Skip entries that are somehow completed but have no result (shouldn't happen, but safe)
                if (!$schedule->result) {
                    return null;
                }

                $permit = $schedule->permit;
                $driver = $schedule->permit->driver; // Use $schedule->permit->driver for consistency

                // Handle cases where a permit or driver might be missing
                if (!$permit || !$driver) {
                    return null;
                }
                
                // Get the final status from the result
                $finalStatus = $schedule->result->result; 
                if ($finalStatus === 'pass') {
                    // If the permit is still active, use 'passed'
                    $displayStatus = 'passed'; 
                } elseif ($finalStatus === 'fail') {
                    // If a specific re-inspection is pending, override 'failed'
                    $displayStatus = ($permit->status === 'pending_reinspection') ? 'pending_reinspection' : 'failed'; 
                } else {
                    $displayStatus = 'completed'; // Default for schedules that finished but result is odd
                }

                return [
                    // Use a combination of schedule and result ID for a unique key in Vue
                    'id' => 'sch_'.$schedule->id, 
                    
                    // Display details about the specific inspection instance
                    'status' => $displayStatus,
                    'scheduled_at' => $schedule->scheduled_at,
                    'inspector_name' => $schedule->inspector 
                        ? $schedule->inspector->first_name . ' ' . $schedule->inspector->last_name
                        : 'N/A',
                        
                    // The ID we need for the modal is the InspectionResult ID
                    'result_id' => $schedule->result->id, 
                    
                    // Driver Details (same as before)
                    'driver_name' => $driver->first_name . ' ' . $driver->last_name,
                    'driver_contact' => $driver->contact_number,
                    'driver_photo_url' => $driver->profile_photo_url,
                    'driver_initial' => $driver->initial,
                ];
            })->filter()->values(); // Filter out nulls and reset array keys
    }

    private function getInspectionsData()
    {
       // The comment logic suggests this function now just calls the actual data fetcher.
        return $this->getAllInspectionResultsData();
    }
}