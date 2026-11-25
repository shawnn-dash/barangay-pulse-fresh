<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\BarangayAdminRequest;
use App\Models\ActivityLog;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Manage Barangay Admin accounts. Only users whose role is exactly `admin` can be reached
 * through these routes, so the Super Admin account (or a resident) can never be edited,
 * demoted or deactivated here, even by guessing an ID.
 */
class BarangayAdminController extends Controller
{
    public function index(Request $request): View
    {
        $admins = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->with('barangay:id,name,code,status')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.addcslashes(trim((string) $request->input('q')), '%_\\').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when($request->filled('barangay'), fn ($query) => $query->where('barangay_id', $request->integer('barangay')))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('superadmin.admins.index', [
            'admins' => $admins,
            'barangays' => Barangay::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        return view('superadmin.admins.create', [
            'admin' => new User,
            'barangays' => Barangay::active()->orderBy('name')->get(['id', 'name', 'municipality']),
        ]);
    }

    public function store(BarangayAdminRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $data = $request->validated();

            $admin = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
            ]);
            $admin->role = User::ROLE_ADMIN;
            $admin->barangay_id = (int) $data['barangay_id'];
            $admin->is_approved = true;
            $admin->is_active = true;
            $admin->verification_status = User::VERIFICATION_VERIFIED;
            $admin->must_change_password = true; // the Super Admin chose the first password
            $admin->save();

            ActivityLog::record('admin.created', "Created Barangay Admin {$admin->email}.", $admin, $admin->barangay_id);
        });

        return redirect()->route('superadmin.admins.index')->with('status', 'Barangay Admin created successfully.');
    }

    public function edit(User $admin): View
    {
        $this->ensureBarangayAdmin($admin);

        return view('superadmin.admins.edit', [
            'admin' => $admin,
            'barangays' => Barangay::orderBy('name')->get(['id', 'name', 'municipality', 'status']),
        ]);
    }

    public function update(BarangayAdminRequest $request, User $admin): RedirectResponse
    {
        $this->ensureBarangayAdmin($admin);

        DB::transaction(function () use ($request, $admin) {
            $data = $request->validated();
            $oldBarangayId = $admin->barangay_id;

            $admin->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);
            $admin->barangay_id = (int) $data['barangay_id'];

            $passwordReset = ! empty($data['password']);
            if ($passwordReset) {
                $admin->password = $data['password'];
                $admin->must_change_password = true;
            }
            $admin->save();

            $note = $passwordReset ? ' Password was reset.' : '';
            $move = $oldBarangayId !== $admin->barangay_id ? ' Barangay assignment changed.' : '';
            ActivityLog::record('admin.updated', "Updated Barangay Admin {$admin->email}.{$move}{$note}", $admin, $admin->barangay_id);
        });

        return redirect()->route('superadmin.admins.index')->with('status', 'Barangay Admin updated successfully.');
    }

    public function toggleStatus(User $admin): RedirectResponse
    {
        $this->ensureBarangayAdmin($admin);

        DB::transaction(function () use ($admin) {
            $admin->is_active = ! $admin->is_active;
            $admin->save();

            ActivityLog::record(
                'admin.status_changed',
                "Barangay Admin {$admin->email} ".($admin->is_active ? 'activated' : 'deactivated').'.',
                $admin,
                $admin->barangay_id
            );
        });

        return back()->with('status', $admin->is_active ? 'Account activated.' : 'Account deactivated.');
    }

    private function ensureBarangayAdmin(User $user): void
    {
        abort_unless($user->role === User::ROLE_ADMIN, 404);
    }
}
