<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\Booking; // <-- Import Booking
use App\Events\DriverLocationUpdated; // <-- Import Event
use App\Http\Controllers\Traits\HandlesLocation; // <-- Import Trait for distance calculation

class DriverLocationController extends Controller
{
    use HandlesLocation; // <-- Use Trait

    /**
     * Update the authenticated driver's last known location.
     */
    public function update(Request $request)
    {
        // Get the authenticated user and their driver profile
        $user = Auth::user();
        if (!$user || !$user->driver) {
            return response()->json(['message' => 'Unauthenticated or not a driver.'], 403);
        }
        $driver = $user->driver;

        // Validate incoming data
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'min:-90', 'max:90'],
            'longitude' => ['required', 'numeric', 'min:-180', 'max:180'],
        ]);

        // Update driver's location fields
        try {
            $driver->last_known_lat = $validated['latitude'];
            $driver->last_known_lng = $validated['longitude'];
            $driver->location_updated_at = now();
            $driver->save();

            Log::info("Updated location for Driver #{$driver->id}", $validated);

            // === EDIT: ADD THIS BLOCK ===
            // After saving, check for an active booking and broadcast the location
            $activeBooking = Booking::where('driver_id', $driver->id)
                                     ->whereIn('status', ['accepted', 'scheduled', 'en_route_pickup', 'arrived_pickup', 'ongoing'])
                                     ->first();

            if ($activeBooking) {
                // Calculate ETA and Distance to the *next* waypoint (pickup or dropoff)
                $etaText = '...'; // Placeholder
                $distanceText = '...'; // Placeholder
                $targetLat = $activeBooking->pickup_lat;
                $targetLng = $activeBooking->pickup_lng;

                // If ride is ongoing, target the dropoff location instead
                if ($activeBooking->status === 'ongoing') {
                    $targetLat = $activeBooking->dropoff_lat;
                    $targetLng = $activeBooking->dropoff_lng;
                }
                
                // Use Haversine for simple "as the crow flies" distance
                $distanceInKm = $this->haversineDistance(
                    $validated['latitude'],
                    $validated['longitude'],
                    $targetLat,
                    $targetLng
                );
                $distanceText = round($distanceInKm, 1) . ' km';

                // TODO: A real ETA would require a routing service (like Geoapify Routing API)
                // For now, we can estimate based on distance (e.g., 2.5 mins per km)
                $etaInMinutes = round($distanceInKm * 2.5);
                $etaText = $etaInMinutes > 1 ? "{$etaInMinutes} mins" : "1 min";


                event(new DriverLocationUpdated(
                    $activeBooking->id,
                    $driver->id,
                    $validated['latitude'],
                    $validated['longitude'],
                    $etaText,
                    $distanceText
                ));
            }
            // === END OF ADDED BLOCK ===

            return response()->json([
                'message' => 'Location updated successfully.',
                'latitude' => $driver->last_known_lat,
                'longitude' => $driver->last_known_lng,
                'updated_at' => $driver->location_updated_at->toIso8601String(),
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to update location for Driver #{$driver->id}: " . $e->getMessage());
            return response()->json(['message' => 'Failed to update location.'], 500);
        }
    }
}