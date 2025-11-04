<?php

namespace App\Http\Middleware;


use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsInspector
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if a user is logged in AND their role is 'inspector'
        if ($request->user() && $request->user()->role === 'inspector') {
            return $next($request);
        }

        // If not, block access.
        abort(403, 'Unauthorized action.');
    }
}