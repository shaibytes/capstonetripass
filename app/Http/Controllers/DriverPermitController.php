<?php

namespace App\Http\Controllers;

use App\Models\Permit;
use App\Models\PermitDocument;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use App\Models\PermitInvoice;
use App\Models\PermitInvoiceItem;

class DriverPermitController extends Controller
{
    // List the driver’s permits
    public function index(Request $request)
    {
        $driver = $request->user()?->driver;

        // Load QR token if driver exists
        if ($driver) {
            $driver->load('qrToken');
        }

        $permits = $driver
            ? Permit::with('documents')->where('driver_id', $driver->id)->latest('created_at')->get()
            : collect();

        return Inertia::render('Driver/Permits/Index', [
            'permits' => $permits->map(fn($p) => [
                'id'              => $p->id,
                'type'            => $p->type,
                'status'          => $p->status,
                'cycle_year'      => $p->cycle_year,
                'permit_number'   => $p->permit_number,
                // Use a cleaner format
                'expiry_date'     => optional($p->expiry_date)->format('M d, Y'),
                'created_at'      => $p->created_at->format('M d, Y'),
                // Add approved_at for modal
                'approved_at'     => optional($p->verified_at)->format('M d, Y'), 
            ]),
            'qr' => $driver?->qrToken, // <-- PASS THE QR TOKEN
        ]);
    }

    // Show unified Apply form
    public function create()
    {
        return Inertia::render('Driver/PermitApply');
    }

    // Store New or Renewal (based on 'type')
    public function store(Request $request)
    {
        $driver = $request->user()?->driver;

        // base validation
        $rules = [
            'type'            => ['required','in:new,renewal'],
            'brgy_clearance'  => ['required','file','mimes:jpg,jpeg,png,pdf','max:5120'],
            'orcr'            => ['required','file','mimes:jpg,jpeg,png,pdf','max:5120'],
            'license'         => ['required','file','mimes:jpg,jpeg,png,pdf','max:5120'],
            'cedula'          => ['required','file','mimes:jpg,jpeg,png,pdf','max:5120'],
            'police_clearance'=> ['required','file','mimes:jpg,jpeg,png,pdf','max:5120'],
        ];

        // conditional for renewal
        if ($request->input('type') === 'renewal') {
            $rules['previous_number'] = ['required','string','max:255'];
        }

        $data = $request->validate($rules);
        
        // --- Add check for open application ---
        $hasOpenApplication = Permit::where('driver_id', $driver->id)
            ->whereIn('status', ['pending', 'approved', 'scheduled', 'rescheduled', 'ready_for_verification', 'active'])
            ->exists();

        if ($hasOpenApplication) {
            return redirect()->route('driver.permits.index')
                ->withErrors(['error' => 'You already have an open or active permit application.']);
        }
        // --- End check ---

        $permit = Permit::create([
            'driver_id'     => $driver->id,
            'type'          => $data['type'],
            'status'        => 'pending',
            'cycle_year'    => now('Asia/Manila')->year,
            'previous_number' => $data['type'] === 'renewal' ? $data['previous_number'] : null,
            'is_open'       => true,
            'submitted_at'  => now('Asia/Manila'),
        ]);

        $this->saveDocs($request, $permit);

        return redirect()->route('driver.permits.index')
            ->with('success', ucfirst($data['type']).' application submitted. Status: Pending');
    }

    
    private function saveDocs(Request $request, \App\Models\Permit $permit): void
    {
        $disk = 'public';
        $base = "permits/{$permit->id}";
        $uploaderId = optional($request->user())->id;

        foreach (['brgy_clearance','orcr','license','cedula','police_clearance'] as $key) {
            if ($request->hasFile($key)) {
                $file = $request->file($key);
                $path = $file->store($base, $disk);

                \App\Models\PermitDocument::updateOrCreate(
                    ['permit_id' => $permit->id, 'doc_type' => $key],
                    [
                        'path'        => $path,
                        'mime'        => $file->getMimeType(),
                        'size'        => $file->getSize(),
                        'uploaded_by' => $uploaderId,
                        'uploaded_at' => now('Asia/Manila'),
                    ]
                );
            }
        }
    }
}

