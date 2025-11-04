<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permit;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PermitVerificationController extends Controller
{
    // Show a simple form (stub)
    public function create(Permit $permit)
    {
        return Inertia::render('Admin/Permits/Verify', [
            'permit' => [
                'id'     => $permit->id,
                'status' => $permit->status,
            ],
        ]);
    }

    // Handle form submit (stub)
    public function store(Request $request, Permit $permit)
    {
        // TODO: implement later
        return back()->with('success', 'Stub: verification not implemented yet.');
    }
}
