<?php

namespace App\Http\Controllers\Admin;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ManageAnnouncementsController extends ManagesContent
{
    protected function model(): string
    {
        return Announcement::class;
    }

    protected function name(): string
    {
        return 'announcements';
    }

    protected function title(): string
    {
        return 'Announcements';
    }

    protected function logKey(): string
    {
        return 'announcement';
    }

    protected function creatorColumn(): string
    {
        return 'author_id';
    }

    /** Puroks that really exist among this barangay's residents. */
    private function puroks(Request $request)
    {
        return User::query()->residentArea()->inBarangay((int) $request->user()->barangay_id)
            ->whereNotNull('purok')->distinct()->orderBy('purok')->pluck('purok');
    }

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(Announcement::CATEGORIES)],
            'audience_purok' => ['nullable', 'string', 'max:50', Rule::in($this->puroks($request)->all())],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
            'is_urgent' => ['nullable', 'boolean'],
            'banner' => self::bannerRules(),
        ];
    }

    protected function messages(): array
    {
        return ['audience_purok.in' => 'Choose a purok that has residents, or leave it as "Everyone".'];
    }

    protected function prepare(Request $request, array $data, ?Model $record): array
    {
        $data['is_urgent'] = $request->boolean('is_urgent');
        $data['audience_purok'] = $data['audience_purok'] ?? null;

        return $data;
    }

    protected function formData(Request $request, ?Model $record): array
    {
        return ['categories' => Announcement::CATEGORIES, 'puroks' => $this->puroks($request)];
    }

    protected function search(Builder $query, string $term): Builder
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('body', 'like', $like));
    }

    protected function filter(Builder $query, Request $request): Builder
    {
        $category = (string) $request->input('category');

        return $query->when(in_array($category, Announcement::CATEGORIES, true), fn ($q) => $q->where('category', $category));
    }

    protected function indexQuery(Builder $query): Builder
    {
        return $query->with('author:id,name')->latest('id');
    }

    protected function indexData(Request $request, Builder $base): array
    {
        return ['categories' => Announcement::CATEGORIES, 'category' => (string) $request->input('category')];
    }
}
