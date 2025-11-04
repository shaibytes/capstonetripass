<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\QrToken;
use App\Models\Booking;
use App\Models\Permit; // <-- 1. IMPORT PERMIT
use App\Models\PermitInvoice;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class DriverDashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        // 1. Get the authenticated user's driver profile
        $driver = $request->user()?->driver;

        // 2. If the user is not a driver, return default data
        if (!$driver) {
            return Inertia::render('Driver/Dashboard', [
                'driver'        => null,
                'qr'            => null,
                'permit'        => null, // <-- No permit
                'bannerStats'   => [
                    'totalTrips'    => 0,
                    'monthlyIncome' => '0.00',
                    'averageRating' => 'N/A',
                ],
                'stats'         => [
                    'earnings' => '₱0.00', 
                    'rides'    => 0, 
                    'rating'   => 'N/A'
                ],
                'notifications' => [],
            ]);
        }

        // 3. Load QR Token
        $driver->load('qrToken');

        // (Your existing QR code generation logic)
        if (!$driver->qrToken) {
            $token = (string) Str::ulid();
            QrToken::create([
                'driver_id'    => $driver->id,
                'token'        => $token,
                'payload'      => route('qr.show', ['token' => $token]),
                'generated_at' => now(),
            ]);
            $driver->load('qrToken');
        }
        
        // --- 4. NEW PERMIT LOGIC ---
        // Get the single MOST RECENT permit application, whatever its status
        $latestPermit = $driver->permits()
                               ->latest('created_at') // Get the newest one
                               ->with([
                                  // Load the latest schedule AND that schedule's inspector
                                  'schedules' => fn($q) => $q->latest()
                                      ->with('inspector:id,first_name,last_name'), // <-- 
                                      
                                   // 2. LOAD THE INVOICE AND ITS ITEMS
                                  'invoice.items'
                               ])
                               ->first();

        // --- 5. CALCULATE STATS ---
        $totalTrips = Booking::where('driver_id', $driver->id)
            ->where('status', 'completed')
            ->count();
            
        $monthlyIncome = Booking::where('driver_id', $driver->id)
            ->where('status', 'completed')
            ->whereMonth('completed_at', Carbon::now()->month)
            ->whereYear('completed_at', Carbon::now()->year)
            ->sum('fare');
            
        $averageRating = Booking::where('driver_id', $driver->id)
            ->whereNotNull('rating')
            ->avg('rating');

        $todaysEarnings = Booking::where('driver_id', $driver->id)
            ->where('status', 'completed')
            ->whereDate('completed_at', Carbon::today())
            ->sum('fare');
            
        $ridesThisWeek = Booking::where('driver_id', $driver->id)
            ->where('status', 'completed')
            ->whereBetween('completed_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])
            ->count();

        $notifications = [];

        // 6. PASS ALL DATA TO THE VIEW
        return Inertia::render('Driver/Dashboard', [
            'driver' => [
                'name' => $driver->first_name, 
            ],
            'qr' => $driver->qrToken,

            // --- 7. PASS THE NEW PERMIT OBJECT ---
            'permit' => $latestPermit ? [
                'status'           => $latestPermit->status,
                'permit_number'    => $latestPermit->permit_number,
                'rejection_reason' => $latestPermit->rejection_reason,
                // 'verified_at' is the "Date Approved" from your payment controller
                'approved_at'      => optional($latestPermit->verified_at)->format('M d, Y'),
                'expiry_date'      => optional($latestPermit->expiry_date)->format('M d, Y'),
                // Pass detailed schedule info for the modal
                'schedule' => $latestPermit->schedules->first() ? [
    'date'      => optional($latestPermit->schedules->first()->scheduled_at)->format('M d, Y (l)'),
    'time'      => optional($latestPermit->schedules->first()->scheduled_at)->format('g:i A'),
    'place'     => $latestPermit->schedules->first()->place,
    'inspector' => $latestPermit->schedules->first()->inspector // <-- RIGHT
                     ? $latestPermit->schedules->first()->inspector->first_name . ' ' . $latestPermit->schedules->first()->inspector->last_name
                     : 'N/A',
] : null,
            



            // --- 3. ADD THIS NEW INVOICE DATA ---
                'invoice'  => $latestPermit->invoice ? [
                    'total_amount' => number_format($latestPermit->invoice->total_amount, 2),
                    'balance'      => number_format($latestPermit->invoice->balance, 2),
                    'items'        => $latestPermit->invoice->items,
                    'status'       => $latestPermit->invoice->status,
                ] : null,
                
            ] : null,

            'bannerStats'   => [
                'totalTrips'    => $totalTrips,
                'monthlyIncome' => number_format($monthlyIncome, 2),
                'averageRating' => number_format($averageRating ?? 0, 1),
            ],
            
            'stats'         => [
                'earnings' => '₱' . number_format($todaysEarnings, 2),
                'rides'    => $ridesThisWeek,
                'rating'   => number_format($averageRating ?? 0, 1),
            ],
            
            'notifications' => $notifications,
        ]);
    }
}