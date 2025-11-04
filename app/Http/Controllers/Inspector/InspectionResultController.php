<?php

namespace App\Http\Controllers\Inspector;

use App\Http\Controllers\Controller;
use App\Models\InspectionSchedule;
use App\Models\InspectionResult;
use App\Models\Permit;
use App\Models\PermitInvoice;      // <-- Added (was already present)
use App\Models\PermitInvoiceItem; // <-- Added (was already present)
use App\Models\Driver;             // <-- Added
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;  // <-- Added (was already present)
use Illuminate\Support\Facades\Log; // <-- Added (was already present)
use Illuminate\Support\Facades\Auth; // <-- Added to get inspector ID
use App\Notifications\DriverNotification; // <-- Added for driver notifications
use Carbon\Carbon;                 // <-- Added for date formatting

class InspectionResultController extends Controller
{
    /**
     * Get the inspector's currently scheduled inspections.
     */
    public function mySchedules(Request $request)
    {
        $inspector = $request->user()?->inspector;
        if (!$inspector) {
             // Handle case where user is not an inspector or not logged in
             Log::warning('Attempted to access mySchedules without being logged in as an inspector.');
             return response()->json(['error' => 'Unauthorized'], 403);
        }

        $schedules = InspectionSchedule::with('permit.driver:id,first_name,last_name') // Eager load driver name
            ->where('assigned_inspector_id', $inspector->id)
            ->whereIn('status', ['assigned', 'scheduled', 'rescheduled'])
            ->orderBy('scheduled_at')
            ->get();

        return response()->json(['schedules' => $schedules]);
    }

