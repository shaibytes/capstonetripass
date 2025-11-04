<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Permit;
use App\Models\Inspector;
use App\Models\InspectionSchedule;
use App\Models\Driver; // <-- Added for retrieving driver user
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\Notifications\InspectorAssignmentNotification; // For inspector
use App\Notifications\DriverNotification; // <-- Added for driver

class PermitApplicationController extends Controller
{
    /**
     * Display a listing of all permit applications.
     */
    public function index()
    {
        $applications = Permit::with('driver:id,first_name,last_name')
            ->latest('submitted_at')
            ->get()
            ->map(fn ($permit) => [
                'id' => $permit->id,
                'driver_name' => optional($permit->driver)->first_name . ' ' . optional($permit->driver)->last_name,
                'type' => $permit->type,
                'status' => $permit->status,
                'submitted_at' => optional($permit->submitted_at ?? $permit->created_at)->format('F d, Y h:i A'),
            ]);

        return Inertia::render('Admin/Application', [
            'applications' => $applications,
        ]);
    }

    /**
     * Display the specified permit application for review, including inspectors.
     */
    public function show(Permit $permit)
    {
        try {
            $application = $permit->load(['driver', 'documents', 'schedules' => function ($query) {
                $query->latest()->limit(1);
            }]);

            $inspectors = Inspector::all(['id', 'first_name', 'last_name'])
                ->map(fn ($i) => [
                    'id' => $i->id,
                    'name' => trim($i->first_name . ' ' . $i->last_name),
                ]);

            return response()->json([
                'application' => $application,
                'inspectors' => $inspectors,
            ]);
        } catch (\Exception $e) {
            Log::error("Error in show() for Permit ID: {$permit->id} - " . $e->getMessage());
            return response()->json(['error' => 'Server error while fetching details.'], 500);
        }
    }

    /**
     * Approve the document submission.
     */
    public function approve(Permit $permit)
    {
        if ($permit->status !== 'pending') {
            return back()->with('error', 'This application is not pending.');
        }

        try {
            // Ensure driver relationship is loaded before accessing user
            $permit->load('driver.user');

            $permit->update([
                'status' => 'approved',
                'decided_at' => now(),
                'verified_by' => Auth::id(),
                'rejection_reason' => null,
            ]);

            // === NOTIFY DRIVER ===
            if ($permit->driver && $permit->driver->user) {
                $driverUser = $permit->driver->user; // Get the User model
                $driverUser->notify(new DriverNotification(
                    title: 'Documents Approved',
                    message: 'Your submitted permit documents have been approved. Awaiting inspection schedule.',
                    url: route('driver.permit.status'), // Link to permit status page
                    icon: 'fa-file-check'
                ));
                 Log::info("Sent 'Documents Approved' notification to Driver User #{$driverUser->id} for Permit #{$permit->id}");
            } else {
                 Log::warning("Could not find User for Driver associated with Permit #{$permit->id} to send approval notification.");
            }
            // === END NOTIFICATION ===

        } catch (\Exception $e) {
            Log::error("Error approving permit #{$permit->id}: " . $e->getMessage());
            return back()->with('error', 'Failed to approve permit due to a server error.');
        }


        return redirect()->back()->with('success', "Documents for Permit #{$permit->id} approved.");
    }

