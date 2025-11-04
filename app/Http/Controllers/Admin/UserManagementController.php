<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class UserManagementController extends Controller
{
    /**
     * Display a listing of non-admin users.
     */
    public function index()
    {
        $users = User::where('role', '!=', 'admin')
                     ->with(['driver', 'passenger', 'inspector'])
                     ->latest()
                     ->get();

        // Format data for the frontend table
        $formattedUsers = $users->map(function ($user) {
            $profile = $user->driver ?? $user->passenger ?? $user->inspector;
            $firstName = $profile->first_name ?? $user->username;
            $lastName = $profile->last_name ?? '';
            $photoPath = $profile->profile_photo_path ?? null;

            return [
                'id' => $user->id,
                'name' => trim($firstName . ' ' . $lastName),
                'email' => $user->email,
                'role' => $user->role,
                'profile_photo_url' => $photoPath ? Storage::url($photoPath) : null,
                'joined_at' => $user->created_at->format('M d, Y'),
                // 👇 ADDED: Pass the new status
                'is_active' => $user->is_active, 
            ];
        });

        return Inertia::render('Admin/UserManagement', [
            'users' => $formattedUsers,
        ]);
    }

    /**
     * Toggle the is_active status (ban/unban) for a user.
     */
    public function toggleUserAccess(User $user)
    {
        // Guard against banning the current user
        if ($user->id === Auth::id()) {
            return back()->withErrors(['error' => 'You cannot change access for your own account.']);
        }
        // Guard against banning other admins
        if ($user->role === 'admin') {
            return back()->withErrors(['error' => 'You cannot ban or unban another admin.']);
        }

        try {
            $user->is_active = !$user->is_active;
            $user->save();
            
            $status = $user->is_active ? 'restored access to' : 'banned';
            return back()->with('success', "User '{$user->email}' has been {$status}.");

        } catch (\Exception $e) {
            \Log::error("Error toggling access for user {$user->id}: " . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to toggle user access due to a server error.']);
        }
    }

    // ... destroy() method remains the same ...
    public function destroy(User $user)
    {
        // Optional: Add authorization check - e.g., prevent deleting the main admin
        // This check might be less critical now, but good to keep
        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
             return back()->withErrors(['error' => 'Cannot delete the only admin account.']);
        }
         if ($user->id === auth()->id()) {
             return back()->withErrors(['error' => 'You cannot delete your own account.']);
         }

        try {
            // Optional: Delete associated profile photo if it exists
            $profile = $user->driver ?? $user->passenger ?? $user->inspector;
            if ($profile && $profile->profile_photo_path) {
                Storage::disk('public')->delete($profile->profile_photo_path);
            }

            // Delete the user
            $user->delete();

            return redirect()->route('admin.users')->with('success', 'User deleted successfully.');

        } catch (\Exception $e) {
            \Log::error("Error deleting user {$user->id}: " . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to delete user due to a server error.']);
        }
    }
}