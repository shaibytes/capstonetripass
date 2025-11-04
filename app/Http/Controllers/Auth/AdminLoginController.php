<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AdminLoginController extends Controller
{
    // If you're using Inertia for the UI page, you may not need this create() method.
    public function create() { return view('auth.admin.login'); }

    public function store(Request $request)
    {
        $data = $request->validate([
            'login'    => ['required','string'], // username or email
            'password' => ['required','string'],
            'remember' => ['nullable','boolean'],
        ]);

        $creds = $this->credentials($data['login'], $data['password']);

        if (!Auth::attempt($creds, (bool)($data['remember'] ?? false))) {
            throw ValidationException::withMessages(['login' => 'Invalid credentials.']);
        }

        $request->session()->regenerate();

        // role gate for this portal
        if (auth()->user()->role !== 'admin') {
            Auth::logout();
            throw ValidationException::withMessages(['login' => 'This portal is for admins only.']);
        }

        // optional: track last login time
        auth()->user()->forceFill(['last_login_at' => now()])->save();

        // send to your named dashboard route
        return redirect()->route('admin.dashboard');
    }

    private function credentials($login, $password): array
    {
        $field = str_contains($login, '@') ? 'email' : 'username';
        return [$field => $login, 'password' => $password];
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
        return redirect()->route('portal');
    }
}
