<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\BarangayRequest;
use App\Models\ActivityLog;
use App\Models\Barangay;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Barangays are created, updated and switched on/off here, never deleted
 * (their residents, requests and history must be preserved).
 */
class BarangayController extends Controller
{
    public function index(Request $request): View
    {
        $barangays = Barangay::query()
            ->withCount(['residents', 'admins'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.addcslashes(trim((string) $request->input('q')), '%_\\').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('code', 'like', $term)
                    ->orWhere('municipality', 'like', $term)
                    ->orWhere('province', 'like', $term));
            })
            ->when(in_array($request->input('status'), [Barangay::STATUS_ACTIVE, Barangay::STATUS_INACTIVE], true),
                fn ($query) => $query->where('status', $request->input('status')))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('superadmin.barangays.index', compact('barangays'));
    }

    public function create(): View
    {
        return view('superadmin.barangays.create', ['barangay' => new Barangay]);
    }

    public function store(BarangayRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $barangay = new Barangay($request->validated());
            $barangay->status = Barangay::STATUS_ACTIVE;
            $barangay->save();

            ActivityLog::record('barangay.created', "Created barangay {$barangay->name} ({$barangay->code}).", $barangay, $barangay->id);
        });

        return redirect()->route('superadmin.barangays.index')->with('status', 'Barangay created successfully.');
    }

    public function edit(Barangay $barangay): View
    {
        return view('superadmin.barangays.edit', compact('barangay'));
    }

    public function update(BarangayRequest $request, Barangay $barangay): RedirectResponse
    {
        DB::transaction(function () use ($request, $barangay) {
            $barangay->fill($request->validated())->save();

            ActivityLog::record('barangay.updated', "Updated barangay {$barangay->name} ({$barangay->code}).", $barangay, $barangay->id);
        });

        return redirect()->route('superadmin.barangays.index')->with('status', 'Barangay updated successfully.');
    }

    public function toggleStatus(Barangay $barangay): RedirectResponse
    {
        DB::transaction(function () use ($barangay) {
            $barangay->status = $barangay->isActive() ? Barangay::STATUS_INACTIVE : Barangay::STATUS_ACTIVE;
            $barangay->save();

            ActivityLog::record(
                'barangay.status_changed',
                "Barangay {$barangay->name} ({$barangay->code}) set to {$barangay->status}.",
                $barangay,
                $barangay->id
            );
        });

        return back()->with('status', "{$barangay->name} is now {$barangay->status}.");
    }
}
