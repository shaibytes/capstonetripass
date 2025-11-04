<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\InspectionSchedule; // Import the model
use Illuminate\Support\Facades\Auth;

class InspectorDashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $inspectorId = Auth::user()->inspector->id;

        // Fetch stats for today
        $total = InspectionSchedule::where('assigned_inspector_id', $inspectorId)
            ->whereDate('scheduled_at', today())
            ->count();
            
        $passed = InspectionSchedule::where('assigned_inspector_id', $inspectorId)
            ->whereDate('scheduled_at', today())
            ->where('status', 'passed') // Assuming 'passed' status
            ->count();
            
        $failed = InspectionSchedule::where('assigned_inspector_id', $inspectorId)
            ->whereDate('scheduled_at', today())
            ->where('status', 'failed') // Assuming 'failed' status
            ->count();

        $pending = InspectionSchedule::where('assigned_inspector_id', $inspectorId)
            ->whereDate('scheduled_at', today())
            ->whereIn('status', ['assigned', 'pending']) // Assuming pending statuses
            ->count();

        return Inertia::render('Inspector/Dashboard', [
            'stats' => [
                'total' => $total,
                'passed' => $passed,
                'failed' => $failed,
                'pending' => $pending,
            ]
        ]);
    }
}