<?php

namespace App\Http\Controllers\Admin;

use App\Support\Notifier;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResidentRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Resident records and verification for ONE barangay.
 *
 * Isolation (two layers):
 *  1. Every query starts from residents() which is hard-limited to the admin's own barangay,
 *     so another barangay's record simply does not exist for this admin (404).
 *  2. UserPolicy::manageResident re-checks role + barangay before every action.
 *
 * Residents are never deleted: "Deactivate" archives the account and keeps its history.
 */
class ResidentController extends Controller
{
    public function index(Request $request): View
    {
        $base = $this->residents($request->user());

        $residents = (clone $base)
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.addcslashes(trim((string) $request->input('q')), '%_\\').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('address', 'like', $term));
            })
            ->when($request->filled('purok'), fn ($q) => $q->where('purok', $request->input('purok')))
            ->when($request->input('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when(in_array($request->input('status'), [
                User::VERIFICATION_VERIFIED, User::VERIFICATION_PENDING, User::VERIFICATION_NEEDS_CORRECTION,
            ], true), fn ($q) => $q->where('verification_status', $request->input('status')))
            ->when(in_array($request->input('type'), User::RESIDENT_ROLES, true), fn ($q) => $q->where('role', $request->input('type')))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $counts = [
            'total' => (clone $base)->count(),
            'verified' => (clone $base)->where('verification_status', User::VERIFICATION_VERIFIED)->count(),
            'pending' => (clone $base)->where('verification_status', User::VERIFICATION_PENDING)->count(),
            'needs_correction' => (clone $base)->where('verification_status', User::VERIFICATION_NEEDS_CORRECTION)->count(),
        ];

        return view('admin.residents.index', [
            'residents' => $residents,
            'counts' => $counts,
            'nextPending' => (clone $base)->where('verification_status', User::VERIFICATION_PENDING)->where('is_active', true)->oldest('id')->first(),
            'puroks' => (clone $base)->whereNotNull('purok')->distinct()->orderBy('purok')->pluck('purok'),
        ]);
    }

    public function create(): View
    {
        return view('admin.residents.create', ['resident' => new User]);
    }

    public function store(ResidentRequest $request): RedirectResponse
    {
        $admin = $request->user();
        $data = $request->validated();
        $temporaryPassword = Str::password(12, symbols: false);

        $resident = DB::transaction(function () use ($admin, $data, $temporaryPassword) {
            $resident = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'purok' => $data['purok'] ?? null,
                'birthdate' => $data['birthdate'] ?? null,
                'password' => $temporaryPassword,
            ]);
            // Barangay always comes from the ADMIN, never from the request.
            $resident->role = $data['role'];
            $resident->barangay_id = (int) $admin->barangay_id;
            $resident->is_approved = true;
            $resident->is_active = true;
            $resident->verification_status = User::VERIFICATION_VERIFIED; // verified in person
            $resident->verified_at = now();
            $resident->verified_by = $admin->id;
            $resident->must_change_password = true;
            $resident->save();

            ActivityLog::record('resident.created', "Created resident account {$resident->email}.", $resident, $admin->barangay_id);

            return $resident;
        });

        return redirect()->route('admin.residents.show', $resident)
            ->with('status', 'Resident account created.')
            ->with('temp_password', $temporaryPassword);
    }

    public function show(Request $request, string $resident): View
    {
        $resident = $this->find($request->user(), $resident);
        $resident->load('verifier:id,name');

        return view('admin.residents.show', compact('resident'));
    }

    public function edit(Request $request, string $resident): View
    {
        return view('admin.residents.edit', ['resident' => $this->find($request->user(), $resident)]);
    }

    public function update(ResidentRequest $request, string $resident): RedirectResponse
    {
        $admin = $request->user();
        $resident = $this->find($admin, $resident);
        $data = $request->validated();

        DB::transaction(function () use ($admin, $resident, $data) {
            $resident->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'purok' => $data['purok'] ?? null,
                'birthdate' => $data['birthdate'] ?? null,
            ]);
            $resident->role = $data['role'];
            $resident->save();

            ActivityLog::record('resident.updated', "Updated resident record {$resident->email}.", $resident, $admin->barangay_id);
        });

        return redirect()->route('admin.residents.show', $resident)->with('status', 'Resident record updated.');
    }

    public function verify(Request $request, string $resident): RedirectResponse
    {
        $admin = $request->user();
        $resident = $this->find($admin, $resident);

        DB::transaction(function () use ($admin, $resident) {
            $resident->verification_status = User::VERIFICATION_VERIFIED;
            $resident->verified_at = now();
            $resident->verified_by = $admin->id;
            $resident->verification_note = null;
            $resident->save();

            ActivityLog::record('resident.verified', "Verified resident {$resident->email}.", $resident, $admin->barangay_id);
            Notifier::send([$resident->id], 'profile', 'Your account is verified', 'You can now submit requests, reports and appointments.', '/resident/profile', (int) $admin->barangay_id);
        });

        return back()->with('status', "{$resident->name} is now verified.");
    }

    public function requestCorrection(Request $request, string $resident): RedirectResponse
    {
        $admin = $request->user();
        $resident = $this->find($admin, $resident);

        $data = $request->validate(
            ['note' => ['required', 'string', 'max:255']],
            ['note.required' => 'Please tell the resident what needs to be corrected.']
        );

        DB::transaction(function () use ($admin, $resident, $data) {
            $resident->verification_status = User::VERIFICATION_NEEDS_CORRECTION;
            $resident->verification_note = $data['note'];
            $resident->verified_at = null;
            $resident->verified_by = $admin->id; // who requested the correction
            $resident->save();

            ActivityLog::record('resident.correction_requested', "Requested correction from {$resident->email}.", $resident, $admin->barangay_id);
            Notifier::send([$resident->id], 'profile', 'Please correct your details', $data['note'], '/resident/profile/edit', (int) $admin->barangay_id);
        });

        return back()->with('status', 'Correction requested. The resident will see your note.');
    }

    public function toggleStatus(Request $request, string $resident): RedirectResponse
    {
        $admin = $request->user();
        $resident = $this->find($admin, $resident);

        DB::transaction(function () use ($admin, $resident) {
            $resident->is_active = ! $resident->is_active;
            $resident->save();

            ActivityLog::record(
                'resident.status_changed',
                "Account {$resident->email} ".($resident->is_active ? 'activated' : 'deactivated').'.',
                $resident,
                $admin->barangay_id
            );
        });

        return back()->with('status', $resident->is_active ? 'Account activated.' : 'Account deactivated.');
    }

    /** Only residents / youth of the admin's own barangay. */
    private function residents(User $admin): Builder
    {
        return User::query()->residentArea()->inBarangay((int) $admin->barangay_id);
    }

    private function find(User $admin, string $id): User
    {
        $resident = $this->residents($admin)->findOrFail($id);
        Gate::authorize('manageResident', $resident);

        return $resident;
    }
}
