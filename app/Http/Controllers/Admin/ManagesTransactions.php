<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Barangay Admin side of a transaction module: list, filter, open, and process.
 *
 * Isolation: every query starts from the admin's own barangay, so another barangay's records
 * answer 404, and TransactionPolicy::manage re-checks before any action.
 * Processing: a status may only move along the model's TRANSITIONS map; some moves need remarks.
 * Records are never deleted.
 */
abstract class ManagesTransactions extends Controller
{
    abstract protected function model(): string;

    /** Route-name suffix, e.g. 'services' for admin.services.index */
    abstract protected function name(): string;

    abstract protected function title(): string;

    abstract protected function detailsView(): string;

    /** Short audit-log key, e.g. 'service_request'. */
    abstract protected function logKey(): string;

    protected function extrasView(): ?string
    {
        return null;
    }

    /** [value => label] for an optional "type" filter. */
    protected function typeOptions(): array
    {
        return [];
    }

    protected function typeColumn(): ?string
    {
        return null;
    }

    /** Extra validation rules that depend on the status being set. */
    protected function extraRules(Request $request, Model $record, string $to): array
    {
        return [];
    }

    /** Extra columns written together with the status change. */
    protected function extraAttributes(array $data, Model $record, string $to): array
    {
        return [];
    }

    public function index(Request $request): View
    {
        $class = $this->model();
        $base = $class::query()->where('barangay_id', $request->user()->barangay_id);

        $status = (string) $request->input('status');
        $type = (string) $request->input('type');
        $term = trim((string) $request->input('q'));
        $typeColumn = $this->typeColumn();

        $records = (clone $base)
            ->with('user:id,name,purok,avatar_path')
            ->when(in_array($status, $class::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when($typeColumn && $type !== '' && array_key_exists($type, $this->typeOptions()), fn ($q) => $q->where($typeColumn, $type))
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn ($q) => $q->where('reference_no', 'like', $like)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)));
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $counts = (clone $base)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.transactions.index', [
            'records' => $records,
            'counts' => $counts,
            'statuses' => $class::STATUSES,
            'title' => $this->title(),
            'name' => $this->name(),
            'typeOptions' => $this->typeOptions(),
            'status' => $status,
            'type' => $type,
            'term' => $term,
        ]);
    }

    public function show(Request $request, string $id): View
    {
        $record = $this->find($request, $id);
        $record->load(['user', 'statusHistory.actor', 'handler']);

        return view('admin.transactions.show', [
            'record' => $record,
            'title' => $this->title(),
            'name' => $this->name(),
            'detailsView' => $this->detailsView(),
            'extrasView' => $this->extrasView(),
        ]);
    }

    public function updateStatus(Request $request, string $id): RedirectResponse
    {
        $admin = $request->user();
        $record = $this->find($request, $id);
        $class = $this->model();
        $to = (string) $request->input('status');

        $data = $request->validate([
            // Only moves along the allowed map are accepted, so a status cannot be skipped or reopened.
            'status' => ['required', Rule::in($record->nextStatuses())],
            'remarks' => [in_array($to, $class::REMARKS_REQUIRED, true) ? 'required' : 'nullable', 'string', 'max:1000'],
        ] + $this->extraRules($request, $record, $to), [
            'status.in' => 'That status change is not allowed from the current status.',
            'remarks.required' => 'Please add remarks for the resident when choosing this status.',
        ]);

        DB::transaction(function () use ($admin, $record, $to, $data) {
            $record->applyTransition($to, $data['remarks'] ?? null, $admin, $this->extraAttributes($data, $record, $to));

            ActivityLog::record(
                $this->logKey().'.status_changed',
                "{$record->reference_no} set to {$to}.",
                $record,
                $admin->barangay_id
            );
        });

        return redirect()->route("admin.{$this->name()}.show", $record->id)
            ->with('status', "{$record->reference_no} is now ".$record->statusLabel().'.');
    }

    /** Only a record of the admin's own barangay, or 404; then the policy double-checks. */
    protected function find(Request $request, string $id): Model
    {
        $class = $this->model();

        $record = $class::query()
            ->where('barangay_id', $request->user()->barangay_id)
            ->findOrFail($id);

        Gate::authorize('manage', $record);

        return $record;
    }
}
