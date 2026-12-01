@extends('layouts.admin')
@section('title', $record->exists ? 'Edit Announcement' : 'Post Announcement')

@section('content')
@php
    $input = 'w-full bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal';
    $val = fn (string $key, $default = null) => old($key, $record->{$key} ?? $default);
@endphp
<div class="mb-6">
    <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Announcements / {{ $record->exists ? 'Edit' : 'Post' }}</div>
    <h2 class="text-2xl font-extrabold text-brand-navy">{{ $record->exists ? 'Edit Announcement' : 'Post Announcement' }}</h2>
    <p class="text-xs text-gray-500 mt-0.5">Share important updates with residents.</p>
</div>

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="bg-surface-card p-8 rounded-2xl border border-gray-100 shadow-sm max-w-3xl space-y-5">
    @csrf
    @if($record->exists) @method('PUT') @endif

    <div>
        <label for="title" class="block text-xs font-bold text-brand-navy mb-1">Announcement Title <span class="text-red-600">*</span></label>
        <input type="text" name="title" id="title" value="{{ $val('title') }}" required maxlength="255" class="{{ $input }}">
        @error('title')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="category" class="block text-xs font-bold text-brand-navy mb-1">Category <span class="text-red-600">*</span></label>
            <select name="category" id="category" required class="{{ $input }}">
                <option value="">Select a category</option>
                @foreach($categories as $c)<option value="{{ $c }}" @selected($val('category') === $c)>{{ $c }}</option>@endforeach
            </select>
            @error('category')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="audience_purok" class="block text-xs font-bold text-brand-navy mb-1">Audience</label>
            <select name="audience_purok" id="audience_purok" class="{{ $input }}">
                <option value="">Everyone in the barangay</option>
                @foreach($puroks as $purok)<option value="{{ $purok }}" @selected($val('audience_purok') === $purok)>{{ $purok }} only</option>@endforeach
            </select>
            @error('audience_purok')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label for="body" class="block text-xs font-bold text-brand-navy mb-1">Content <span class="text-red-600">*</span></label>
        <textarea name="body" id="body" rows="7" required minlength="10" maxlength="5000" class="{{ $input }}">{{ $val('body') }}</textarea>
        @error('body')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="banner" class="block text-xs font-bold text-brand-navy mb-1">Banner Image (optional)</label>
        <input type="file" name="banner" id="banner" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-gray-600">
        <p class="text-[11px] text-gray-400 mt-1">JPG, PNG or WebP, up to 2 MB.@if($record->hasBanner()) A banner is already attached; choosing a new one replaces it.@endif</p>
        @error('banner')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>

    <label class="flex items-center gap-2 text-xs font-bold text-brand-navy">
        <input type="checkbox" name="is_urgent" value="1" @checked($val('is_urgent', false)) class="rounded border-gray-300 text-brand-teal">
        Mark as urgent (shown first, with a red badge)
    </label>

    <div class="flex flex-wrap justify-end gap-3 pt-4 border-t border-gray-100">
        <a href="{{ route('admin.announcements.index') }}" class="px-6 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 font-bold text-xs text-gray-700 transition text-center">Cancel</a>
        <button type="submit" name="action" value="draft" class="px-6 py-2.5 rounded-xl border border-gray-200 hover:bg-gray-50 font-bold text-xs text-brand-navy transition">{{ $record->exists ? 'Save Changes' : 'Save as Draft' }}</button>
        @if(! $record->exists || $record->isDraft())
            <button type="submit" name="action" value="publish" class="px-6 py-2.5 rounded-xl bg-brand-teal hover:bg-brand-tealHover font-bold text-xs text-white shadow-sm transition">Publish</button>
        @endif
    </div>
</form>
@endsection
