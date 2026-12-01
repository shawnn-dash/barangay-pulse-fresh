@extends('layouts.admin')
@section('title', $record->exists ? 'Edit Project' : 'Add Project')

@section('content')
@php
    $input = 'w-full bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal';
    $val = fn (string $key, $default = null) => old($key, $record->{$key} ?? $default);
@endphp
<div class="mb-6">
    <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Infrastructure / {{ $record->exists ? 'Edit' : 'Add' }}</div>
    <h2 class="text-2xl font-extrabold text-brand-navy">{{ $record->exists ? 'Edit Project' : 'Add Project' }}</h2>
    @if($record->exists)<p class="text-xs text-gray-500 mt-0.5">Phase and progress change through progress updates on the project page.</p>@endif
</div>

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="bg-surface-card p-8 rounded-2xl border border-gray-100 shadow-sm max-w-3xl space-y-5">
    @csrf
    @if($record->exists) @method('PUT') @endif

    <div>
        <label for="title" class="block text-xs font-bold text-brand-navy mb-1">Project Name <span class="text-red-600">*</span></label>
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
            <label for="location" class="block text-xs font-bold text-brand-navy mb-1">Location <span class="text-red-600">*</span></label>
            <input type="text" name="location" id="location" value="{{ $val('location') }}" required maxlength="255" class="{{ $input }}">
            @error('location')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="budget" class="block text-xs font-bold text-brand-navy mb-1">Budget (₱)</label>
            <input type="number" name="budget" id="budget" min="0" step="0.01" value="{{ $val('budget') }}" class="{{ $input }}">
            @error('budget')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="fund_source" class="block text-xs font-bold text-brand-navy mb-1">Fund source</label>
            <input type="text" name="fund_source" id="fund_source" value="{{ $val('fund_source') }}" maxlength="255" placeholder="e.g. Barangay development fund" class="{{ $input }}">
            @error('fund_source')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="start_date" class="block text-xs font-bold text-brand-navy mb-1">Start date</label>
            <input type="date" name="start_date" id="start_date" value="{{ old('start_date', $record->start_date?->format('Y-m-d')) }}" class="{{ $input }}">
            @error('start_date')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="target_date" class="block text-xs font-bold text-brand-navy mb-1">Target completion date</label>
            <input type="date" name="target_date" id="target_date" value="{{ old('target_date', $record->target_date?->format('Y-m-d')) }}" class="{{ $input }}">
            @error('target_date')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
    </div>

    @unless($record->exists)
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="phase" class="block text-xs font-bold text-brand-navy mb-1">Starting phase <span class="text-red-600">*</span></label>
                <select name="phase" id="phase" required class="{{ $input }}">
                    <option value="planned" @selected(old('phase', 'planned') === 'planned')>Planned</option>
                    <option value="ongoing" @selected(old('phase') === 'ongoing')>Ongoing</option>
                </select>
                @error('phase')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="progress" class="block text-xs font-bold text-brand-navy mb-1">Progress so far (%)</label>
                <input type="number" name="progress" id="progress" min="0" max="99" value="{{ old('progress', 0) }}" class="{{ $input }}">
                @error('progress')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
    @endunless

    <div>
        <label for="description" class="block text-xs font-bold text-brand-navy mb-1">Description <span class="text-red-600">*</span></label>
        <textarea name="description" id="description" rows="6" required minlength="10" maxlength="5000" class="{{ $input }}">{{ $val('description') }}</textarea>
        @error('description')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="banner" class="block text-xs font-bold text-brand-navy mb-1">Project Photo (optional)</label>
        <input type="file" name="banner" id="banner" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-gray-600">
        <p class="text-[11px] text-gray-400 mt-1">JPG, PNG or WebP, up to 2 MB.@if($record->hasBanner()) A photo is already attached; choosing a new one replaces it.@endif</p>
        @error('banner')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>

    <div class="flex flex-wrap justify-end gap-3 pt-4 border-t border-gray-100">
        <a href="{{ route('admin.infrastructure.index') }}" class="px-6 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 font-bold text-xs text-gray-700 transition text-center">Cancel</a>
        <button type="submit" name="action" value="draft" class="px-6 py-2.5 rounded-xl border border-gray-200 hover:bg-gray-50 font-bold text-xs text-brand-navy transition">{{ $record->exists ? 'Save Changes' : 'Save as Draft' }}</button>
        @if(! $record->exists || $record->isDraft())
            <button type="submit" name="action" value="publish" class="px-6 py-2.5 rounded-xl bg-brand-teal hover:bg-brand-tealHover font-bold text-xs text-white shadow-sm transition">Publish</button>
        @endif
    </div>
</form>
@endsection
