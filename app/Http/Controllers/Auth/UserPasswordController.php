<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth; // <-- ✅ ADDED THIS LINE
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Log;

class UserPasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        
        // 1. Validation
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'The current password you provided is incorrect.',
            'password.different' => 'The new password must be different from the current password.',
        ]);

        try {
            // 2. Update the password
            $user->update([
                'password' => Hash::make($validated['password']),
            ]);

            // 3. Log user out everywhere else
            Auth::guard('web')->logoutOtherDevices($validated['current_password']);

            // 4. Determine redirect route
            $redirectRoute = match ($user->role) {
                'driver' => 'driver.profile.show',
                'passenger' => 'passenger.profile.show',
                'inspector' => 'inspector.profile.show',
                'admin' => 'admin.dashboard',
                default => 'home', 
            };
            
            // 5. Success message
            return Redirect::route($redirectRoute)->with('success', 'Password updated successfully!');

        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error("Password update failed for User ID {$user->id}: " . $e->getMessage());
            return back()->with('error', 'An internal error occurred while updating the password.');
        }
    }
}