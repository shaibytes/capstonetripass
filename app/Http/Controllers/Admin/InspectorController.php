<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Inspector;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class InspectorController extends Controller
{
    /**
     * Display a listing of the inspectors.
     */
    public function index()
    {
        $inspectors = Inspector::with('user:id,username,email,created_at')
            ->latest()
            ->get();
            
        return Inertia::render('Admin/Inspectors/Index', [
            'inspectors' => $inspectors
        ]);
    }

    /**
     * Show the form for creating a new inspector.
     */
    public function create()
    {
        return Inertia::render('Admin/Inspectors/Create');
    }

    /**
     * Store a newly created inspector in storage.
     */
    public function store(Request $request)
    {
        // Validation for fields coming from the modal
        $request->validate([
            'first_name' => 'required|string|max:255',
            'middle_name'=> 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:user,email', // Check 'user' table
            'password' => 'required|string|min:8|confirmed',
        ]);

        DB::transaction(function () use ($request) {
            // Auto-generate unique username
            $baseUsername = Str::lower($request->first_name);
            $username = $baseUsername;
            $counter = 1;
            while (User::where('username', $username)->exists()) {
                $username = $baseUsername . $counter++;
            }

            // Create the user account with role='inspector'
            $user = User::create([
                'username' => $username, // Use auto-generated username
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'inspector', // Role is set automatically
            ]);

            // Create the inspector profile linked to the user
            $user->inspector()->create([
                'first_name' => $request->first_name,
                'middle_name' => $request->middle_name,
                'last_name' => $request->last_name,
                'contact_number' => $request->contact_number, // Add back if needed
                'address' => $request->address,
            ]);
        });

        // Redirect back to the User Management page
        return redirect()->route('admin.users')
            ->with('success', 'Inspector created successfully.');
    }
}