    /**
     * Store the inspection result and create an invoice if it passes.
     */
    public function store(Request $request, InspectionSchedule $schedule)
    {
        $data = $request->validate([
            'passed'                             => ['required','boolean'],
            'notes'                              => ['nullable','string','max:1000'],
            'checklist.drivers_license'          => ['required','boolean'],
            'checklist.vehicle_color_orange'     => ['required','boolean'],
            'checklist.signal_left'              => ['required','boolean'],
            'checklist.signal_right'             => ['required','boolean'],
            'checklist.brake_light'              => ['required','boolean'],
            'checklist.side_mirror_left'         => ['required','boolean'],
            'checklist.side_mirror_right'        => ['required','boolean'],
            'checklist.tail_light'               => ['required','boolean'],
            'checklist.or_cr'                    => ['required','boolean'],
            'checklist.plate_number_previous_year' => ['nullable','boolean'],
        ]);

        // Authorization: Ensure the logged-in inspector is assigned to this schedule
        $loggedInInspectorId = Auth::user()?->inspector?->id;
        if ($schedule->assigned_inspector_id !== $loggedInInspectorId) {
             Log::warning("Unauthorized attempt by Inspector User #".Auth::id()." to submit result for Schedule #{$schedule->id}");
             return response()->json(['errors' => ['schedule' => 'You are not assigned to this inspection schedule.']], 403);
        }

        // Check schedule status
        if (!in_array($schedule->status, ['assigned', 'scheduled', 'rescheduled'])) {
            return response()->json([
                'errors' => ['schedule' => 'This inspection cannot be submitted in its current state.']
            ], 422);
        }

        try {
            $result = null;
            $invoice = null; // Initialize invoice variable

            DB::transaction(function () use ($schedule, $data, &$result, &$invoice) { // Pass $invoice by reference
                // Create Inspection Result
                $result = InspectionResult::create([
                    'inspection_schedule_id' => $schedule->id,
                    'inspector_id'           => $schedule->assigned_inspector_id, // Use ID from schedule
                    'result'                 => $data['passed'] ? 'pass' : 'fail',
                    'notes'                  => $data['notes'] ?? null,
                    'checklist'              => $data['checklist'], // Already validated as array
                    'submitted_at'           => now(),
                ]);

                // Eager load permit with driver and user for notification later
                $permit = $schedule->load('permit.driver.user')->permit;

                if ($data['passed']) {
                    // Find or Create Invoice
                    $invoice = PermitInvoice::firstOrCreate(
                        ['permit_id' => $permit->id],
                        [ // Attributes to set if creating
                           'driver_id' => $permit->driver_id,
                           'status'    => 'unpaid',
                           // total_amount will be calculated below
                        ]
                    );

                    // Add items and calculate total *only if* the invoice was just created
                    if ($invoice->wasRecentlyCreated) {
                        $fees = [
                            ["description" => "Mayor's Permit", "amount" => 190.00],
                            ["description" => "Health Certificate", "amount" => 175.00],
                            ["description" => "Franchise", "amount" => 220.00],
                            ["description" => "Fare Adjustment", "amount" => 20.00],
                            ["description" => "Filling for MTOP", "amount" => 200.00],
                            ["description" => "Permit Plate number", "amount" => 150.00],
                            ["description" => "Driver's Permit", "amount" => 150.00],
                        ];

                        $deadline = Carbon::create($permit->cycle_year, 1, 31)->endOfDay();
                        if ($permit->type === 'renewal' && now()->isAfter($deadline)) {
                            $fees[] = ["description" => "Late Renewal Fine", "amount" => 150.00];
                             Log::info("Added Late Renewal Fine for Permit #{$permit->id}.");
                        }

                        $totalAmount = 0;
                        foreach ($fees as $fee) {
                            // Associate items with the invoice
                            $invoice->items()->create($fee);
                            $totalAmount += $fee['amount'];
                        }

                        // Update the invoice total amount
                        $invoice->update(['total_amount' => $totalAmount]);
                         Log::info("Created Invoice #{$invoice->id} for Permit #{$permit->id} with Total: {$totalAmount}");
                    } else {
                         // Refresh invoice to ensure balance is current if it existed before
                         $invoice->refresh();
                         Log::info("Found existing Invoice #{$invoice->id} for Permit #{$permit->id}. Current Balance: {$invoice->balance}");
                    }

                    // Update Permit Status
                    $permit->update(['status' => 'ready_for_verification']);
                    Log::info("Updated Permit #{$permit->id} status to 'ready_for_verification'.");

                } else { // Inspection Failed
                    // Update Permit Status
                    $permit->update(['status' => 'failed']);
                    Log::info("Updated Permit #{$permit->id} status to 'failed'.");
                }

                // Update Schedule Status regardless of pass/fail
                $schedule->update(['status' => 'completed']); // Mark schedule itself as completed
                Log::info("Marked Schedule #{$schedule->id} as 'completed'.");
            }); // End DB Transaction

            // --- Notifications are sent *after* the transaction commits ---

            $permit = $schedule->permit; // Reload permit with necessary relations if needed
            $permit->load('driver.user');
            $driverUser = $permit->driver?->user;

            if (!$driverUser) {
                 Log::error("Cannot send notification. User not found for Driver ID: {$permit->driver_id} on Permit #{$permit->id}");
                 // Even if notification fails, the rest succeeded.
                 return redirect()->route('inspector.dashboard')->with('success', 'Inspection result submitted successfully, but failed to notify driver.');
            }

            // === NOTIFY DRIVER ===
            if ($data['passed']) {
                 if ($invoice) { // Ensure invoice was created/found
                     $driverUser->notify(new DriverNotification(
                         title: 'Inspection Passed - Payment Required',
                         message: "Inspection passed! Please pay the permit fee of ₱" . number_format($invoice->balance, 2) . " at the municipal hall.",
                         url: route('driver.permit.status'), // Or a dedicated payment info page
                         icon: 'fa-money-check-alt',
                         additionalData: ['amount_due' => $invoice->balance]
                     ));
                      Log::info("Sent 'Inspection Passed' notification to Driver User #{$driverUser->id} for Permit #{$permit->id}. Amount Due: {$invoice->balance}");
                 } else {
                      Log::error("Invoice not found or created for passed Permit #{$permit->id}. Cannot send payment notification.");
                      // Send a generic pass notification without payment info?
                      $driverUser->notify(new DriverNotification(
                          title: 'Inspection Passed',
                          message: "Congratulations! Your vehicle passed the inspection. Please check with the office for payment details.",
                          url: route('driver.permit.status'),
                          icon: 'fa-check-circle'
                      ));
                 }
            } else { // Failed
                 $reason = $data['notes'] ?? 'Check inspection details.';
                 $driverUser->notify(new DriverNotification(
                     title: 'Inspection Failed',
                     message: "Your vehicle failed inspection. Reason: {$reason}",
                     url: route('driver.permit.status'),
                     icon: 'fa-times-circle',
                     additionalData: ['reason' => $data['notes'] ?? null]
                 ));
                  Log::info("Sent 'Inspection Failed' notification to Driver User #{$driverUser->id} for Permit #{$permit->id}.");
            }
            // === END NOTIFICATION ===


            return redirect()->route('inspector.dashboard')->with('success', 'Inspection result submitted successfully.');

        } catch (\Exception $e) {
            Log::error('Inspection Submission Failed for Schedule ID ' . $schedule->id . ': ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
            return back()->with('error', 'An unexpected server error occurred while saving the result. Please try again or contact support.'); // Return back to form
        }
    }
}