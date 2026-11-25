<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $barangays = Barangay::orderBy('name')->get(['id', 'name']);
        $selected = $request->filled('barangay') ? $barangays->firstWhere('id', $request->integer('barangay')) : null;
        $barangayId = $selected?->id;

        $scope = fn ($query) => $barangayId ? $query->where('barangay_id', $barangayId) : $query;

        $stats = [
            'barangays_total' => Barangay::count(),
            'barangays_active' => Barangay::active()->count(),
            'residents' => $scope(User::whereIn('role', User::RESIDENT_ROLES))->count(),
            'admins' => $scope(User::where('role', User::ROLE_ADMIN))->count(),
            'pending_verifications' => $scope(User::whereIn('role', User::RESIDENT_ROLES)->where('verification_status', User::VERIFICATION_PENDING))->count(),
            // Platform-level data-quality check (not meaningful for a single barangay).
            'unassigned_users' => User::whereNull('barangay_id')->where('role', '!=', User::ROLE_SUPER_ADMIN)->count(),
        ];

        $overview = Barangay::query()
            ->when($barangayId, fn ($q) => $q->where('id', $barangayId))
            ->withCount(['residents', 'admins'])
            ->orderBy('name')
            ->get();

        $recentLogs = ActivityLog::with(['user:id,name', 'barangay:id,name'])
            ->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))
            ->latest('id')
            ->limit(8)
            ->get();

        return view('superadmin.dashboard', compact('stats', 'overview', 'recentLogs', 'barangays', 'selected'));
    }
}
