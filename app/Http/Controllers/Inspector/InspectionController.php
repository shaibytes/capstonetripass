<?php

namespace App\Http\Controllers\Inspector;

use App\Http\Controllers\Controller;
use App\Models\InspectionSchedule;
use App\Models\InspectionResult;
use Illuminate\Support\Facades\Auth; // ⬅️ ADD THIS
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InspectionController extends Controller
{


    /**
     * ✅ ADD THIS METHOD
     * Display a paginated list of all assigned inspections (pending and completed).
     */
    public function index(Request $request) // 2. Accept the Request
    {
        $inspectorId = Auth::user()->inspector->id;

        $schedules = InspectionSchedule::where('assigned_inspector_id', $inspectorId)
            ->with('driver:id,first_name,last_name,profile_photo_path', 'result:id,inspection_schedule_id,result','result','permit:id,type')
            
            // 3. ✅ ADD SEARCH LOGIC
            ->when($request->input('search'), function ($query, $search) {
                $query->whereHas('driver', function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%");
                });
            })

            // 4. ✅ ADD FILTER LOGIC
            ->when($request->input('status'), function ($query, $status) {
                if ($status === 'upcoming') {
                    // 'upcoming' means it has no result yet
                    $query->whereDoesntHave('result');
                } elseif ($status === 'passed') {
                    $query->whereHas('result', fn($q) => $q->where('result', 'pass'));
                } elseif ($status === 'failed') {
                    $query->whereHas('result', fn($q) => $q->where('result', 'fail'));
                }
                // If status is "" (All), no filter is applied
            })

            ->orderBy('scheduled_at', 'desc')
            ->paginate(15)
            // 5. ✅ Append query strings to pagination links
            ->withQueryString(); 
        
        return Inertia::render('Inspector/Inspections', [
            'schedules' => $schedules,
            // 6. ✅ Pass filters back to the view
            'filters' => $request->only(['search', 'status']), 
        ]);
    }
    /**
     * Show the checklist for a specific inspection.
     * * We use route-model binding to automatically find the InspectionSchedule.
     */
    public function show(InspectionSchedule $schedule)
    {
        // You can now pass this schedule's data to your checklist componen

            return Inertia::render('Inspector/Checklist', [
            'inspection' => $schedule->load('driver', 'permit') // ⬅️ load permit
        ]);
    
    }


    /**
     * ✅ ADD THIS METHOD TO SAVE THE INSPECTION RESULT
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'inspection_schedule_id' => 'required|exists:inspection_schedules,id',
            'result' => 'required|in:pass,fail',
            'notes' => 'nullable|string|max:2000',
            'checklist' => 'required|array'
        ]);

        $schedule = InspectionSchedule::findOrFail($data['inspection_schedule_id']);
        
        // --- Database Transaction ---
        // This ensures both operations succeed or both fail.
        DB::beginTransaction();
        try {
            // 1. Create the Inspection Result
            InspectionResult::create([
                'inspection_schedule_id' => $schedule->id,
                'inspector_id' => Auth::user()->inspector->id,
                'result' => $data['result'],
                'notes' => $data['notes'],
                'checklist' => $data['checklist'], // Save the checklist as JSON
                'submitted_at' => now(),
            ]);

            // 2. Update the permit status
            if ($data['result'] === 'pass') {
                $schedule->permit->status = 'passed';
            } else {
                $schedule->permit->status = 'failed';
            }
            $schedule->permit->save();

            // 3. Update the schedule status
            $schedule->status = $data['result'];
            $schedule->save();
            
            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            // Log the error
            logger()->error('Inspection submission failed: ' . $e->getMessage());
            // Send user back with an error message
            return back()->with('error', 'Failed to submit inspection. Please try again.');
        }
        
        // On success, redirect to the dashboard
        return redirect()->route('inspector.dashboard')->with('success', 'Inspection submitted successfully!');
    }
}
