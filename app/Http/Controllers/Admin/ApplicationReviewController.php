<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permit;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ApplicationReviewController extends Controller
{
    /**
     * List permits awaiting review (status = pending).
     */
    public function index()
{
    $permits = \App\Models\Permit::with(['driver'])
        ->where('status', 'pending')
        ->orderByDesc('created_at')
        ->get();

    $data = $permits->map(fn($p) => [
        'id'     => $p->id,
        'driver' => trim($p->driver->first_name.' '.($p->driver->middle_name ? $p->driver->middle_name.' ' : '').$p->driver->last_name),
        'type'   => $p->type,
        'year'   => $p->cycle_year,
        'status' => $p->status,
        'submitted_at' => optional($p->submitted_at ?? $p->created_at)->toDateTimeString(),
    ]);

    return Inertia::render('Admin/Applications/Index', [
        'applications' => $data,
    ]);
}

    /**
     * Show one permit with its uploaded documents.
     */
   public function show(Permit $permit)
{
    $permit->load(['driver', 'documents']);

    return Inertia::render('Admin/Applications/Show', [
        'permit' => [
            'id' => $permit->id,
            'driver' => [
                'id' => $permit->driver->id,
                'name' => trim($permit->driver->first_name.' '.($permit->driver->middle_name ? $permit->driver->middle_name.' ' : '').$permit->driver->last_name),
                'contact' => $permit->driver->contact_number,
                'address' => $permit->driver->address,
            ],
            'type' => $permit->type,
            'status' => $permit->status,
            'cycle_year' => $permit->cycle_year,
            'submitted_at' => optional($permit->submitted_at ?? $permit->created_at)->toDateTimeString(),
            'rejection_reason' => $permit->rejection_reason,
        ],
        'documents' => $permit->documents->map(fn($d) => [
            'id' => $d->id,
            'doc_type' => $d->doc_type,
            'path' => $d->path,
            'mime' => $d->mime,
            'size' => $d->size,
            'uploaded_at' => optional($d->uploaded_at ?? $d->created_at)->toDateTimeString(),
        ]),
    ]);
}

    /**
     * Approve a pending application → status = approved.
     */
    public function approve(Request $request, Permit $permit)
    {
        if ($permit->status !== 'pending') {
            return response()->json(['error' => 'Only pending applications can be approved.'], 422);
        }

        $permit->update([
            'status'     => 'approved',
            'decided_at' => now('Asia/Manila'),
            'rejection_reason' => null,
        ]);

        return response()->json(['permit' => $permit->fresh()]);
    }

    /**
     * Reject an application → status = rejected, is_open=false (closed).
     */
    public function reject(Request $request, Permit $permit)
    {
        $data = $request->validate([
            'reason' => ['required','string','max:2000'],
        ]);

        if (!in_array($permit->status, ['pending', 'approved'])) {
            return response()->json(['error' => 'Only pending/approved applications can be rejected.'], 422);
        }

        $permit->update([
            'status'           => 'rejected',
            'rejection_reason' => $data['reason'],
            'decided_at'       => now('Asia/Manila'),
            'is_open'          => false,
        ]);

        return response()->json(['permit' => $permit->fresh()]);
    }
}
