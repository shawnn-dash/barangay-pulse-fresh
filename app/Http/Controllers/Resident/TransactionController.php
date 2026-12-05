<?php

namespace App\Http\Controllers\Resident;

use App\Support\Notifier;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Resident side of a transaction module: submit, view, edit while pending, cancel.
 *
 * Security rules baked in here for every module:
 *  - the owner, barangay, reference number and status come from the server, never the request;
 *  - a record is looked up through the signed-in resident's own id, so someone else's
 *    reference simply does not exist for them (404), and TransactionPolicy re-checks it;
 *  - nothing is deleted: "cancel" keeps the record and its history.
 */
abstract class TransactionController extends Controller
{
    /** Eloquent model class. */
    abstract protected function model(): string;

    /** Route-name suffix, e.g. 'blotter' for resident.blotter.show */
    abstract protected function name(): string;

    abstract protected function title(): string;

    /** Blade partial with the form fields. */
    abstract protected function formView(): string;

    /** Blade partial that prints the record's details. */
    abstract protected function detailsView(): string;

    abstract protected function prefix(array $data): string;

    abstract protected function rules(Request $request, ?Model $record): array;

    protected function messages(): array
    {
        return [];
    }

    /** Extra variables for the form view. */
    protected function formData(Request $request, ?Model $record): array
    {
        return [];
    }

    /** Called after validation, before saving (e.g. to store an upload). */
    protected function beforeSave(Model $record, Request $request, array $data): void
    {
    }

    /** Lets a module drop or adjust validated values before they reach the model. */
    protected function prepare(array $data, ?Model $record): array
    {
        return $data;
    }

    public function create(Request $request): View
    {
        return view('resident.transactions.create', $this->viewData($request, null) + [
            'action' => route("resident.{$this->name()}.store"),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->prepare($request->validate($this->rules($request, null), $this->messages()), null);

        $record = DB::transaction(function () use ($request, $user, $data) {
            $class = $this->model();

            $record = new $class(Arr::only($data, (new $class)->getFillable()));
            $record->reference_no = $class::newReference($this->prefix($data));
            $record->barangay_id = (int) $user->barangay_id;   // always the resident's own barangay
            $record->user_id = $user->id;
            $record->status = 'pending';
            $this->beforeSave($record, $request, $data);
            $record->save();

            $record->recordStatus(null, 'pending', 'Submitted by resident.', $user);

            return $record;
        });

        Notifier::transactionSubmitted($record, $user);

        return redirect()->route("resident.{$this->name()}.show", $record->reference_no)
            ->with('status', "Submitted successfully. Your reference number is {$record->reference_no}.");
    }

    public function show(Request $request, string $reference): View
    {
        $record = $this->own($request, $reference);
        $record->load(['statusHistory.actor', 'handler']);

        return view('resident.transactions.show', [
            'record' => $record,
            'title' => $this->title(),
            'name' => $this->name(),
            'detailsView' => $this->detailsView(),
        ]);
    }

    public function edit(Request $request, string $reference): View|RedirectResponse
    {
        $record = $this->own($request, $reference);

        if (! $record->isEditable()) {
            return $this->notEditable($record);
        }

        return view('resident.transactions.edit', $this->viewData($request, $record) + [
            'action' => route("resident.{$this->name()}.update", $record->reference_no),
        ]);
    }

    public function update(Request $request, string $reference): RedirectResponse
    {
        $record = $this->own($request, $reference);

        if (! $record->isEditable()) {
            return $this->notEditable($record);
        }

        $data = $this->prepare($request->validate($this->rules($request, $record), $this->messages()), $record);

        DB::transaction(function () use ($request, $record, $data) {
            $record->fill(Arr::only($data, $record->getFillable()));
            $this->beforeSave($record, $request, $data);
            $record->save();

            $record->recordStatus($record->status, $record->status, 'Details updated by resident.', $request->user());
        });

        return redirect()->route("resident.{$this->name()}.show", $record->reference_no)
            ->with('status', 'Your changes have been saved.');
    }

    public function cancel(Request $request, string $reference): RedirectResponse
    {
        $record = $this->own($request, $reference);

        if (! $record->isCancellable()) {
            return redirect()->route("resident.{$this->name()}.show", $record->reference_no)
                ->with('warning', 'This can no longer be cancelled because it is already being processed.');
        }

        DB::transaction(fn () => $record->cancelBy($request->user()));

        return redirect()->route("resident.{$this->name()}.show", $record->reference_no)
            ->with('status', 'Cancelled. The record is kept in your transaction history.');
    }

    /** The signed-in resident's own record, or 404. */
    protected function own(Request $request, string $reference): Model
    {
        $class = $this->model();

        $record = $class::query()
            ->where('user_id', $request->user()->id)
            ->where('reference_no', $reference)
            ->firstOrFail();

        Gate::authorize('viewOwn', $record);

        return $record;
    }

    private function viewData(Request $request, ?Model $record): array
    {
        return [
            'record' => $record,
            'title' => $this->title(),
            'name' => $this->name(),
            'formView' => $this->formView(),
        ] + $this->formData($request, $record);
    }

    private function notEditable(Model $record): RedirectResponse
    {
        return redirect()->route("resident.{$this->name()}.show", $record->reference_no)
            ->with('warning', 'This can no longer be edited because it is already being processed.');
    }
}
