<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permit;
use App\Models\QrToken; // Make sure QrToken is imported
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log; // For logging errors
use Inertia\Inertia; // Although not rendering directly, keep for consistency if needed later

class PermitPlateController extends Controller
{
    /**
     * Display the specified permit details formatted for the printable plate.
     *
     * @param  \App\Models\Permit  $permit
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Permit $permit)
    {
        try {
            // Load necessary relationships: driver and driver's QR token
            $permit->load([
                'driver',
                'driver.qrToken' // Ensure the relationship name is correct in your Driver model
            ]);

            // Handle cases where driver or QR token might be missing
            $driver = $permit->driver;
            $qrToken = $driver ? $driver->qrToken : null;

            if (!$driver) {
                Log::warning("Permit ID {$permit->id} is missing its associated driver.");
                // Return enough info to show an error state in the modal
                return response()->json([
                    'error' => 'Driver information not found for this permit.',
                    'permit_number' => $permit->permit_number, // Still show permit number
                ], 404); // Not Found might be appropriate
            }

            // Prepare data specifically for the permit plate modal/print view
            $details = [
                'id' => $permit->id,
                'permit_number' => $permit->permit_number,
                'status' => $permit->status,
                'expiry_date' => optional($permit->expiry_date)->format('F d, Y'), // Format date nicely
                'driver_name' => trim($driver->first_name . ' ' . $driver->last_name),
                'qr_payload' => optional($qrToken)->payload, // Get the URL payload
                 // Add driver photo URL if you have one
                // 'driver_photo_url' => $driver->profile_photo_path ? asset('storage/' . $driver->profile_photo_path) : null,
            ];

            // Return JSON data
            return response()->json($details);

        } catch (\Exception $e) {
            Log::error("Error fetching permit plate details for Permit ID {$permit->id}: " . $e->getMessage());
            // Return a generic server error response
            return response()->json(['error' => 'Could not fetch permit details due to a server error.'], 500);
        }
    }

    // You could potentially add a 'print' method here later if you needed
    // server-side PDF generation, but for now, frontend printing is fine.
}