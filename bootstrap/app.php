<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // This is the line to add for the 'api' group
        $middleware->api(prepend: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class, // <-- ADD THIS
        ]);
        
        // This is the line to add for the 'web' group
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        
 

        

        
        $middleware->alias([
            'is.driver' => \App\Http\Middleware\EnsureUserIsDriver::class,

            'is.admin'  => \App\Http\Middleware\EnsureUserIsAdmin::class,

            'is.inspector'  => \App\Http\Middleware\EnsureUserIsInspector::class,
            'is.passenger'  => \App\Http\Middleware\EnsureUserIsPassenger::class,

            'guest'       => \App\Http\Middleware\RedirectIfAuthenticated::class,
    

    ]);


        

        $middleware->redirectGuestsTo(function ($request) {
           // If the route they tried to access is an admin route...
            if ($request->routeIs('admin.*')) {
                // ...send them to the admin/inspector portal login page.
                return route('portal'); // Assuming 'portal' is your admin/inspector login route
            }
            // If the route they tried to access is a driver route...
            if ($request->routeIs('driver.*')) {
                // ...send them to the driver login page (assuming you have one named 'driver.login').
                // If not, you might redirect to 'home' or a general driver landing page.
                // Make sure route('driver.login') exists or change this.
                // return route('driver.login'); 
                return route('home'); // Redirecting to home for now if driver login doesn't exist yet
            }
            // If the route they tried to access is an inspector route...
            if ($request->routeIs('inspector.*')) {
                 // ...send them to the admin/inspector portal login page.
                return route('portal'); 
            }
            // If the route they tried to access is a passenger route...
             if ($request->routeIs('passenger.*')) {
                 // ...send them to the passenger login page.
                return route('passenger.login'); 
            }
            // For all other routes, send them to the default login page.
            return route('home'); // Make sure you have a default route named 'login'
        });

        //
    })


    
    // --
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
