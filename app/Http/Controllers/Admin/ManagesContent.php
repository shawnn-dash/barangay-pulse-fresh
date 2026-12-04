<?php

namespace App\Http\Controllers\Admin;

use App\Support\ImageStore;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Barangay Admin management of publishable content (announcements, activities, projects).
 *
 * Isolation: every query starts from the admin's own barangay (other barangays answer 404) and
 * ContentPolicy::manage re-checks before each action. The barangay and the author come from the
 * signed-in admin, never from the request. Nothing is deleted: records are archived.
 */
abstract class ManagesContent extends Controller
{
    abstract protected function model(): string;

    /** Route-name suffix and view folder, e.g. 'announcements' => admin.announcements.* */
    abstract protected function name(): string;

    abstract protected function title(): string;

    abstract protected function logKey(): string;

    /** Column that stores the creating admin: 'author_id' or 'created_by'. */
    abstract protected function creatorColumn(): string;

    abstract protected function rules(Request $request, ?Model $record): array;

    protected function messages(): array
    {
        return [];
    }

    protected function formData(Request $request, ?Model $record): array
    {
        return [];
    }

    protected function indexData(Request $request, Builder $base): array
    {
        return [];
    }

    protected function search(Builder $query, string $term): Builder
    {
        return $query->where('title', 'like', '%'.addcslashes($term, '%_\\').'%');
    }

    protected function filter(Builder $query, Request $request): Builder
    {
        return $query;
    }

    protected function indexQuery(Builder $query): Builder
    {
        return $query->latest('id');
    }

    /** Adjust validated values before they reach the model. */
    protected function prepare(Request $request, array $data, ?Model $record): array
    {
        return $data;
    }

    protected function afterSave(Model $record, Request $request, array $data, bool $created): void
    {
    }

    protected static function bannerRules(): array
    {
        return ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'];
    }

    protected function bannerMessages(): array
    {
        return [
            'banner.image' => 'The banner must be a photo (JPG, PNG or WebP).',
            'banner.mimes' => 'The banner must be a JPG, PNG or WebP photo.',
            'banner.dimensions' => 'The banner is too large in pixels. Please use one under 6000 x 6000.',
            'banner.max' => 'The banner may not be larger than 2 MB.',
        ];
    }

    public function index(Request $request): View
    {
        $class = $this->model();
        $base = $class::query()->where('barangay_id', $request->user()->barangay_id);

        $status = (string) $request->input('status');
        $term = trim((string) $request->input('q'));

        $query = $this->filter(clone $base, $request)
            ->when(in_array($status, ['draft', 'published', 'archived'], true), fn ($q) => $q->where('status', $status))
            ->when($term !== '', fn ($q) => $this->search($q, $term));

        $records = $this->indexQuery($query)->paginate(10)->withQueryString();
        $counts = (clone $base)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view("admin.{$this->name()}.index", [
            'records' => $records,
            'counts' => $counts,
            'status' => $status,
            'term' => $term,
            'name' => $this->name(),
            'title' => $this->title(),
        ] + $this->indexData($request, clone $base));
    }

    public function create(Request $request): View
    {
        $class = $this->model();

        return view("admin.{$this->name()}.form", [
            'record' => new $class,
            'action' => route("admin.{$this->name()}.store"),
            'name' => $this->name(),
            'title' => $this->title(),
        ] + $this->formData($request, null));
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = $request->user();
        $data = $this->prepare($request, $request->validate($this->rules($request, null), $this->messages() + $this->bannerMessages()), null);
        $class = $this->model();

        $record = DB::transaction(function () use ($request, $admin, $data, $class) {
            $record = new $class(Arr::only($data, (new $class)->getFillable()));
            $record->barangay_id = (int) $admin->barangay_id;      // always the admin's own barangay
            $record->{$this->creatorColumn()} = $admin->id;
            $record->status = 'draft';
            $this->storeBanner($record, $request);
            $record->save();
            $this->afterSave($record, $request, $data, true);

            if ($request->input('action') === 'publish') {
                $record->publishNow();
            }

            ActivityLog::record($this->logKey().'.created', "Created {$this->logKey()} \"{$record->title}\" (".$record->status.').', $record, $admin->barangay_id);

            return $record;
        });

        return redirect()->route("admin.{$this->name()}.index")
            ->with('status', $record->isPublished() ? 'Published successfully.' : 'Saved as a draft.');
    }

