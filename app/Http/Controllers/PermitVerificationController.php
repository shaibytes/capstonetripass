<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permit;
use Illuminate\Http\Request;

class PermitVerificationController extends Controller
{
    public function verify(Request $request, Permit $permit)
    {
        $data = $request->validate([
            'permit_number' => ['required','string','max:255','unique:permits,permit_number'],
            'expiry_date'   => ['required','date'], // set to Jan 31 of the cycle year typically
        ]);

        if ($permit->status !== 'ready_for_verification') {
            return response()->json(['error' => 'Permit not ready for verification.'], 422);
        }

        // “verified = already paid” per your rule
        $permit->update([
            'permit_number' => $data['permit_number'],
            'expiry_date'   => $data['expiry_date'],
            'status'        => 'active',
            'verified_at'   => now('Asia/Manila'),
            'verified_by'   => $request->user()?->id, // optional
            'is_open'       => false,
        ]);

        return response()->json(['permit' => $permit]);
    }
}
