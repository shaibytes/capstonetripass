<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class DriverAvailabilityController extends Controller
{
    public function toggle(Request $request)
    {
        $user = $request->user();
        $driver = $user?->driver;

        if (!$driver) {
            Log::warning('Non-driver user attempted to toggle availability.', ['user_id' => Auth::id()]);
            return back()->withErrors(['error' => 'User is not a driver.']);
        }

        $newStatus = !$driver->available;

        // --- START: PERMIT VALIDATION ---
        // If the driver is trying to toggle ONLINE
        if ($newStatus === true) {
            // Eager load the activePermit relationship.
            // This relies on the 'activePermit' relation on your Driver model.
            $driver->load('activePermit');

            // Check if an active permit exists
            if (!$driver->activePermit) {
                Log::warning("Driver #{$driver->id} (User ID: {$user->id}) tried to go ONLINE with no active permit.");
                
                // Redirect back with a specific error message
                return back()->withErrors(['error' => 'You cannot go online. Your permit is not active, has expired, or is not yet approved.']);
            }
        }
        // --- END: PERMIT VALIDATION ---

        // If toggling OFF, or if the permit check passed, proceed.
        try {
            // Update driver model (Spatie automatically tracks this 'available' change via the trait)
            $driver->available = $newStatus;
            $driver->save();

            // === ADD CUSTOM AUDIT LOG (Provides more context) ===
            activity()
                ->causedBy($user) // The driver's user account
                ->performedOn($driver)   // The driver model itself
                ->withProperties(['new_status' => $newStatus ? 'online' : 'offline']) // Add context
                ->log('Driver Availability Toggled'); // Description of the action
            // === END AUDIT LOG ===

            Log::info("Driver #{$driver->id} availability toggled to " . ($newStatus ? 'Online' : 'Offline'));

            return back()->with('success', 'Availability set to '.($driver->available ? 'Available' : 'Unavailable').'.');

        } catch (\Exception $e) {
            Log::error("Failed to toggle availability for Driver #{$driver->id}: " . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to update availability status due to a server error.']);
        }
    }
}
