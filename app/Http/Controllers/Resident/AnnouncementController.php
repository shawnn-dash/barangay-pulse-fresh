<?php

namespace App\Http\Controllers\Resident;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Announcements a resident may read: published, own barangay, addressed to everyone or to their purok. */
class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $category = (string) $request->input('category');
        $term = trim((string) $request->input('q'));

        $announcements = Announcement::query()
            ->visibleTo($request->user())
            ->when(in_array($category, Announcement::CATEGORIES, true), fn ($q) => $q->where('category', $category))
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('body', 'like', $like));
            })
            ->orderByDesc('is_urgent')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        return view('resident.announcements.index', [
            'announcements' => $announcements,
            'categories' => Announcement::CATEGORIES,
            'category' => $category,
            'term' => $term,
        ]);
    }

    public function show(Request $request, string $id): View
    {
        $announcement = Announcement::query()->visibleTo($request->user())->with('author:id,name')->findOrFail($id);

        return view('resident.announcements.show', compact('announcement'));
    }
}
