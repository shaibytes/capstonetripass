<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                
                // --- THIS IS THE CUSTOM LOGIC ---
                $user = Auth::guard($guard)->user();

                if ($user->role === 'admin') {
                    return redirect()->route('admin.dashboard');
                }
                
                if ($user->role === 'driver') {
                    return redirect()->route('driver.dashboard');
                }
                
                if ($user->role === 'inspector') {
                    return redirect()->route('inspector.dashboard');
                }

                if ($user->role === 'passenger') {
                    return redirect()->route('passenger.dashboard');
                }
                // --- END OF CUSTOM LOGIC ---

                // Default fallback (Breeze's default route)
                return redirect('/dashboard'); 
            }
        }

        return $next($request);
    }
}