    public function edit(Request $request, string $id): View|RedirectResponse
    {
        $record = $this->find($request, $id);

        if ($record->isArchived()) {
            return back()->with('warning', 'Restore this record before editing it.');
        }

        return view("admin.{$this->name()}.form", [
            'record' => $record,
            'action' => route("admin.{$this->name()}.update", $record->id),
            'name' => $this->name(),
            'title' => $this->title(),
        ] + $this->formData($request, $record));
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $admin = $request->user();
        $record = $this->find($request, $id);

        if ($record->isArchived()) {
            return back()->with('warning', 'Restore this record before editing it.');
        }

        $data = $this->prepare($request, $request->validate($this->rules($request, $record), $this->messages() + $this->bannerMessages()), $record);

        DB::transaction(function () use ($request, $admin, $record, $data) {
            $record->fill(Arr::only($data, $record->getFillable()));
            $this->storeBanner($record, $request);
            $record->save();
            $this->afterSave($record, $request, $data, false);

            if ($request->input('action') === 'publish' && $record->isDraft()) {
                $record->publishNow();
            }

            ActivityLog::record($this->logKey().'.updated', "Updated {$this->logKey()} \"{$record->title}\".", $record, $admin->barangay_id);
        });

        return redirect()->route("admin.{$this->name()}.index")->with('status', 'Changes saved.');
    }

    public function publish(Request $request, string $id): RedirectResponse
    {
        return $this->transition($request, $id, 'publish', fn ($r) => $r->isDraft(), 'publishNow', 'Published.', 'Only a draft can be published.');
    }

    public function unpublish(Request $request, string $id): RedirectResponse
    {
        return $this->transition($request, $id, 'unpublish', fn ($r) => $r->isPublished(), 'unpublish', 'Moved back to drafts. Residents can no longer see it.', 'Only a published record can be unpublished.');
    }

    public function archive(Request $request, string $id): RedirectResponse
    {
        return $this->transition($request, $id, 'archive', fn ($r) => ! $r->isArchived(), 'archive', 'Archived. It is kept but hidden from residents.', 'Already archived.');
    }

    public function restore(Request $request, string $id): RedirectResponse
    {
        return $this->transition($request, $id, 'restore', fn ($r) => $r->isArchived(), 'restoreToDraft', 'Restored as a draft.', 'Only an archived record can be restored.');
    }

    private function transition(Request $request, string $id, string $verb, callable $allowed, string $method, string $success, string $failure): RedirectResponse
    {
        $admin = $request->user();
        $record = $this->find($request, $id);

        if (! $allowed($record)) {
            return back()->with('warning', $failure);
        }

        DB::transaction(function () use ($admin, $record, $verb, $method) {
            $record->{$method}();
            ActivityLog::record($this->logKey().'.'.$verb, ucfirst($verb)." {$this->logKey()} \"{$record->title}\".", $record, $admin->barangay_id);
        });

        return back()->with('status', $success);
    }

    /** Only a record of the admin's own barangay, or 404; then the policy double-checks. */
    protected function find(Request $request, string $id): Model
    {
        $class = $this->model();

        $record = $class::query()->where('barangay_id', $request->user()->barangay_id)->findOrFail($id);
        Gate::authorize('manage', $record);

        return $record;
    }

    /** Stores an uploaded banner on the private disk under a random name, replacing the old one. */
    protected function storeBanner(Model $record, Request $request): void
    {
        if (! $request->hasFile('banner')) {
            return;
        }

        $new = ImageStore::store($request->file('banner'), 'banners', 1600, 'banner');
        ImageStore::delete($record->banner_path);
        $record->banner_path = $new;
    }
}
