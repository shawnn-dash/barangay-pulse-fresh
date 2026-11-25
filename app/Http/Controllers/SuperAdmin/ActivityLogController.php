<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Barangay;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = ActivityLog::query()
            ->with(['user:id,name,email', 'barangay:id,name'])
            ->when($request->filled('barangay'), fn ($q) => $q->where('barangay_id', $request->integer('barangay')))
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.addcslashes(trim((string) $request->input('q')), '%_\\').'%';
                $query->where(fn ($q) => $q->where('action', 'like', $term)->orWhere('description', 'like', $term));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('superadmin.activity-logs.index', [
            'logs' => $logs,
            'barangays' => Barangay::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
