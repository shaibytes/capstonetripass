<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Driver;
use App\Models\QrToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException; // 👈 ADDED

class DriverAuthController extends Controller
{
    /**
     * Handle a driver registration request.
     */
    public function register(Request $request)
    {
        // --- 1. Simplified Validation ---
        $data = $request->validate([
            'email'       => ['required', 'string', 'email', 'max:255', 'unique:user,email'],
            'password'    => ['required', 'confirmed', Password::min(8)],
            'first_name'  => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name'   => ['required', 'string', 'max:255'],
        ]);

        // --- 2. Auto-generate a unique username (for database consistency) ---
        $baseUsername = Str::before($data['email'], '@');
        $username = $baseUsername;
        $counter = 1;
        while (User::where('username', $username)->exists()) {
            $username = $baseUsername . $counter++;
        }

        // --- 3. Create the User ---
        $user = User::create([
            'username' => $username,
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => 'driver',
            'is_active' => true, // Ensure new users are active by default
        ]);

        // --- 4. Create the Driver (without extra details) ---
        $driver = Driver::create([
            'user_id'     => $user->id,
            'first_name'  => $data['first_name'],
            'middle_name' => $data['middle_name'] ?? null,
            'last_name'   => $data['last_name'],
        ]);

        // --- 5. Generate the QR Token (No changes here) ---
        $token = (string) Str::ulid();
        QrToken::create([
            'driver_id'    => $driver->id,
            'token'        => $token,
            'payload'      => route('qr.show', ['token' => $token]),
            'generated_at' => now(),
        ]);

        
        return redirect()->route('driver.login');
    }

    /**
     * Handle a driver login request.
     */
    public function login(Request $request)
    {
        // --- 1. Simplified Validation (Only email and password) ---
        $data = $request->validate([
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        // --- 2. Simplified Authentication Attempt ---
        $credentials = [
            'email'    => $data['email'],
            'password' => $data['password'],
        ];

        if (!Auth::attempt($credentials, (bool)($data['remember'] ?? false))) {
            return back()->withErrors(['email' => 'The provided credentials do not match our records.'])->onlyInput('email');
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

        // --- 3. Role check ---
        if (auth()->user()->role !== 'driver') {
            auth()->logout();
            return back()->withErrors(['email' => 'This account is not a driver account.']);
        }

        return redirect()->route('driver.dashboard');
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