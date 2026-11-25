<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Platform-wide view of resident and youth/SK accounts. Used to (re)assign a barangay
 * (e.g. accounts created before multi-barangay support), set Resident vs Youth/SK, and
 * switch accounts on/off. Per-barangay resident verification is built in Phase 3.
 */
class ResidentController extends Controller
{
    public function index(Request $request): View
    {
        $residents = User::query()
            ->whereIn('role', User::RESIDENT_ROLES)
            ->with('barangay:id,name,status')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.addcslashes(trim((string) $request->input('q')), '%_\\').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when($request->input('barangay') === 'none', fn ($query) => $query->whereNull('barangay_id'))
            ->when($request->filled('barangay') && $request->input('barangay') !== 'none',
                fn ($query) => $query->where('barangay_id', $request->integer('barangay')))
            ->when(in_array($request->input('role'), User::RESIDENT_ROLES, true),
                fn ($query) => $query->where('role', $request->input('role')))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('superadmin.residents.index', [
            'residents' => $residents,
            'barangays' => Barangay::orderBy('name')->get(['id', 'name', 'status']),
        ]);
    }

    public function update(Request $request, User $resident): RedirectResponse
    {
        $this->ensureResident($resident);

        $data = $request->validate([
            'barangay_id' => ['required', 'integer', Rule::exists('barangays', 'id')->where('status', Barangay::STATUS_ACTIVE)],
            'role' => ['required', Rule::in(User::RESIDENT_ROLES)],
        ], [
            'barangay_id.required' => 'Please choose a barangay.',
            'barangay_id.exists' => 'The selected barangay is not available.',
        ]);

        DB::transaction(function () use ($data, $resident) {
            $resident->barangay_id = (int) $data['barangay_id'];
            $resident->role = $data['role'];
            $resident->save();

            ActivityLog::record(
                'resident.updated',
                "Set {$resident->email} to {$resident->role} in barangay #{$resident->barangay_id}.",
                $resident,
                $resident->barangay_id
            );
        });

        return back()->with('status', 'Resident account updated.');
    }

    public function toggleStatus(User $resident): RedirectResponse
    {
        $this->ensureResident($resident);

        DB::transaction(function () use ($resident) {
            $resident->is_active = ! $resident->is_active;
            $resident->save();

            ActivityLog::record(
                'resident.status_changed',
                "Account {$resident->email} ".($resident->is_active ? 'activated' : 'deactivated').'.',
                $resident,
                $resident->barangay_id
            );
        });

        return back()->with('status', $resident->is_active ? 'Account activated.' : 'Account deactivated.');
    }

    private function ensureResident(User $user): void
    {
        abort_unless($user->isResidentArea(), 404);
    }
}
