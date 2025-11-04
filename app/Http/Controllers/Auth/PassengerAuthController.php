<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Passenger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException; // 👈 ADDED
use Illuminate\Support\Str;

class PassengerAuthController extends Controller
{
    /**
     * Handle a passenger registration request.
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'email'       => ['required', 'string', 'email', 'max:255', 'unique:user,email'],
            'password'    => ['required', 'confirmed', Password::min(8)],
            'first_name'  => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name'   => ['required', 'string', 'max:255'],
        ]);

        // Auto-generate a unique username from the email
        $baseUsername = Str::before($data['email'], '@');
        $username = $baseUsername;
        $counter = 1;
        while (User::where('username', $username)->exists()) {
            $username = $baseUsername . $counter++;
        }

        // Create the User
        $user = User::create([
            'username' => $username,
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => 'passenger',
            'is_active' => true, // Ensure new users are active by default
        ]);

        // Create the Passenger
        Passenger::create([
            'user_id'     => $user->id,
            'first_name'  => $data['first_name'],
            'middle_name' => $data['middle_name'] ?? null,
            'last_name'   => $data['last_name'],
        ]);
        
        // Redirect to the login page with a success message
        return redirect()->route('passenger.login')->with('success', 'Registration successful! Please log in.');
    }

    /**
     * Handle a passenger login request.
     */
    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $credentials = [
            'email'    => $data['email'],
            'password' => $data['password'],
        ];

        if (!Auth::attempt($credentials, (bool)($data['remember'] ?? false))) {
            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->onlyInput('email');
        }

        // 🚨 NEW CHECK: BAN STATUS
        $user = Auth::user();
        if (!$user->is_active) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'Your account has been disabled. Please contact an administrator.',
            ]);
        }
        // 🚨 END NEW CHECK

        $request->session()->regenerate();

        if (auth()->user()->role !== 'passenger') {
            Auth::logout();
            return back()->withErrors([
                'email' => 'This portal is for passengers only.',
            ])->onlyInput('email');
        }

        auth()->user()->forceFill(['last_login_at' => now()])->save();

        return redirect()->route('passenger.dashboard');
    }


    public function destroy(Request $request)
    {
        // 1. Log the user out from the 'web' guard.
        Auth::guard('web')->logout();

        // 2. Invalidate the old session to clear all data.
        $request->session()->invalidate();

        // 3. Regenerate a new session token for security.
        $request->session()->regenerateToken();

        // 4. Redirect the user to the homepage.
        return redirect()->route('home');
    }
}