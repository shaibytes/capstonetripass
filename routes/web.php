                                                                          <?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\InspectorLoginController;
use App\Http\Controllers\QrController;
use App\Http\Controllers\DriverDashboardController;
use App\Http\Controllers\PassengerDashboardController;
use App\Http\Controllers\DriverPermitController;
use App\Http\Controllers\DriverAvailabilityController;


// Admin Controllers
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PermitApplicationController;
use App\Http\Controllers\Admin\InspectionSchedulingController;
use App\Http\Controllers\Admin\InspectionsController;
use App\Http\Controllers\Admin\InspectorController;
use App\Http\Controllers\Admin\PermitPaymentController;
use App\Http\Controllers\Admin\PermitVerificationController;
use App\Http\Controllers\Admin\ApplicationReviewController;
use App\Http\Controllers\Admin\PermitPlateController;
use App\Http\Controllers\Admin\UserManagementController; 
use App\Http\Controllers\Admin\BookingLogController;// <-- Add 
use App\Http\Controllers\Admin\AuditLogController; // <-- Add this

// Inspector Controllers
use App\Http\Controllers\Inspector\InspectorDashboardController;
use App\Http\Controllers\Inspector\InspectionController;
use App\Http\Controllers\Inspector\InspectionResultController;
use App\Http\Controllers\Inspector\InspectorNotificationController;

// Models (for routes)
use App\Models\InspectionSchedule;
use App\Models\InspectionResult;


use App\Http\Controllers\BookingController;
use App\Http\Controllers\DriverBookingController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\PassengerNotificationController; // <-- Add this 


// ... existing imports ...
use App\Http\Controllers\PassengerProfileController; // <-- ADD
use App\Http\Controllers\DriverProfileController;    // <-- ADD
use App\Http\Controllers\InspectorProfileController; // <-- ADD
use App\Http\Controllers\DriverNotificationController;
          // <-- Keep for default Breeze routes if needed
// ...



use App\Http\Controllers\ContactFormController; // Add this at the top if not already there
use App\Http\Controllers\Admin\ReportsController; // Add this too

use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';



// --- PUBLIC ADMIN & INSPECTOR ROUTES ---
Route::get('/admininspectorportal', fn() => Inertia::render('Auth/AdminInspectorPortal'))->name('portal');
Route::post('/admin/login', [AdminLoginController::class, 'store'])->name('admin.login');
Route::post('/inspector/login', [InspectorLoginController::class, 'store'])->name('inspector.login');

// --- PROTECTED ADMIN ROUTES ---
Route::middleware(['auth', 'is.admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    

    // === Add Route for Audit Logs ===
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('auditlogs.index');
    // === End Audit Log Route ===
    // Application Review
    Route::get('/application', [PermitApplicationController::class, 'index'])->name('application');
    Route::get('/application/{permit}', [PermitApplicationController::class, 'show'])->name('application.show');
    Route::patch('/application/{permit}/approve', [PermitApplicationController::class, 'approve'])->name('application.approve');
    Route::patch('/application/{permit}/reject', [PermitApplicationController::class, 'reject'])->name('application.reject');
    Route::post('/application/{permit}/schedule', [PermitApplicationController::class, 'schedule'])->name('application.schedule');
    Route::patch('/application/{permit}/revert', [PermitApplicationController::class, 'revertToPending'])->name('application.revert');
    
    // Inspector Management
    Route::resource('inspectors', InspectorController::class)->except(['show', 'edit', 'update', 'destroy']);
    
    // Inspections Management
    Route::get('/inspections/reschedule/{permit}', [InspectionSchedulingController::class, 'create'])->name('inspections.reschedule');
    Route::get('/inspections', [InspectionsController::class, 'index'])->name('inspections');
    Route::get('/inspections/{result}', [InspectionsController::class, 'show'])->name('inspections.show');
    Route::get('/inspections-data', [InspectionsController::class, 'fetchData'])->name('inspections.data');
    Route::post('/inspections/schedule', [InspectionSchedulingController::class, 'store'])->name('inspections.store');
    

    // Payments
    Route::get('/payments', [PermitPaymentController::class, 'index'])->name('payments');
    // ADD THESE TWO NEW ROUTES:
    Route::get('/payments/{invoice}', [PermitPaymentController::class, 'show'])->name('payments.show');
    Route::post('/payments/{invoice}', [PermitPaymentController::class, 'store'])->name('payments.store');
    

    
    Route::get('/permits', [PermitApplicationController::class, 'permitManagementIndex'])->name('permits');
    // ✅ USE THE NEW CONTROLLER FOR PLATE DETAILS
    Route::get('/permits/{permit}/plate', [PermitPlateController::class, 'show'])->name('permits.plate.show'); // Renamed route
    // ✅ ADD THESE ROUTES for User Management
    Route::get('/users', [UserManagementController::class, 'index'])->name('users');
    Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    Route::put('/users/{user}/toggle-access', [UserManagementController::class, 'toggleUserAccess'])
    ->name('users.toggleAccess'); // 👈 Must match exactly!

    // ✅ ADD ROUTE for Booking Logs
    Route::get('/bookings', [BookingLogController::class, 'index'])->name('bookings');

    // Add/Ensure the route for the main reports page
    Route::get('/reports', [ReportsController::class, 'index'])->name('reports'); // This matches your AdminNav

    // Add the route for sending replies
    Route::post('/reports/{type}/{id}/reply', [ReportsController::class, 'reply'])
         ->whereIn('type', ['contact', 'complaint']) // Only allow 'contact' or 'complaint'
         ->whereNumber('id') // Ensure ID is a number
         ->name('reports.reply'); // Name for easy reference
    
    // Logout
     Route::post('/logout', [AdminLoginController::class, 'destroy'])->name('logout');
});

