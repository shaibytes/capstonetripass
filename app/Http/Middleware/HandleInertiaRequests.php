<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
   

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            
            // ✅ REPLACE THE OLD 'auth' BLOCK WITH THIS
            'auth' => function () use ($request) {
                $user = $request->user();

                // If a user is logged in...
                if ($user) {
                    // ...load their 'inspector' and 'driver'and 'passenger' relationships from the database.
                    $user->load(['inspector', 'driver', 'passenger']);
                }

                 return [
                'user' => $user,
                // ✅ ADD THIS LINE
                'hasUnreadNotifications' => $user ? $user->unreadNotifications()->exists() : false,
            ];
            },
        ];
    }
}
