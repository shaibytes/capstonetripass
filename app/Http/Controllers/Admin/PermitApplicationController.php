<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Permit;
use App\Models\Inspector;
use App\Models\InspectionSchedule;
use App\Models\Driver; // Keep for relations
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Notifications\InspectorAssignmentNotification;
use App\Notifications\DriverNotification;
// No need to import ActivityLogger if using global activity() helper

class PermitApplicationController extends Controller
{
    /**
     * Display a listing of all permit applications.
     */
  public function index() 
    {
        // 2. Eager-load the required driver fields
        $applications = Permit::with([
            'driver:id,first_name,last_name,contact_number,profile_photo_path'
        ])
            ->latest('submitted_at')
            ->get()
            // 3. Map the new driver data
            ->map(fn ($permit) => [
                'id' => $permit->id,
                'driver_name' => optional($permit->driver)->first_name . ' ' . optional($permit->driver)->last_name,
                
                // --- ADDED FIELDS ---
                'driver_contact' => optional($permit->driver)->contact_number,
                'driver_photo_url' => optional($permit->driver)->profile_photo_path
                                        ? Storage::url($permit->driver->profile_photo_path)
                                        : null,
                'driver_initial' => optional($permit->driver)->first_name ? strtoupper($permit->driver->first_name[0]) : '?',
                // --- END ADDED FIELDS ---

                'type' => $permit->type,
                'status' => $permit->status,
                'submitted_at' => optional($permit->submitted_at ?? $permit->created_at)->format('M d, Y, h:i A'),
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
            // 2. Load relationships
            $application = $permit->load([
                'driver.user:id,email', // Get the user (and their email) linked to the driver
                'documents', 
                'schedules' => function ($query) {
                    $query->latest()->limit(1); // Load only the latest schedule
                }
            ]);

            // 3. Fetch inspectors
            $inspectors = Inspector::all(['id', 'first_name', 'last_name'])
                ->map(fn ($i) => [
                    'id' => $i->id,
                    'name' => trim($i->first_name . ' ' . $i->last_name),
                ]);

            // 4. Build the detailed driver object
            $driverDetails = null;
            if ($permit->driver) {
                $driver = $permit->driver;
                $driverDetails = [
                    'name' => trim($driver->first_name . ' ' . $driver->last_name),
                    'contact' => $driver->contact_number,
                    'address' => $driver->address,
                    'sex' => $driver->sex,
                    'email' => $driver->user->email ?? 'N/A', // Get email from the loaded user relation
                    'photo_url' => $driver->profile_photo_path
                                    ? Storage::url($driver->profile_photo_path)
                                    : null,
                    'initial' => $driver->first_name ? strtoupper($driver->first_name[0]) : '?',
                ];
            }

            // 5. Return all data
            return response()->json([
                'application' => $application,
                'driver_details' => $driverDetails, // Pass the new object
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
            $permit->load('driver.user');

            // Update permit (Spatie logs status change via trait)
            $permit->update([
                'status' => 'approved',
                'decided_at' => now(),
                'verified_by' => Auth::id(), // Logged by Spatie trait if tracked
                'rejection_reason' => null, // Logged by Spatie trait if tracked
            ]);

            // === ADD CUSTOM AUDIT LOG for Admin Approval Action ===
            activity()
                ->causedBy(Auth::user()) // The Admin User
                ->performedOn($permit)   // The Permit being approved
                ->withProperties(['new_status' => 'approved']) // Context
                ->log('Permit Documents Approved'); // Action Description
            // === END AUDIT LOG ===

            // === Driver Notification Logic ===
            if ($permit->driver && $permit->driver->user) {
                $driverUser = $permit->driver->user;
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
            // === END Driver Notification ===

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
            $permit->load('driver.user');
            $inspector = Inspector::with('user')->find($request->inspector_id);
            $latestRound = $permit->schedules()->max('round') ?? 0;
            $newRound = $latestRound + 1;

            // Create schedule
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

            // Update permit status (Spatie logs status change via trait)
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
                    $schedule, $title, $message
                ));
                Log::info("Sent '{$title}' notification to Inspector User #{$inspectorUser->id} for Schedule #{$schedule->id}");
            } else {
                 Log::warning("Could not find User for Inspector #{$request->inspector_id} to send assignment notification.");
            }

            // === Notify Driver ===
            if ($permit->driver && $permit->driver->user && $inspector) {
                 $driverUser = $permit->driver->user;
                 $inspectorName = $inspector->first_name . ' ' . $inspector->last_name;
                 $formattedDate = Carbon::parse($schedule->scheduled_at)->format('M d, Y \a\t g:i A');
                 $title = ($newRound > 1) ? 'Inspection Rescheduled' : 'Inspection Scheduled';
                 $message = "Your inspection is scheduled with {$inspectorName} on {$formattedDate} at {$schedule->place}.";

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

            // === ADD CUSTOM AUDIT LOG for Admin Scheduling Action ===
            activity()
                ->causedBy(Auth::user()) // The Admin User
                ->performedOn($permit)   // Log against the Permit
                ->withProperties([      // Context
                    'schedule_id' => $schedule->id,
                    'inspector_id' => $request->inspector_id,
                    'scheduled_at' => $schedule->scheduled_at->toIso8601String(),
                    'place' => $schedule->place,
                    'round' => $newRound
                ])
                ->log('Inspection Scheduled'); // Action Description
            // === END AUDIT LOG ===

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
            $permit->load('driver.user');

            DB::transaction(function () use ($permit, $request) {
                if (in_array($permit->status, ['scheduled', 'rescheduled'])) {
                    $permit->schedules()->whereIn('status', ['assigned', 'scheduled'])->update(['status' => 'cancelled']);
                }

                // Update permit (Spatie logs status/reason change via trait)
                $permit->update([
                    'status' => 'rejected',
                    'decided_at' => now(),
                    'rejection_reason' => $request->input('rejection_reason'),
                    'is_open' => false,
                ]);

                // === ADD CUSTOM AUDIT LOG for Admin Rejection Action ===
                activity()
                    ->causedBy(Auth::user()) // The Admin User
                    ->performedOn($permit)   // Log against the Permit
                    ->withProperties(['reason' => $request->input('rejection_reason')]) // Context
                    ->log('Permit Application Rejected'); // Action Description
                // === END AUDIT LOG ===

                // === Driver Notification Logic ===
                if ($permit->driver && $permit->driver->user) {
                    $driverUser = $permit->driver->user;
                    $driverUser->notify(new DriverNotification(
                        title: 'Application Rejected',
                        message: 'Your permit application was rejected. Reason: ' . $request->input('rejection_reason'),
                        url: route('driver.permits.index'),
                        icon: 'fa-file-times',
                        additionalData: ['reason' => $request->input('rejection_reason')]
                    ));
                     Log::info("Sent 'Application Rejected' notification to Driver User #{$driverUser->id} for Permit #{$permit->id}");
                } else {
                     Log::warning("Could not find User for Driver associated with Permit #{$permit->id} to send rejection notification.");
                }
                // === END Driver Notification ===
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
                $originalStatus = $permit->status; // Keep track of the original status

                if (in_array($permit->status, ['scheduled', 'rescheduled'])) {
                     $permit->schedules()->whereIn('status', ['assigned', 'scheduled'])->update(['status' => 'cancelled']);
                }

                // Update permit (Spatie logs changes via trait)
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

                // === ADD CUSTOM AUDIT LOG for Admin Revert Action ===
                activity()
                    ->causedBy(Auth::user()) // The Admin User
                    ->performedOn($permit)   // Log against the Permit
                    ->withProperties(['reverted_from_status' => $originalStatus]) // Context
                    ->log('Permit Status Reverted to Pending'); // Action Description
                // === END AUDIT LOG ===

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
            // 👇 UPDATED: Eager load the required fields for photo and contact
            ->with('driver:id,first_name,last_name,contact_number,profile_photo_path') 
            ->orderByRaw('ISNULL(expiry_date) ASC, expiry_date DESC')
            ->get();

        $formattedPermits = $permits->map(function ($permit) use ($today) {
            $displayStatus = $permit->status;
            if ($permit->status === 'active' && $permit->expiry_date && Carbon::parse($permit->expiry_date)->lt($today)) {
                $displayStatus = 'expired';
            }
            
            $driver = $permit->driver;

            return [
                'id' => $permit->id,
                'permit_number' => $permit->permit_number,
                'expiry_date' => optional($permit->expiry_date)->format('F d, Y'),
                'status' => $displayStatus,
                
                // 👇 ADDED: Driver details for the table
                'driver_name' => optional($driver)->first_name . ' ' . optional($driver)->last_name,
                'driver_contact' => optional($driver)->contact_number,
                
                // NOTE: Assuming your Driver Model has a getProfilePhotoUrlAttribute accessor
                // If not, this needs to be generated manually (as done below) or fixed in the Driver model.
                'driver_photo_url' => optional($driver)->profile_photo_path
                                        ? Storage::url($driver->profile_photo_path)
                                        : null,
                'driver_initial' => optional($driver)->first_name ? strtoupper($driver->first_name[0]) : '?',
            ];
        });

        return Inertia::render('Admin/PermitManagement', [
            'permits' => $formattedPermits,
        ]);
    }
}