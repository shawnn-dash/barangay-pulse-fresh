<?php

namespace App\Http\Controllers\Admin;

use App\Support\Notifier;

use App\Models\ActivityLog;
use App\Models\CommunityReport;
use App\Models\Project;
use App\Models\ProjectUpdate;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Infrastructure / barangay projects. Phase and progress are set when a project is created and
 * afterwards ONLY through progress updates, so every change leaves a visible history.
 */
class ManageProjectsController extends ManagesContent
{
    /** Community-report categories that concern infrastructure. */
    private const REPORT_CATEGORIES = ['Road and infrastructure', 'Flooding and drainage', 'Streetlight or electricity', 'Water supply'];

    protected function model(): string
    {
        return Project::class;
    }

    protected function name(): string
    {
        return 'infrastructure';
    }

    protected function title(): string
    {
        return 'Infrastructure Projects';
    }

    protected function logKey(): string
    {
        return 'project';
    }

    protected function creatorColumn(): string
    {
        return 'created_by';
    }

    protected function rules(Request $request, ?Model $record): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'location' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(Project::CATEGORIES)],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'fund_source' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'target_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'banner' => self::bannerRules(),
        ];

        // The starting phase is chosen once, when the project is created.
        if ($record === null) {
            $rules['phase'] = ['required', Rule::in(['planned', 'ongoing'])];
            $rules['progress'] = ['nullable', 'integer', 'min:0', 'max:99'];
        }

        return $rules;
    }

    protected function prepare(Request $request, array $data, ?Model $record): array
    {
        if ($record === null) {
            $data['progress'] = (int) ($data['progress'] ?? 0);
        }

        return $data;
    }

    protected function formData(Request $request, ?Model $record): array
    {
        return ['categories' => Project::CATEGORIES];
    }

    protected function search(Builder $query, string $term): Builder
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('location', 'like', $like));
    }

    protected function filter(Builder $query, Request $request): Builder
    {
        $phase = (string) $request->input('phase');
        $category = (string) $request->input('category');

        return $query
            ->when(in_array($phase, Project::PHASES, true), fn ($q) => $q->where('phase', $phase))
            ->when(in_array($category, Project::CATEGORIES, true), fn ($q) => $q->where('category', $category));
    }

    protected function indexQuery(Builder $query): Builder
    {
        return $query->withCount('updates')->latest('id');
    }

    protected function indexData(Request $request, Builder $base): array
    {
        $active = (clone $base)->where('status', '!=', 'archived');

        return [
            'metrics' => [
                'total' => (clone $active)->count(),
                'ongoing' => (clone $active)->where('phase', 'ongoing')->count(),
                'completed' => (clone $active)->where('phase', 'completed')->count(),
                'budget' => (clone $active)->where('phase', '!=', 'cancelled')->sum('budget'),
            ],
            // Real resident reports about infrastructure, still open, for this barangay only.
            'infraReports' => CommunityReport::query()
                ->where('barangay_id', $request->user()->barangay_id)
                ->whereIn('category', self::REPORT_CATEGORIES)
                ->whereIn('status', ['pending', 'under_review', 'in_progress'])
                ->latest('id')->limit(5)->get(['id', 'title', 'category', 'location', 'status', 'created_at']),
            'categories' => Project::CATEGORIES,
            'phases' => Project::PHASES,
            'phase' => (string) $request->input('phase'),
            'category' => (string) $request->input('category'),
        ];
    }

    // ---------------------------------------------------------------- Detail page and progress updates

    public function show(Request $request, string $id): View
    {
        $project = $this->find($request, $id);
        $project->load(['updates.author:id,name', 'creator:id,name']);

        $allowedPhases = $project->phase === 'planned' ? Project::PHASES : array_values(array_diff(Project::PHASES, ['planned']));

        return view('admin.infrastructure.show', ['record' => $project, 'name' => $this->name(), 'allowedPhases' => $allowedPhases]);
    }

    public function storeUpdate(Request $request, string $id): RedirectResponse
    {
        $admin = $request->user();
        $project = $this->find($request, $id);

        if ($project->isFinal()) {
            return back()->with('warning', 'This project is '.strtolower($project->phase).', so no more progress updates can be added.');
        }

        $data = $request->validate([
            'progress' => ['required', 'integer', 'min:0', 'max:100'],
            // A project cannot go back to "planned" once work has started.
            'phase' => ['required', Rule::in($project->phase === 'planned' ? Project::PHASES : array_values(array_diff(Project::PHASES, ['planned'])))],
            'note' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'note.required' => 'Please describe what has been done.',
            'phase.in' => 'That phase is not allowed from the current one.',
        ]);

        $progress = (int) $data['progress'];

        if ($data['phase'] === 'completed') {
            $progress = 100;
        } elseif ($progress === 100) {
            throw ValidationException::withMessages(['phase' => 'Set the phase to Completed when progress reaches 100%.']);
        }

        if ($progress < $project->progress) {
            throw ValidationException::withMessages(['progress' => "Progress cannot go below the current {$project->progress}%."]);
        }

        DB::transaction(function () use ($admin, $project, $data, $progress) {
            $update = new ProjectUpdate;
            $update->forceFill([
                'project_id' => $project->id, 'user_id' => $admin->id,
                'progress' => $progress, 'phase' => $data['phase'], 'note' => $data['note'],
            ])->save();

            $project->forceFill([
                'progress' => $progress,
                'phase' => $data['phase'],
                'completed_on' => $data['phase'] === 'completed' ? today() : $project->completed_on,
            ])->save();

            ActivityLog::record('project.updated_progress', "Project \"{$project->title}\": {$data['phase']}, {$progress}%.", $project, $admin->barangay_id);

            if ($project->isPublished()) {
                Notifier::send(
                    Notifier::residentsOf((int) $project->barangay_id), 'infrastructure',
                    'Project update: '.$project->title, $progress.'% - '.ucwords(str_replace('_', ' ', $data['phase'])),
                    route('resident.infrastructure.show', $project->id, false), (int) $project->barangay_id,
                );
            }
        });

        return back()->with('status', 'Progress update saved.');
    }
}
