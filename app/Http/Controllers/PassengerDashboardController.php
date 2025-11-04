<?php

namespace App\Http\Controllers; // The namespace stays the same

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

// Change the class name here
class PassengerDashboardController extends Controller
{
    /**
     * Display the passenger's dashboard.
     */
    public function __invoke(Request $request)
    {
        return Inertia::render('Passenger/Dashboard');
    }
}