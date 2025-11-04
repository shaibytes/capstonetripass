<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class InspectorLoginController extends Controller
{
    public function create()
    {
        return view('auth.inspector.login');
    }

    public function store(Request $request)
    {
        // 1. Validate 'email' instead of 'login'
        $data = $request->validate([
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        // 2. Attempt authentication directly with the email credential
        if (!Auth::attempt(['email' => $data['email'], 'password' => $data['password']], (bool)($data['remember'] ?? false))) {
            // 3. Throw validation error against the 'email' field
            throw ValidationException::withMessages(['email' => 'Invalid credentials.']);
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

        if (auth()->user()->role !== 'inspector') {
            Auth::logout();
            // 4. Ensure error message key matches the input field
            throw ValidationException::withMessages(['email' => 'This portal is for inspectors only.']);
        }

        auth()->user()->forceFill(['last_login_at' => now()])->save();

        return redirect()->route('inspector.dashboard');
    }

    // 5. The 'credentials' method is no longer necessary and has been removed.

    public function destroy(Request $request)
    {
        // 1. Log the user out from the 'web' guard.
        Auth::guard('web')->logout();

        // 2. Invalidate the old session to clear all data.
        $request->session()->invalidate();

        // 3. Regenerate a new session token for security.
        $request->session()->regenerateToken();

        // 4. Redirect the user to the homepage.
        return redirect()->route('portal');
    }
}