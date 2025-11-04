<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InspectionSchedule;
use App\Models\Inspector;
use App\Models\Permit;
use App\Models\Driver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\Notifications\InspectorAssignmentNotification;
use App\Notifications\DriverNotification;
// No need to import ActivityLogger if using global activity() helper

class InspectionSchedulingController extends Controller
{
    /**
     * Show the form for creating/rescheduling an inspection schedule.
     */
    public function create(Permit $permit)
    {
        if (!in_array($permit->status, ['approved', 'failed'])) {
            return redirect()->route('admin.inspections')
                ->withErrors(['error' => 'Permit must be approved or failed before rescheduling.']);
        }

        $permit->load('driver:id,first_name,last_name');

        $inspectors = Inspector::orderBy('last_name')->get(['id','first_name','middle_name','last_name']);
        $inspectors = $inspectors->map(fn($i) => [
            'id'   => $i->id,
            'name' => trim($i->first_name.' '.($i->middle_name ? $i->middle_name.' ' : '').$i->last_name),
        ])->values();

        $permit->load(['schedules' => function ($query) {
             $query->latest()->limit(1);
        }]);
        $latestScheduleId = $permit->schedules->first()?->id;

        return Inertia::render('Admin/Inspections/Schedule', [
            'permit' => [
                'id' => $permit->id,
                'status' => $permit->status,
                'driver_name' => $permit->driver->first_name . ' ' . $permit->driver->last_name,
            ],
            'inspectors' => $inspectors,
            'parent_schedule_id' => ($permit->status === 'failed') ? $latestScheduleId : null,
        ]);
    }

    /**
     * List inspectors for dropdowns (no changes).
     */
    public function listInspectors()
    {
        $inspectors = Inspector::orderBy('last_name')->get(['id','first_name','middle_name','last_name']);
        $inspectors = $inspectors->map(fn($i) => [
            'id'   => $i->id,
            'name' => trim($i->first_name.' '.($i->middle_name ? $i->middle_name.' ' : '').$i->last_name),
        ])->values();

        return response()->json(['inspectors' => $inspectors]);
    }

