<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PermitInvoice;
use App\Models\PermitPayment;
use App\Models\Permit;
use App\Models\Driver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Notifications\DriverNotification;
use Carbon\Carbon;
// No need to import ActivityLogger if using global activity() helper

class PermitPaymentController extends Controller
{
    /**
     * Display a listing of the permit invoices.
     */
    public function index()
    {
       $invoices = PermitInvoice::whereIn('status', ['unpaid', 'partially_paid', 'paid'])
            // 👇 UPDATED: Eager load profile_photo_path and contact_number
            ->with(['driver:id,first_name,last_name,profile_photo_path,contact_number', 'permit:id,created_at'])
            ->orderByRaw("FIELD(status, 'unpaid', 'partially_paid', 'paid')")
            ->orderBy('updated_at', 'desc')
            ->get();

        $formattedInvoices = $invoices->map(function ($invoice) {
             // Handle cases where a driver might be missing
             if (!$invoice->driver) {
                return null;
             }

             // NOTE: Assuming your Driver Model has the accessors:
             // - getProfilePhotoUrlAttribute()
             // - getInitialAttribute()
             // which is necessary for this to work just like in the Inspections Controller.
             
            return [
                'invoice_id'       => $invoice->id,
                'permit_id'        => $invoice->permit_id,
                'total_amount'     => number_format($invoice->total_amount, 2),
                'balance'          => number_format($invoice->balance, 2),
                'status'           => $invoice->status,
                'application_date' => optional(optional($invoice->permit)->created_at)->format('F d, Y'),

                // 👇 ADDED: Driver details including photo info
                'driver_name'      => optional($invoice->driver)->first_name . ' ' . optional($invoice->driver)->last_name,
                'driver_contact'   => optional($invoice->driver)->contact_number,
                'driver_photo_url' => optional($invoice->driver)->profile_photo_url,
                'driver_initial'   => optional($invoice->driver)->initial,
            ];
        })->filter(); // Filter out any null entries if a driver was missing

        return Inertia::render('Admin/Payments', [
            'invoices' => $formattedInvoices,
        ]);
    }
    /**
     * Show the full details for a single invoice.
     */
    public function show(PermitInvoice $invoice)
    {
        $invoice->load(['driver', 'permit', 'items', 'payments']);
        return response()->json($invoice);
    }

