<?php

namespace App\Http\Controllers;
use App\Models\Complaint;
use App\Models\ContactMessage; // Import the model
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log; // Optional: for logging


class ContactFormController extends Controller
{
    /**
     * Store a newly created contact message in storage.
     */
    public function store(Request $request)
    {
        // Validate the incoming request data
        $validatedData = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:5000'], // Limit message length
        ]);

        try {
            // Create a new record in the contact_messages table
            ContactMessage::create([
                'name' => $validatedData['name'],
                'email' => $validatedData['email'],
                'message' => $validatedData['message'],
                'status' => 'new', // Default status
            ]);

            Log::info('New contact message received from: ' . $validatedData['email']); // Optional logging

            // Redirect back to the contact page with a success message
            // Assumes you have a route named 'contact' for your contact page GET request
            return redirect()->route('contact')->with('success', 'Your message has been sent successfully! We will get back to you soon.');

        } catch (\Exception $e) {
            Log::error('Failed to save contact message: ' . $e->getMessage());
            // Redirect back with a generic error message
            return back()->withInput()->withErrors(['error' => 'Sorry, there was an error sending your message. Please try again later.']);
        }
    }
}