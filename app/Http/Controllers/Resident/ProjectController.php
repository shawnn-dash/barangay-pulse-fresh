<?php

namespace App\Http\Controllers\Resident;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Published infrastructure projects of the resident's own barangay, with their progress history. */
class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $phase = (string) $request->input('phase');
        $category = (string) $request->input('category');
        $term = trim((string) $request->input('q'));

        $visible = Project::query()->visibleTo($user);

        $projects = (clone $visible)
            ->when(in_array($phase, Project::PHASES, true), fn ($q) => $q->where('phase', $phase))
            ->when(in_array($category, Project::CATEGORIES, true), fn ($q) => $q->where('category', $category))
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('location', 'like', $like));
            })
            ->orderByRaw("CASE phase WHEN 'ongoing' THEN 0 WHEN 'planned' THEN 1 WHEN 'on_hold' THEN 2 WHEN 'completed' THEN 3 ELSE 4 END")
            ->latest('id')
            ->paginate(9)
            ->withQueryString();

        return view('resident.infrastructure.index', [
            'projects' => $projects,
            'metrics' => [
                'total' => (clone $visible)->count(),
                'ongoing' => (clone $visible)->where('phase', 'ongoing')->count(),
                'completed' => (clone $visible)->where('phase', 'completed')->count(),
            ],
            'phases' => Project::PHASES,
            'categories' => Project::CATEGORIES,
            'phase' => $phase,
            'category' => $category,
            'term' => $term,
        ]);
    }

    public function show(Request $request, string $id): View
    {
        $project = Project::query()->visibleTo($request->user())->with('updates.author:id')->findOrFail($id);

        return view('resident.infrastructure.show', compact('project'));
    }
}
