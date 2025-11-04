<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Booking;
use Illuminate\Support\Facades\Log; // <-- 1. Import Log

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
*/

Broadcast::channel('booking.{bookingId}', function ($user, $bookingId) {
    
    // --- 2. Add Logging ---
    Log::debug("[Broadcast Auth Attempt] Channel: booking.{$bookingId}", [
        'User ID' => $user ? $user->id : 'Guest (Not Authenticated)',
        'User Role' => $user ? $user->role : 'N/A',
        'Has Passenger Profile' => $user ? !is_null($user->passenger) : 'N/A',
        'Passenger ID' => $user && $user->passenger ? $user->passenger->id : 'N/A',
    ]);

    $booking = Booking::find($bookingId);
    if (!$booking) {
         Log::warning("[Broadcast Auth Failed] Booking #{$bookingId} not found.");
         return false;
    }

    Log::debug("[Broadcast Auth Booking Check] Booking #{$bookingId}", [
        'Booking Passenger ID' => $booking->passenger_id,
        'Booking Driver ID' => $booking->driver_id,
        'Booking Offered Driver ID' => $booking->offered_driver_id,
    ]);
    // --- End Logging ---


    if ($booking && $user) {
         // Check for passenger
         if ($user->passenger && $user->passenger->id === $booking->passenger_id) {
             Log::info("[Broadcast Auth Success] User #{$user->id} (Passenger) authorized for booking.{$bookingId}");
             return true;
         }
         // Check for driver
         if ($user->driver && ($user->driver->id === $booking->driver_id || $user->driver->id === $booking->offered_driver_id) ) {
              Log::info("[Broadcast Auth Success] User #{$user->id} (Driver) authorized for booking.{$bookingId}");
              return true;
         }
    }

    Log::warning("[Broadcast Auth Failed] User #{$user->id} DENIED access to booking.{$bookingId}");
    return false;
});

// === ADD THIS NEW CHANNEL ===
Broadcast::channel('passenger.{passengerId}', function ($user, $passengerId) {
    // Check if the authenticated user is a passenger AND
    // if their passenger ID matches the channel's passengerId
    $isAuthorized = $user->passenger && $user->passenger->id == $passengerId;
    
    if ($isAuthorized) {
        Log::info("[Broadcast Auth Success] User #{$user->id} authorized for passenger.{$passengerId}");
    } else {
        Log::warning("[Broadcast Auth Failed] User #{$user->id} DENIED access to passenger.{$passengerId}");
    }
    
    return $isAuthorized;
});


// === ADD THIS NEW CHANNEL FOR INSPECTORS ===
Broadcast::channel('inspector.{inspectorId}', function ($user, $inspectorId) {
    // Check if the authenticated user is an inspector AND
    // if their inspector ID matches the channel's inspectorId
    $isAuthorized = $user->inspector && $user->inspector->id == $inspectorId;

    if ($isAuthorized) {
        Log::info("[Broadcast Auth Success] User #{$user->id} authorized for inspector.{$inspectorId}");
    } else {
        Log::warning("[Broadcast Auth Failed] User #{$user->id} DENIED access to inspector.{$inspectorId}");
    }

    return $isAuthorized;
});


// === ADD THIS NEW CHANNEL FOR DRIVERS ===
Broadcast::channel('driver.{driverId}', function ($user, $driverId) {
    // Check if the authenticated user is a driver AND
    // if their driver ID matches the channel's driverId
    $isAuthorized = $user->driver && $user->driver->id == $driverId;

    if ($isAuthorized) {
        Log::info("[Broadcast Auth Success] User #{$user->id} authorized for driver.{$driverId}");
    } else {
        Log::warning("[Broadcast Auth Failed] User #{$user->id} DENIED access to driver.{$driverId}");
    }

    return $isAuthorized;
});