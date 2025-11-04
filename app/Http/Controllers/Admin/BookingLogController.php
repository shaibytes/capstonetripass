<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;

class BookingLogController extends Controller
{
    /**
     * Display a listing of all bookings.
     */
    public function index()
    {
        $bookings = Booking::with([
            'driver' => function ($query) {
                $query->select('id', 'user_id', 'first_name', 'last_name', 'profile_photo_path');
            },
            'passenger' => function ($query) {
                $query->select('id', 'user_id', 'first_name', 'last_name', 'profile_photo_path');
            },
        ])
        ->orderBy('scheduled_at', 'desc')
        ->paginate(20);

        $formattedBookings = $bookings->through(function ($booking) {
            $getPhotoUrl = fn($profile) => $profile?->profile_photo_path ? Storage::url($profile->profile_photo_path) : null;
            $getInitials = fn($profile) => $profile?->first_name ? strtoupper($profile->first_name[0]) : '?';

            return [
                'id' => $booking->id,
                'driver_name' => optional($booking->driver)->first_name . ' ' . optional($booking->driver)->last_name,
                'driver_photo_url' => $getPhotoUrl($booking->driver),
                'driver_initial' => $getInitials($booking->driver),
                'passenger_name' => optional($booking->passenger)->first_name . ' ' . optional($booking->passenger)->last_name,
                'passenger_photo_url' => $getPhotoUrl($booking->passenger),
                'passenger_initial' => $getInitials($booking->passenger),
                'scheduled_at_formatted' => optional($booking->scheduled_at)->format('M d, Y, h:i A'),
                'pickup_address' => $booking->pickup_address,
                'dropoff_address' => $booking->dropoff_address,
                'status' => $booking->status,
                // ✅ ADD FARE
                'fare_formatted' => '₱' . number_format($booking->fare ?? 0, 2), // Format fare with currency
            ];
        });

        return Inertia::render('Admin/BookingLogs', [
            'bookings' => $formattedBookings,
        ]);
    }
}