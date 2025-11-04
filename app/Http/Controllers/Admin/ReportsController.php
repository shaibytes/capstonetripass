<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
// Note: You have an unused 'use App\Models\Complaint;' - this is fine, just noting.
use App\Models\Complaint;
use App\Models\RideFeedback;
use App\Mail\AdminReplyMail; 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ReportsController extends Controller
{
    /**
     * Display a listing of reports (complaints and contact messages).
     */
   public function index()
    {
        // Fetch new/unreplied contact messages
        $contactMessages = ContactMessage::where('status', 'new')
                            ->latest()
                            ->get();

        // Fetch new/unreplied passenger complaints
        $complaints = RideFeedback::whereNotNull('report_reason')
                            ->where('report_status', 'new')
                            ->with(['passenger.user', 'driver', 'booking']) // Eager load relationships
                            ->latest()
                            ->get();

        // Combine and format the data for the view
        $reports = $contactMessages->map(fn($msg) => [
            'id' => $msg->id,
            'type' => 'contact', 
            'sender_name' => $msg->name,
            'sender_email' => $msg->email,
            'message' => $msg->message,
            'received_at_raw' => $msg->created_at,
            'received_at' => $msg->created_at->diffForHumans(),
            'status' => $msg->status,
            'context' => null, 
        ])->concat( 
            $complaints->map(fn($fb) => [
                'id' => $fb->id,
                'type' => 'complaint',
                
                // ✅ --- THIS IS THE UPDATED LINE ---
                'sender_name' => trim(optional($fb->passenger)->first_name . ' ' . optional($fb->passenger)->last_name) ?: 'Unknown Passenger',
                
                'sender_email' => optional($fb->passenger->user)->email ?? 'N/A', // This is still correct
                'message' => "Reason: " . ($fb->report_reason ?? 'N/A') . "\nDetails: " . ($fb->report_details ?? 'N/A'),
                'received_at_raw' => $fb->created_at,
                'received_at' => $fb->created_at->diffForHumans(),
                'status' => $fb->report_status,
                'context' => [ 
                    'Driver' => optional($fb->driver)->first_name . ' ' . optional($fb->driver)->last_name,
                    'Booking Date' => optional(optional($fb->booking)->scheduled_at)->format('M d, Y H:i A'),
                ],
            ])
        )->sortByDesc('received_at_raw') 
         ->values(); 

        return Inertia::render('Admin/Reports', [
            'reports' => $reports,
        ]);
    }
    /**
     * Send an email reply to a contact message or complaint.
     */
    public function reply(Request $request, string $type, int $id)
    {
        $validated = $request->validate([
            'reply_message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $replyMessage = $validated['reply_message'];
        $senderEmail = null;
        $originalMessage = '';
        $subject = 'Re: Your Tripass Inquiry'; // Default subject

        try {
            if ($type === 'contact') {
                $message = ContactMessage::findOrFail($id);
                if ($message->status === 'replied') {
                    return back()->withErrors(['error' => 'This message has already been replied to.']);
                }
                $senderEmail = $message->email;
                $originalMessage = $message->message;
                $subject = 'Re: Your Tripass Contact Message';

                // Update status
                $message->update([
                    'status' => 'replied',
                    'replied_at' => now(),
                    'replied_by' => Auth::id(),
                ]);

            } elseif ($type === 'complaint') {
                $feedback = RideFeedback::with('passenger.user')->findOrFail($id);
                 if ($feedback->report_status === 'replied') {
                    return back()->withErrors(['error' => 'This complaint has already been addressed.']);
                }
                $senderEmail = optional($feedback->passenger->user)->email;
                $originalMessage = "Reason: {$feedback->report_reason}\nDetails: {$feedback->report_details}";
                $subject = 'Re: Your Tripass Ride Report (Booking #' . $feedback->booking_id . ')';

                 // Update status
                 $feedback->update([
                    'report_status' => 'replied', // Assuming 'replied' is the status you want
                    // Add replied_at/replied_by if you add those columns later
                 ]);

            } else {
                return back()->withErrors(['error' => 'Invalid report type.']);
            }

            if (!$senderEmail) {
                 Log::warning("Could not send reply for {$type} ID {$id}: Sender email not found.");
                 return back()->withErrors(['error' => 'Could not find the sender\'s email address.']);
            }

            // Send the email
            Mail::to($senderEmail)->send(new AdminReplyMail($subject, $originalMessage, $replyMessage));

            Log::info("Admin reply sent via email for {$type} ID {$id} to {$senderEmail}");

            return redirect()->back()->with('success', 'Reply sent successfully!');

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
             Log::error("Failed to find {$type} with ID {$id} for replying.");
             return back()->withErrors(['error' => 'Report not found.']);
        } catch (\Exception $e) {
            Log::error("Failed to send reply for {$type} ID {$id}: " . $e->getMessage());
            // Attempt to revert status if update happened before mail failure (optional, needs careful implementation)
            return back()->withErrors(['error' => 'Failed to send email reply. Please check mail configuration and try again.']);
        }
    }
}