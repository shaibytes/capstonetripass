<?php

namespace App\Http\Controllers;

use App\Models\QrToken;
use App\Models\QrScan;
use Illuminate\Http\Request;
use Inertia\Inertia;

class QrController extends Controller
{
    /**
     * Public QR endpoint: /qr/{token}
     * Shows driver + active permit details and logs a scan.
     */
    // app/Http/Controllers/QrController.php

    public function show(Request $request, string $token)
    {
        $qr = QrToken::with([
            'driver',
            'driver.activePermit',       // current active permit, if any
            'driver.permits' => fn($q) => $q->orderByDesc('id'),
        ])->where('token', $token)->firstOrFail();

        // Log the scan (unchanged)
        \App\Models\QrScan::create([
            'driver_id'          => $qr->driver_id,
            'qr_token'           => $token,
            'scanned_by_user_id' => optional($request->user())->id,
            'scanned_by_role'    => optional($request->user())->role,
            'ip'                 => $request->ip(),
            'user_agent'         => (string) $request->header('User-Agent'),
        ]);

        $driver = $qr->driver;

        // Prefer active permit; if none, show the latest permit’s status (so scanners see current state)
        $permit = $driver->activePermit ?: $driver->permits->first();

        return \Inertia\Inertia::render('Qr/Show', [
            // ONLY the required fields below:
            'driver_id'     => $driver->id,
            'permit_number' => $permit?->permit_number,
            'permit_status' => $permit?->status ?? 'no_record',
            'expiry_date'   => optional($permit?->expiry_date)?->toDateString(),
            'token'         => $qr->token,
            // 👈 This is the key line to add or uncomment
            'qr_code_url'   => $qr->payload, 


            // (Assuming your Driver model has these properties or accessors)
        // (The '??' provides safe defaults if the values are null)

        'issued_date'     => optional($permit?->verified_at)?->toDateString(), // Or $permit->issued_at if you have it
        'trips_completed' => $driver->trips_completed ?? 0,
        'rating'          => $driver->rating ?? null,
        ]);
    }
}