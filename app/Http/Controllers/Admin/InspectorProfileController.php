<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use App\Models\User;

class InspectorProfileController extends Controller
{
    /**
     * Update the inspector's profile information, handling personal info and photo updates/removals.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $inspector = $user->inspector;

        if (!$inspector) {
            return Redirect::back()->with('error', 'Inspector profile not found.')->withInput();
        }
        
        // 1. --- Handle Profile Photo Removal (DELETE request flag) ---
        if ($request->isMethod('delete') && $request->get('remove_photo')) {
            if ($inspector->profile_photo_path) {
                Storage::disk('public')->delete($inspector->profile_photo_path);
                $inspector->forceFill(['profile_photo_path' => null])->save();
            }
            return Redirect::route('inspector.profile.show')->with('success', 'Profile photo removed successfully!');
        }

        // 2. --- Handle Profile Photo Upload (POST/PATCH request with file) ---
        if ($request->hasFile('photo')) {
            $request->validate(['photo' => ['nullable', 'image', 'max:5120']]);
            
            $path = $request->file('photo')->store('profile-photos', 'public');
            
            if ($inspector->profile_photo_path) {
                Storage::disk('public')->delete($inspector->profile_photo_path);
            }
            
            $inspector->forceFill(['profile_photo_path' => $path])->save();
            return Redirect::route('inspector.profile.show')->with('success', 'Profile photo updated successfully!');
        }

        // 3. --- Handle Personal Information Update (PATCH request) ---
        $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'contact_number' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:255'],
        ]);

        $inspector->fill($request->only([
            'first_name',
            'middle_name',
            'last_name',
            'contact_number',
            'address',
        ]))->save();

        return Redirect::route('inspector.profile.show')->with('success', 'Personal information updated successfully!');
    }
}