    /**
     * Create an inspection schedule for the application.
     */
    public function schedule(Request $request, Permit $permit)
    {
        if (!in_array($permit->status, ['approved', 'failed'])) {
            return back()->withErrors(['error' => 'This permit is not ready for scheduling/rescheduling.']);
        }

        $request->validate([
            'inspector_id' => ['required', 'exists:inspectors,id'],
            'scheduled_at' => ['required', 'date', 'after_or_equal:today'],
            'place' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            // Ensure relationships are loaded before accessing them for notifications
             $permit->load('driver.user');
             $inspector = Inspector::with('user')->find($request->inspector_id);


            $latestRound = $permit->schedules()->max('round') ?? 0;
            $newRound = $latestRound + 1;

            $schedule = InspectionSchedule::create([
                'permit_id' => $permit->id,
                'driver_id' => $permit->driver_id,
                'assigned_inspector_id' => $request->inspector_id,
                'scheduled_at' => $request->scheduled_at,
                'place' => $request->place,
                'notes' => $request->notes,
                'status' => 'scheduled',
                'assigned_by' => Auth::id(),
                'round' => $newRound,
            ]);

            // Update permit status
            $permit->update(['status' => ($newRound > 1) ? 'rescheduled' : 'scheduled']);

            // --- Notify Inspector ---
            if ($inspector && $inspector->user) {
                $inspectorUser = $inspector->user;
                $schedule->load('driver:id,first_name,last_name'); // Reload schedule with driver for message
                $driverName = $schedule->driver->first_name . ' ' . $schedule->driver->last_name;
                $formattedDate = Carbon::parse($schedule->scheduled_at)->format('M d, Y \a\t g:i A');
                $title = ($newRound > 1) ? 'Inspection Rescheduled' : 'New Inspection Assignment';
                $message = ($newRound > 1)
                     ? "Inspection for {$driverName} has been rescheduled to {$formattedDate} at {$schedule->place} and assigned to you."
                     : "You've been assigned to inspect {$driverName} on {$formattedDate} at {$schedule->place}.";

                $inspectorUser->notify(new InspectorAssignmentNotification(
                    $schedule,
                    $title,
                    $message
                ));
                Log::info("Sent '{$title}' notification to Inspector User #{$inspectorUser->id} for Schedule #{$schedule->id}");
            } else {
                 Log::warning("Could not find User for Inspector #{$request->inspector_id} to send assignment notification.");
            }

            // === NOTIFY DRIVER ===
            if ($permit->driver && $permit->driver->user && $inspector) { // Check inspector exists for the message
                $driverUser = $permit->driver->user;
                $inspectorName = $inspector->first_name . ' ' . $inspector->last_name;
                $formattedDate = Carbon::parse($schedule->scheduled_at)->format('M d, Y \a\t g:i A');
                $title = ($newRound > 1) ? 'Inspection Rescheduled' : 'Inspection Scheduled';
                $message = "Your inspection is scheduled with {$inspectorName} on {$formattedDate} at {$schedule->place}.";

                $driverUser->notify(new DriverNotification(
                    title: $title,
                    message: $message,
                    url: route('driver.permit.status'),
                    icon: 'fa-calendar-alt',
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
            // === END DRIVER NOTIFICATION ===

        } catch (\Exception $e) {
            Log::error("Error scheduling inspection for permit #{$permit->id}: " . $e->getMessage());
            return back()->with('error', 'Failed to schedule inspection due to a server error.');
        }

        return redirect()->route('admin.application')->with('success', 'Inspection scheduled successfully.');
    }

    /**
     * Reject a permit application.
     */
    public function reject(Request $request, Permit $permit)
    {
        $request->validate(['rejection_reason' => ['required', 'string', 'max:2000']]);

        if (!in_array($permit->status, ['pending', 'approved', 'scheduled', 'rescheduled'])) { // Allow rejecting rescheduled too
             return back()->with('error', 'This application cannot be rejected in its current state.');
        }

        try {
            // Ensure driver relationship is loaded before accessing user
             $permit->load('driver.user');

            DB::transaction(function () use ($permit, $request) {
                if (in_array($permit->status, ['scheduled', 'rescheduled'])) {
                    $permit->schedules()->whereIn('status', ['assigned', 'scheduled'])->update(['status' => 'cancelled']);
                }

                $permit->update([
                    'status' => 'rejected',
                    'decided_at' => now(),
                    'rejection_reason' => $request->input('rejection_reason'),
                    'is_open' => false,
                ]);

                // === NOTIFY DRIVER ===
                if ($permit->driver && $permit->driver->user) {
                    $driverUser = $permit->driver->user;
                    $driverUser->notify(new DriverNotification(
                        title: 'Application Rejected',
                        message: 'Your permit application was rejected. Reason: ' . $request->input('rejection_reason'),
                        url: route('driver.permits.index'), // Link to permit list
                        icon: 'fa-file-times',
                        additionalData: ['reason' => $request->input('rejection_reason')]
                    ));
                     Log::info("Sent 'Application Rejected' notification to Driver User #{$driverUser->id} for Permit #{$permit->id}");
                } else {
                     Log::warning("Could not find User for Driver associated with Permit #{$permit->id} to send rejection notification.");
                }
                // === END NOTIFICATION ===
            });
        } catch (\Exception $e) {
            Log::error("Error rejecting permit #{$permit->id}: " . $e->getMessage());
            return back()->with('error', 'Failed to reject permit due to a server error.');
        }

        return redirect()->route('admin.application')->with('success', "Application #{$permit->id} has been rejected.");
    }

    /**
     * Revert a permit's status back to 'pending'.
     */
    public function revertToPending(Permit $permit)
    {
        if (!in_array($permit->status, ['approved', 'scheduled', 'rescheduled', 'rejected'])) {
            return back()->with('error', 'This application cannot be reverted from its current status.');
        }

        try {
            DB::transaction(function () use ($permit) {
                if (in_array($permit->status, ['scheduled', 'rescheduled'])) {
                     $permit->schedules()->whereIn('status', ['assigned', 'scheduled'])->update(['status' => 'cancelled']);
                }

                $permit->update([
                    'status' => 'pending',
                    'decided_at' => null,
                    'rejection_reason' => null,
                    'verified_at' => null,
                    'verified_by' => null,
                    'payment_status' => 'unpaid',
                    'permit_number' => null,
                    'expiry_date' => null,
                    'is_open' => true,
                ]);
                // NOTE: No notification sent here, as it's an admin action reversing a decision.
                // You *could* notify the driver if desired, but it might be confusing.
                 Log::info("Reverted Permit #{$permit->id} status back to 'pending'.");
            });
        } catch (\Exception $e) {
            Log::error("Error reverting permit #{$permit->id} to pending: " . $e->getMessage());
            return back()->with('error', 'Failed to revert permit due to a server error.');
        }


        return redirect()->route('admin.application')
                ->with('success', "Application #{$permit->id} has been reverted to pending.");
    }


    /**
     * Display ONLY active and expired permits for management.
     */
    public function permitManagementIndex()
    {
        $today = Carbon::today();

        $permits = Permit::whereIn('status', ['active', 'expired'])
            ->with('driver:id,first_name,last_name')
            ->orderByRaw('ISNULL(expiry_date) ASC, expiry_date DESC')
            ->get();

        $formattedPermits = $permits->map(function ($permit) use ($today) {
            $displayStatus = $permit->status;
            if ($permit->status === 'active' && $permit->expiry_date && Carbon::parse($permit->expiry_date)->lt($today)) {
                $displayStatus = 'expired';
            }

            return [
                'id' => $permit->id,
                'permit_number' => $permit->permit_number,
                'driver_name' => optional($permit->driver)->first_name . ' ' . optional($permit->driver)->last_name,
                'expiry_date' => optional($permit->expiry_date)->format('F d, Y'),
                'status' => $displayStatus,
            ];
        });

        return Inertia::render('Admin/PermitManagement', [
            'permits' => $formattedPermits,
        ]);
    }
}