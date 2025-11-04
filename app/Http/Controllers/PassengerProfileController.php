<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Models\User;

class PassengerProfileController extends Controller
{
    /**
     * Update the passenger's text-based profile information.
     */
    public function updateInfo(Request $request): RedirectResponse
    {
        $user = $request->user();
        $passenger = $user->passenger;

        if (!$passenger) {
            return Redirect::back()->with('error', 'Passenger profile not found.')->withInput();
        }

        // 1. Validate ONLY text fields
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'contact_number' => ['required', 'string', 'regex:/^09[0-9]{9}$/'],
            'address' => ['required', 'string', 'max:255'],
            'sex' => ['required', Rule::in(['Male', 'Female', 'Other'])],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique(User::class)->ignore($user->id)
            ],
            // 'photo' validation is removed from here
        ], [
            'contact_number.regex' => 'Phone number must be 11 digits and start with 09.'
        ]);

        // 2. Update the Passenger model info
        $passenger->forceFill([
            'first_name' => $validated['first_name'],
            'middle_name' => $validated['middle_name'],
            'last_name' => $validated['last_name'],
            'contact_number' => $validated['contact_number'],
            'address' => $validated['address'],
            'sex' => $validated['sex'],
        ]);
        $passenger->save();

        // 3. Update the User model info
        $user->forceFill([
            'email' => $validated['email'],
        ]);
        
        $user->save();

        // 4. Redirect back with success
        return Redirect::route('passenger.profile.show')->with('success', 'Profile updated successfully!');
    }

    /**
     * Update the passenger's profile photo.
     */
    public function updatePhoto(Request $request): RedirectResponse
    {
        $passenger = $request->user()->passenger;

        if (!$passenger) {
            return Redirect::back()->with('error', 'Passenger profile not found.')->withInput();
        }

        // 1. Validate ONLY the photo
        $validated = $request->validate([
            'photo' => ['required', 'image', 'max:5120'], // 5MB Max
        ]);

        // 2. Handle the Profile Photo Upload
        // Delete the old photo if it exists
        if ($passenger->profile_photo_path) {
            Storage::disk('public')->delete($passenger->profile_photo_path);
        }
        
        // Store the new one
        $path = $request->file('photo')->store('profile-photos', 'public');
        $passenger->forceFill(['profile_photo_path' => $path]);
        $passenger->save();

        // 3. Redirect back with success
        return Redirect::route('passenger.profile.show')->with('success', 'Photo updated successfully!');
    }
}