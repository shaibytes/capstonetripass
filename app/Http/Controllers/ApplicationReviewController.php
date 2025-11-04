<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permit;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ApplicationReviewController extends Controller
{
    /** Admin > Pending list */
    public function index()
    {
        $permits = Permit::with(['driver'])
            ->where('status', 'pending')
            ->orderByDesc('created_at')
            ->get();

        $applications = $permits->map(function ($p) {
            return [
                'id'           => $p->id,
                'driver'       => trim($p->driver->first_name.' '.($p->driver->middle_name ? $p->driver->middle_name.' ' : '').$p->driver->last_name),
                'type'         => $p->type,
                'year'         => $p->cycle_year,
                'status'       => $p->status,
                'submitted_at' => optional($p->submitted_at ?? $p->created_at)->toDateTimeString(),
            ];
        });

        return Inertia::render('Admin/Applications/Index', [
            'applications' => $applications,
        ]);
    }

    /** Admin > Application details */
    public function show(Permit $permit)
    {
        \Log::info('SHOW HIT', ['id' => $permit->id, 'url' => request()->fullUrl()]);

        $permit->load(['driver', 'documents']);

        return Inertia::render('Admin/Applications/Show', [
            'permit' => [
                'id'            => $permit->id,
                'driver'        => [
                    'id'      => $permit->driver->id,
                    'name'    => trim($permit->driver->first_name.' '.($permit->driver->middle_name ? $permit->driver->middle_name.' ' : '').$permit->driver->last_name),
                    'contact' => $permit->driver->contact_number,
                    'address' => $permit->driver->address,
                ],
                'type'            => $permit->type,
                'status'          => $permit->status,
                'cycle_year'      => $permit->cycle_year,
                'submitted_at'    => optional($permit->submitted_at ?? $permit->created_at)->toDateTimeString(),
                'rejection_reason'=> $permit->rejection_reason,
            ],
            'documents' => $permit->documents->map(function ($d) {
                return [
                    'id'          => $d->id,
                    'doc_type'    => $d->doc_type,
                    'path'        => $d->path,
                    'mime'        => $d->mime,
                    'size'        => (int) $d->size,
                    'uploaded_at' => optional($d->uploaded_at ?? $d->created_at)->toDateTimeString(),
                ];
            }),
        ]);
    }

    /** Approve -> redirect back to show */
    public function approve(Request $request, Permit $permit)
    {
        if ($permit->status !== 'pending') {
            return back()->withErrors(['permit' => 'Only pending applications can be approved.']);
        }

        \Log::info('APPROVE HIT', [
            'id'   => $permit->id,
            'from' => url()->previous(),
        ]);

        $permit->update([
            'status'           => 'approved',
            'decided_at'       => now('Asia/Manila'),
            'rejection_reason' => null,
        ]);

        // Redirect to the named show route (which we’ll map to /review path)
        return redirect()
            ->route('admin.applications.show', $permit->id)
            ->with('success', 'Application approved.');
    }

    /** Reject -> redirect back to show */
    public function reject(Request $request, Permit $permit)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        if (!in_array($permit->status, ['pending', 'approved'], true)) {
            return back()->withErrors(['permit' => 'Only pending/approved applications can be rejected.']);
        }

        \Log::info('REJECT HIT', [
            'id'     => $permit->id,
            'reason' => $data['reason'],
            'from'   => url()->previous(),
        ]);

        $permit->update([
            'status'           => 'rejected',
            'rejection_reason' => $data['reason'],
            'decided_at'       => now('Asia/Manila'),
            'is_open'          => false,
        ]);

        return redirect()
            ->route('admin.applications.show', $permit->id)
            ->with('success', 'Application rejected.');
    }
}