// --- PROTECTED DRIVER ROUTES ---
Route::middleware(['auth', 'is.driver'])->prefix('driver')->name('driver.')->group(function () {
    Route::get('/dashboard', DriverDashboardController::class)->name('dashboard');



    // === NEW BOOKING OFFER ROUTE ===
    Route::get('/offers', [DriverBookingController::class, 'offers'])->name('booking.offers');

// === ADD/UNCOMMENT Accept/Reject Routes ===
    Route::post('/bookings/{booking}/accept', [DriverBookingController::class, 'accept'])->name('booking.accept');
    Route::post('/bookings/{booking}/reject', [DriverBookingController::class, 'reject'])->name('booking.reject');
    // === END NEW ROUTE ===

    // === END NEW ROUTE ===
    // NEW FIXED LINE: 
// Point this Inertia render call to the correct path (Driver/Permits/Index)
    
    Route::get('/permit/apply', [DriverPermitController::class, 'create'])->name('permit.apply');
    Route::post('/permit/apply', [DriverPermitController::class, 'store'])->name('permit.store');
    Route::get('permit/status', fn()=> Inertia::render('Driver/PermitStatus'))->name('permit.status');
    Route::get('/permits', [DriverPermitController::class, 'index'])->name('permits.index');

    Route::get('/notifications', [DriverNotificationController::class, 'index'])->name('notifications');
    Route::post('/toggle-availability', [DriverAvailabilityController::class, 'toggle'])->name('toggle.availability');

     // === NEW SCHEDULE ROUTE ===
    Route::get('/schedule', [DriverBookingController::class, 'schedule'])->name('schedule');
    // This page shows the CURRENT ACTIVE ride (Image 2)
    Route::get('/ride/active', [DriverBookingController::class, 'showActiveRide'])->name('ride.active');

    //==booking status update routes==
    // --- NEW Ride Status Update Routes ---
    Route::post('/booking/{booking}/start-pickup', [DriverBookingController::class, 'startPickup'])
         ->name('booking.startPickup'); // Status: en_route_pickup
         
    Route::post('/booking/{booking}/arrive-pickup', [DriverBookingController::class, 'arriveAtPickup'])
         ->name('booking.arrivePickup'); // Status: arrived_pickup
         
    Route::post('/booking/{booking}/begin-ride', [DriverBookingController::class, 'beginRide'])
         ->name('booking.beginRide'); // Status: ongoing
         
    Route::post('/booking/{booking}/arrive-destination', [DriverBookingController::class, 'arriveAtDestination'])
         ->name('booking.arriveDestination'); // Status: arrived_destination
         
    Route::post('/booking/{booking}/complete', [DriverBookingController::class, 'completeRide'])
         ->name('booking.complete'); // Status: completed
         
    Route::post('/booking/{booking}/cancel', [DriverBookingController::class, 'cancelRide'])
         ->name('booking.cancel'); // Status: cancelled_by_driver



    // DRIVER PROFILE ROUTES (Using dedicated Controller)
    Route::get('/profile', fn() => Inertia::render('Driver/Profile'))->name('profile.show');
// Route for text info (receives a PATCH request)
    Route::patch('/profile/info', [DriverProfileController::class, 'updateInfo'])
         ->name('profile.info.update');
    
    // Route for photo (receives a POST request)
    Route::post('/profile/photo', [DriverProfileController::class, 'updatePhoto'])
         ->name('profile.photo.update');

         
    });