    /**
     * Store a new or rescheduled inspection schedule.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'permit_id'          => ['required', 'exists:permits,id'],
            'inspector_id'       => ['required', 'exists:inspectors,id'],
            'scheduled_at'       => ['required', 'date', 'after_or_equal:today'],
            'place'              => ['required', 'string', 'max:255'],
            'parent_schedule_id' => ['nullable', 'exists:inspection_schedules,id'],
            'notes'              => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $permit = Permit::with(['schedules', 'driver.user'])->findOrFail($data['permit_id']);
            $inspector = Inspector::with('user')->find($data['inspector_id']);

            if (!in_array($permit->status, ['approved', 'failed'])) {
                return back()->withErrors(['permit_id' => 'Permit cannot be scheduled in its current status.']);
            }

            $parentSchedule = null;
            if ($data['parent_schedule_id']) {
                $parentSchedule = InspectionSchedule::find($data['parent_schedule_id']);
                 if ($parentSchedule && !in_array($parentSchedule->status, ['fail', 'pass', 'cancelled'])) {
                     $parentSchedule->update(['status' => 'cancelled']);
                     Log::info("Cancelled parent schedule #{$parentSchedule->id} during reschedule.");
                 }
            }

            $newRound = ($parentSchedule->round ?? 0) + 1;

            InspectionSchedule::where('permit_id', $permit->id)
                ->where('id', '!=', $parentSchedule?->id)
                ->whereIn('status', ['assigned', 'scheduled'])
                ->update(['status' => 'cancelled']);

            $schedule = InspectionSchedule::create([
                'permit_id'             => $permit->id,
                'driver_id'             => $permit->driver_id,
                'assigned_inspector_id' => $data['inspector_id'],
                'scheduled_at'          => $data['scheduled_at'],
                'place'                 => $data['place'],
                'status'                => 'scheduled',
                'assigned_by'           => Auth::id(),
                'round'                 => $newRound,
                'parent_id'             => $parentSchedule ? $parentSchedule->id : null,
                'notes'                 => $data['notes']?? null,
            ]);

            $newPermitStatus = $parentSchedule ? 'rescheduled' : 'scheduled';
            $permit->update(['status' => $newPermitStatus]); // Spatie logs this change
            Log::info("Permit #{$permit->id} status updated to '{$newPermitStatus}'. New Schedule ID: {$schedule->id}");

            // --- Notify Inspector ---
            if ($inspector && $inspector->user) {
                // ... (Inspector notification logic) ...
                 $inspectorUser = $inspector->user;
                 $schedule->load('driver:id,first_name,last_name');
                 $driverName = $schedule->driver->first_name . ' ' . $schedule->driver->last_name;
                 $formattedDate = Carbon::parse($schedule->scheduled_at)->format('M d, Y \a\t g:i A');
                 $title = $parentSchedule ? 'Inspection Rescheduled' : 'New Inspection Assignment';
                 $message = $parentSchedule
                     ? "Inspection for {$driverName} has been rescheduled to {$formattedDate} at {$schedule->place} and assigned to you."
                     : "You've been assigned to inspect {$driverName} on {$formattedDate} at {$schedule->place}.";

                 $inspectorUser->notify(new InspectorAssignmentNotification(
                     $schedule, $title, $message
                 ));
                 Log::info("Sent '{$title}' notification to Inspector User #{$inspectorUser->id} for Schedule #{$schedule->id}");
            } else {
                 Log::warning("Could not find User for Inspector #{$data['inspector_id']} to send assignment notification.");
            }

            // === Notify Driver ===
            if ($permit->driver && $permit->driver->user && $inspector) {
                // ... (Driver notification logic) ...
                 $driverUser = $permit->driver->user;
                 $inspectorName = $inspector->first_name . ' ' . $inspector->last_name;
                 $formattedDate = Carbon::parse($schedule->scheduled_at)->format('M d, Y \a\t g:i A');
                 $title = $parentSchedule ? 'Inspection Rescheduled' : 'Inspection Scheduled';
                 $message = "Your inspection has been scheduled/rescheduled with {$inspectorName} for {$formattedDate} at {$schedule->place}.";

                 $driverUser->notify(new DriverNotification(
                     title: $title, message: $message, url: route('driver.permit.status'), icon: 'fa-calendar-alt',
                     additionalData: [
                         'inspector_name' => $inspectorName,
                         'scheduled_at' => $schedule->scheduled_at->toIso8601String(),
                         'place' => $schedule->place
                     ]
                 ));
                 Log::info("Sent '{$title}' notification to Driver User #{$driverUser->id} for Schedule #{$schedule->id}");
            } else {
                 Log::warning("Could not notify Driver User for Permit #{$permit->id} about schedule #{$schedule->id}. Missing Driver/User/Inspector info.");
            }

            // === ADD CUSTOM AUDIT LOG for Admin Rescheduling Action ===
            // Only log if it's explicitly a reschedule (parentSchedule exists)
            if ($parentSchedule) {
                 activity()
                    ->causedBy(Auth::user()) // The Admin User
                    ->performedOn($permit)   // Log against the Permit
                    ->withProperties([      // Context
                        'new_schedule_id' => $schedule->id,
                        'previous_schedule_id' => $parentSchedule->id,
                        'inspector_id' => $data['inspector_id'],
                        'scheduled_at' => $schedule->scheduled_at->toIso8601String(),
                        'place' => $schedule->place,
                        'round' => $newRound
                    ])
                    ->log('Inspection Rescheduled'); // Action Description
            }
            // === END AUDIT LOG ===


        } catch (\Exception $e) {
            Log::error("Error storing inspection schedule for permit #{$data['permit_id']}: " . $e->getMessage());
            return back()->with('error', 'Failed to schedule inspection due to a server error.')->withInput();
        }

        return redirect()->route('admin.inspections')
            ->with('success', $parentSchedule ? 'Inspection rescheduled successfully.' : 'Inspection scheduled successfully.');
    }
}