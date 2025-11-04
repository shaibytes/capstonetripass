<?php

namespace App\Http\Controllers\Inspector;

use App\Http\Controllers\Controller;
use App\Models\InspectionSchedule;
use App\Models\InspectionResult;
use App\Models\Permit;
use App\Models\PermitInvoice;
use App\Models\PermitInvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InspectionResultController extends Controller
{
    /**
     * Get the inspector's currently scheduled inspections.
     */
    public function mySchedules(Request $request)
    {
        $inspector = $request->user()?->inspector;
        $schedules = InspectionSchedule::with('permit.driver')
            ->where('assigned_inspector_id', $inspector->id ?? 0)
            // ✅ FIX: The inspector's list will now include 'assigned' inspections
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
            'checklist.plate_number_previous_year' => ['required','boolean'],
        ]);

        // ✅ FIX: The check now correctly allows 'assigned' status
        // ▼▼▼ THIS IS THE CORRECTED CODE ▼▼▼
        // This fix correctly allows 'assigned', 'scheduled', or 'rescheduled' inspections
        if (!in_array($schedule->status, ['assigned', 'scheduled', 'rescheduled'])) {
            return response()->json([
                'errors' => ['schedule' => 'This inspection cannot be submitted in its current state.']
            ], 422);
        }

        try {
            $result = null;

            DB::transaction(function () use ($schedule, $data, &$result) {
                // Create the inspection result record
                $result = InspectionResult::create([
                    'inspection_schedule_id' => $schedule->id,
                    'inspector_id'           => $schedule->assigned_inspector_id,
                    'result'                 => $data['passed'] ? 'pass' : 'fail',
                    'notes'                  => $data['notes'] ?? null,
                    'checklist'              => $data['checklist'],
                    'submitted_at'           => now(),
                ]);

                $permit = $schedule->permit;

                if ($data['passed']) {
                    
                    if (!PermitInvoice::where('permit_id', $permit->id)->exists()) {
                        
                        $invoice = PermitInvoice::create([
                            'permit_id' => $permit->id,
                            'driver_id' => $permit->driver_id,
                            'status'    => 'unpaid',
                        ]);

                        $fees = [
                            ["description" => "Mayor's Permit", "amount" => 190.00],
                            ["description" => "Health Certificate", "amount" => 175.00],
                            ["description" => "Franchise", "amount" => 220.00],
                            ["description" => "Fare Adjustment", "amount" => 20.00],
                            ["description" => "Filling for MTOP", "amount" => 200.00],
                            ["description" => "Permit Plate number", "amount" => 150.00],
                            ["description" => "Driver's Permit", "amount" => 150.00],
                        ];

                        if ($permit->type === 'renewal' && $permit->created_at->month > 2) {
                            $fees[] = ["description" => "Late Renewal Fine", "amount" => 150.00];
                        }
                        
                        $totalAmount = 0;
                        foreach ($fees as $fee) {
                            $invoice->items()->create($fee);
                            $totalAmount += $fee['amount'];
                        }

                        $invoice->update(['total_amount' => $totalAmount]);
                    }

                    $permit->update(['status' => 'ready_for_verification']);

                } else {
                    $permit->update(['status' => 'failed']);
                }

                $schedule->update(['status' => 'completed']);
            });

            return redirect()->route('inspector.dashboard')->with('success', 'Inspection result submitted successfully.');

        } catch (\Exception $e) {
            Log::error('Inspection Submission Failed for Schedule ID ' . $schedule->id . ': ' . $e->getMessage());
            return back()->with('error', 'An unexpected server error occurred. Please try again or contact support.');
        }
    }
}