// --- PROTECTED INSPECTOR ROUTES ---
Route::middleware(['auth', 'is.inspector'])->prefix('inspector')->name('inspector.')->group(function () {
    Route::get('/dashboard', [InspectorDashboardController::class, 'index'])->name('dashboard');
    
    // Stats & Schedule Data
    Route::get('/stats', function (Request $request) {
        $inspectorId = $request->user()->inspector->id;

        // Stats
        $resultsSubmittedToday = InspectionResult::where('inspector_id', $inspectorId)->whereDate('submitted_at', now())->get();
        $totalSubmittedToday = $resultsSubmittedToday->count();
        $passedToday = $resultsSubmittedToday->where('result', 'pass')->count();
        $failedToday = $resultsSubmittedToday->where('result', 'fail')->count();
        
        // Find schedules that are assigned to this inspector AND do not have a result
        $pendingSchedules = InspectionSchedule::where('assigned_inspector_id', $inspectorId)
            ->whereDoesntHave('result')
            ->with('driver')
            ->orderBy('scheduled_at', 'asc')
            ->limit(5)
            ->get();

        $totalPending = $pendingSchedules->count(); // Count only the ones we fetched

        $upcomingInspections = $pendingSchedules->map(fn($schedule) => [
            'id' => $schedule->id,
            'driver_name' => "{$schedule->driver->first_name} {$schedule->driver->last_name}",
            'status' => ucfirst($schedule->status),
            'scheduled_at_formatted' => $schedule->scheduled_at->calendar(),
            'place' => $schedule->place,
        ]);

        return response()->json([
            'stats' => [
                'total' => $totalSubmittedToday, 
                'passed' => $passedToday, 
                'failed' => $failedToday, 
                'pending' => $totalPending
            ], 
            'upcomingInspections' => $upcomingInspections
        ]);
    })->name('stats');
    
    Route::get('/schedule', [InspectionResultController::class, 'mySchedules'])->name('schedule');

    // Inspection Form & Submission
    Route::get('/inspection/{schedule}', [InspectionController::class, 'show'])->name('inspection.show');


    Route::get('/inspections', [InspectionController::class, 'index'])->name('inspections.index');
    
    // =======================================================================
    //
    // ✅ THIS IS THE CORRECTED ROUTE THAT FIXES YOUR ERROR
    // It now points to InspectionResultController and accepts the {schedule} ID
    //
    Route::post('/inspection/{schedule}', [InspectionResultController::class, 'store'])->name('inspection.store');
    //
    // =======================================================================

    // Other Inspector Pages
    Route::get('/notifications', [InspectorNotificationController::class, 'index'])->name('notifications');
   // INSPECTOR PROFILE ROUTES (Using dedicated Controller)
    Route::get('/profile', fn() => Inertia::render('Inspector/Profile'))->name('profile.show');
   // Route for text info (receives a PATCH request)
    Route::patch('/profile/info', [InspectorProfileController::class, 'updateInfo'])
         ->name('profile.info.update');
    
    // Route for photo (receives a POST request)
    Route::post('/profile/photo', [InspectorProfileController::class, 'updatePhoto'])
         ->name('profile.photo.update');

        Route::post('/logout', [InspectorLoginController::class, 'destroy'])->name('logout');
});

// --- PUBLIC ROUTES (Landing Pages) ---
Route::get('/driverpassengerlanding', fn() => Inertia::render('DriverPassengerLanding'))->name('home');
Route::get('/about', fn() => Inertia::render('About'))->name('about');
Route::get('/contact', fn() => Inertia::render('Contact'))->name('contact'); // Make sure you have this GET route
Route::post('/contact', [ContactFormController::class, 'store'])->name('contact.store'); // Add this POST route for the form
Route::get('/terms', fn() => Inertia::render('Terms'))->name('terms');

// --- QR & PASSENGER ROUTES ---
Route::get('/qr/{token}', [QrController::class, 'show'])->name('qr.show');




// --- PROTECTED PASSENGER ROUTES ---

Route::middleware(['auth', 'is.passenger'])->prefix('passenger')->name('passenger.')->group(function () {
    // --- Dashboard route now handles map data load ---
    Route::get('/dashboard', function () {
        return Inertia::render('Passenger/Dashboard', [
            'geoapifyApiKey' => env('GEOAPIFY_API_KEY'),
            'mapCenter' => [
                'lat' => 9.2711, // Approximate latitude for Cantilan
                'lng' => 125.9750 // Approximate longitude for Cantilan
            ],
            // You can also fetch active bookings here for display if needed
        ]);
    })->name('dashboard'); // Use the closure or a dedicated controller for dashboard view data

    // --- Booking Submission (Keep Store action) ---

    Route::post('/book', [BookingController::class, 'store'])->name('booking.store');
    Route::get('/booking/{booking}', [BookingController::class, 'show'])->name('booking.show');

    // --- Other Passenger Routes ---

     Route::get('/passenger/scan', function () {
        // Assuming 'QrScanner' is placed in the 'Pages' directory of your Inertia setup
        return Inertia::render('Passenger/QrScanner'); 
    })->name('qr.scan'); 


    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.history');
    Route::get('/notifications', [PassengerNotificationController::class, 'index'])->name('notifications');

     Route::post('/booking/{booking}/feedback', [FeedbackController::class, 'store'])
     ->name('booking.feedback');

    Route::post('/booking/{booking}/report', [FeedbackController::class, 'report'])
         ->name('booking.report');

    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])
         ->name('booking.cancel');

   Route::get('/profile', function () {
        return Inertia::render('Passenger/Profile');
    })->name('profile.show');
// Route for text info (receives a PATCH request)
    Route::patch('/profile/info', [PassengerProfileController::class, 'updateInfo'])
         ->name('profile.info.update');
    
    // Route for photo (receives a POST request)
    Route::post('/profile/photo', [PassengerProfileController::class, 'updatePhoto'])
         ->name('profile.photo.update');
    });

