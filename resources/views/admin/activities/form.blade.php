@extends('layouts.admin')
@section('title', $record->exists ? 'Edit Event' : 'Add Event')

@section('content')
@php
    $input = 'w-full bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal';
    $val = fn (string $key, $default = null) => old($key, $record->{$key} ?? $default);
@endphp
<div class="mb-6">
    <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Activities &amp; Events / {{ $record->exists ? 'Edit' : 'Add' }}</div>
    <h2 class="text-2xl font-extrabold text-brand-navy">{{ $record->exists ? 'Edit Event' : 'Add Event' }}</h2>
    <p class="text-xs text-gray-500 mt-0.5">Set up a community activity for residents to join.</p>
</div>

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="bg-surface-card p-8 rounded-2xl border border-gray-100 shadow-sm max-w-3xl space-y-5">
    @csrf
    @if($record->exists) @method('PUT') @endif

    <div>
        <label for="title" class="block text-xs font-bold text-brand-navy mb-1">Event Name <span class="text-red-600">*</span></label>
        <input type="text" name="title" id="title" value="{{ $val('title') }}" required maxlength="255" class="{{ $input }}">
        @error('title')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="category" class="block text-xs font-bold text-brand-navy mb-1">Event Type <span class="text-red-600">*</span></label>
            <select name="category" id="category" required class="{{ $input }}">
                <option value="">Select a type</option>
                @foreach($categories as $c)<option value="{{ $c }}" @selected($val('category') === $c)>{{ $c }}</option>@endforeach
            </select>
            @error('category')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="participation" class="block text-xs font-bold text-brand-navy mb-1">Participation <span class="text-red-600">*</span></label>
            <select name="participation" id="participation" required class="{{ $input }}">
                @foreach($participation as $key => $label)<option value="{{ $key }}" @selected($val('participation', 'open') === $key)>{{ $label }}</option>@endforeach
            </select>
            @error('participation')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="start_date" class="block text-xs font-bold text-brand-navy mb-1">Start Date <span class="text-red-600">*</span></label>
            <input type="date" name="start_date" id="start_date" value="{{ old('start_date', $record->starts_at?->format('Y-m-d')) }}" required class="{{ $input }}">
            @error('start_date')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="start_time" class="block text-xs font-bold text-brand-navy mb-1">Start Time <span class="text-red-600">*</span></label>
            <input type="time" name="start_time" id="start_time" value="{{ old('start_time', $record->starts_at?->format('H:i')) }}" required class="{{ $input }}">
            @error('start_time')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="end_date" class="block text-xs font-bold text-brand-navy mb-1">End Date</label>
            <input type="date" name="end_date" id="end_date" value="{{ old('end_date', $record->ends_at?->format('Y-m-d')) }}" class="{{ $input }}">
            @error('end_date')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="end_time" class="block text-xs font-bold text-brand-navy mb-1">End Time</label>
            <input type="time" name="end_time" id="end_time" value="{{ old('end_time', $record->ends_at?->format('H:i')) }}" class="{{ $input }}">
            @error('end_time')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="venue" class="block text-xs font-bold text-brand-navy mb-1">Venue <span class="text-red-600">*</span></label>
            <input type="text" name="venue" id="venue" value="{{ $val('venue') }}" required maxlength="255" class="{{ $input }}">
            @error('venue')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="capacity" class="block text-xs font-bold text-brand-navy mb-1">Capacity (optional)</label>
            <input type="number" name="capacity" id="capacity" min="1" max="5000" value="{{ $val('capacity') }}" placeholder="Leave empty for no limit" class="{{ $input }}">
            @error('capacity')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label for="description" class="block text-xs font-bold text-brand-navy mb-1">Description <span class="text-red-600">*</span></label>
        <textarea name="description" id="description" rows="6" required minlength="10" maxlength="5000" class="{{ $input }}">{{ $val('description') }}</textarea>
        @error('description')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="banner" class="block text-xs font-bold text-brand-navy mb-1">Event Banner (optional)</label>
        <input type="file" name="banner" id="banner" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-gray-600">
        <p class="text-[11px] text-gray-400 mt-1">JPG, PNG or WebP, up to 2 MB.@if($record->hasBanner()) A banner is already attached; choosing a new one replaces it.@endif</p>
        @error('banner')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>

    <div class="flex flex-wrap justify-end gap-3 pt-4 border-t border-gray-100">
        <a href="{{ route('admin.activities.index') }}" class="px-6 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 font-bold text-xs text-gray-700 transition text-center">Discard</a>
        <button type="submit" name="action" value="draft" class="px-6 py-2.5 rounded-xl border border-gray-200 hover:bg-gray-50 font-bold text-xs text-brand-navy transition">{{ $record->exists ? 'Save Changes' : 'Save as Draft' }}</button>
        @if(! $record->exists || $record->isDraft())
            <button type="submit" name="action" value="publish" class="px-6 py-2.5 rounded-xl bg-brand-teal hover:bg-brand-tealHover font-bold text-xs text-white shadow-sm transition">{{ $record->exists ? 'Publish' : 'Create and Publish' }}</button>
        @endif
    </div>
</form>
@endsection