    /**
     * Store a new payment for an invoice.
     */
    public function store(Request $request, PermitInvoice $invoice)
    {
        if ($invoice->status === 'paid') {
            return back()->withErrors(['error' => 'This invoice has already been fully paid.']);
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', function ($attribute, $value, $fail) use ($invoice) {
                if ((floatval($value) - floatval($invoice->balance)) > 0.001) {
                    $fail("The payment amount cannot exceed the balance due of ₱" . number_format($invoice->balance, 2) . ".");
                }
            }],
            'payment_method' => ['required', 'string', 'max:50'],
            'official_receipt_number' => ['required', 'string', 'max:255', 'unique:permit_payments,official_receipt_number'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'paid_at' => ['required', 'date'],
        ]);

        try {
            DB::transaction(function () use ($invoice, $data, $request) {
                // 1. Create payment record
                $payment = $invoice->payments()->create([
                    'driver_id' => $invoice->driver_id,
                    'amount' => $data['amount'],
                    'payment_method' => $data['payment_method'],
                    'official_receipt_number' => $data['official_receipt_number'],
                    'notes' => $data['notes'],
                    'paid_at' => $data['paid_at'],
                ]);

                // 2. Recalculate totals
                $totalPaid = $invoice->payments()->sum('amount');
                $balance = $invoice->total_amount - $totalPaid;

                // 3. Update invoice (Spatie might log this if trait is added to PermitInvoice)
                $invoice->amount_paid = $totalPaid;
                $newInvoiceStatus = ($balance <= 0.001) ? 'paid' : 'partially_paid';
                $invoice->status = $newInvoiceStatus;
                $invoice->save();

                // 4. Update permit
                $permit = $invoice->permit;
                 if ($permit) {
                    $permit->load('driver.user');
                    $driverUser = $permit->driver?->user;
                    $permit->payment_status = $invoice->status; // Logged by Spatie trait on Permit

                    if ($invoice->status === 'paid') {
                        // Activate permit (Spatie logs status, number, expiry change via trait)
                        $permit->status = 'active';
                        $verificationDate = Carbon::parse($data['paid_at']);
                        $expiryDate = Carbon::create($permit->cycle_year + 1, 1, 31)->endOfDay();
                        $permit->permit_number = 'PN-' . $permit->cycle_year . '-' . str_pad($permit->id, 5, '0', STR_PAD_LEFT);
                        $permit->expiry_date = $expiryDate;
                        $permit->verified_at = $verificationDate;
                        $permit->verified_by = Auth::id();

                        // === ADD CUSTOM AUDIT LOG for Permit Activation Action ===
                        activity()
                            ->causedBy(Auth::user()) // Admin User
                            ->performedOn($permit) // Log against the Permit
                            ->withProperties([
                                'invoice_id' => $invoice->id,
                                'payment_id' => $payment->id,
                                'permit_number' => $permit->permit_number,
                                'expiry_date' => $permit->expiry_date->toDateString(),
                                'total_paid' => $totalPaid
                            ])
                            ->log('Permit Activated');
                        // === END AUDIT LOG ===

                        // --- Update Driver Availability ---
                        if ($permit->driver) {
                            $permit->driver()->update(['available' => 1]); // Spatie logs this change via trait
                            Log::info("Set Driver #{$permit->driver_id} availability to ON after permit activation.");
                        } else {
                            Log::warning("Driver not found for Permit ID {$permit->id} when trying to set availability.");
                        }

                        // === Notify Driver: Permit Activated ===
                         if ($driverUser) {
                             $driverUser->notify(new DriverNotification(
                                 title: 'Permit Activated!',
                                 message: "Payment confirmed. Your Permit #{$permit->permit_number} is now active until " . $expiryDate->format('M d, Y') . ".",
                                 url: route('driver.permit.status'),
                                 icon: 'fa-id-card'
                             ));
                              Log::info("Sent 'Permit Activated' notification to Driver User #{$driverUser->id} for Permit #{$permit->id}.");
                         } else {
                              Log::warning("Could not find User for Driver associated with Permit #{$permit->id} to send activation notification.");
                         }

                    } else { // Partially Paid
                         // === ADD CUSTOM AUDIT LOG for Partial Payment Action ===
                         activity()
                            ->causedBy(Auth::user()) // Admin User
                            ->performedOn($invoice) // Log against the Invoice
                            ->withProperties([
                                'payment_id' => $payment->id,
                                'amount_paid_this_transaction' => $data['amount'],
                                'new_total_paid' => $totalPaid,
                                'new_balance' => $balance,
                                'permit_id' => $permit->id
                            ])
                            ->log('Partial Permit Payment Recorded');
                         // === END AUDIT LOG ===

                        // === Notify Driver: Partial Payment ===
                         if ($driverUser) {
                             $driverUser->notify(new DriverNotification(
                                 title: 'Payment Received',
                                 message: "Partial payment of ₱" . number_format($data['amount'], 2) . " received. Remaining balance: ₱" . number_format($balance, 2) . ".",
                                 url: route('driver.permit.status'),
                                 icon: 'fa-receipt',
                                 additionalData: ['amount_paid' => $data['amount'], 'balance_due' => $balance]
                             ));
                              Log::info("Sent 'Partial Payment' notification to Driver User #{$driverUser->id} for Invoice #{$invoice->id}. Balance: {$balance}");
                         } else {
                              Log::warning("Could not find User for Driver associated with Invoice #{$invoice->id} to send partial payment notification.");
                         }
                    }
                    $permit->save();
                 } else {
                     Log::warning("PermitPaymentController@store: Permit with ID {$invoice->permit_id} not found for Invoice ID {$invoice->id}. Cannot update permit status or notify driver/log activity.");
                 }
            }); // End DB Transaction

        } catch (\Exception $e) {
            Log::error("Payment store failed for Invoice ID {$invoice->id}: " . $e->getMessage());
            return back()->withErrors(['error' => 'Payment failed to save. Check O.R. number uniqueness or contact support.']);
        }

        return redirect()->route('admin.payments')->with('success', 'Payment logged successfully!');
    }
}