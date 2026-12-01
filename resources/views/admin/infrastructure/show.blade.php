@extends('layouts.admin')
@section('title', $record->title)

@section('content')
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Infrastructure / {{ $record->title }}</div>
        <h2 class="text-2xl font-extrabold text-brand-navy">{{ $record->title }}</h2>
    </div>
    <div class="flex items-center gap-3">
        @unless($record->isArchived())<a href="{{ route('admin.infrastructure.edit', $record->id) }}" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-4 py-2 rounded-xl text-xs shadow-sm transition">Edit details</a>@endunless
        <a href="{{ route('admin.infrastructure.index') }}" class="bg-surface-card border border-gray-200 hover:bg-gray-50 text-brand-navy font-bold px-4 py-2 rounded-xl text-xs transition">&larr; All projects</a>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-5">
            @if($record->hasBanner())<img src="{{ $record->bannerUrl() }}" alt="" class="w-full max-h-64 object-cover rounded-xl">@endif
            <div class="flex flex-wrap items-center gap-2">@include('partials.project-phase', ['phase' => $record->phase]) @include('admin.content._publication-badge', ['record' => $record]) <span class="text-[11px] text-gray-400">{{ $record->category }}</span></div>
            @include('partials.progress-bar', ['progress' => $record->progress])
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-xs">
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Location</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->location }}</p></div>
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Budget</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->budget !== null ? '₱'.number_format((float) $record->budget, 2) : '—' }}</p></div>
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Fund source</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->fund_source ?: '—' }}</p></div>
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Timeline</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->start_date?->format('M j, Y') ?? '—' }} to {{ $record->target_date?->format('M j, Y') ?? '—' }}@if($record->completed_on) <span class="text-green-700">(done {{ $record->completed_on->format('M j, Y') }})</span>@endif</p></div>
            </div>
            <div><p class="text-[10px] font-bold text-gray-400 uppercase">Description</p><p class="text-gray-700 text-sm mt-0.5 leading-relaxed">{!! nl2br(e($record->description)) !!}</p></div>
        </div>

        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider mb-4">Progress History</h3>
            <ol class="space-y-4">
                @forelse($record->updates as $u)
                    <li class="flex gap-3"><span class="mt-1.5 w-2.5 h-2.5 rounded-full bg-brand-teal shrink-0"></span>
                        <div class="text-xs"><p class="font-bold text-brand-navy">{{ $u->progress }}% · {{ ucwords(str_replace('_', ' ', $u->phase)) }}</p><p class="text-gray-600 mt-0.5">{{ $u->note }}</p><p class="text-[10px] text-gray-400 mt-0.5">{{ $u->author?->name ?? 'Staff' }} · {{ $u->created_at->format('M j, Y g:i A') }}</p></div></li>
                @empty
                    <li class="text-xs text-gray-400">No updates yet.</li>
                @endforelse
            </ol>
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-4">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Post a progress update</h3>
            @if($record->isFinal())
                <p class="text-xs text-gray-500">This project is {{ strtolower($record->phase) }}, so it is closed to further updates.</p>
            @else
                <form method="POST" action="{{ route('admin.infrastructure.updates', $record->id) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="u_phase" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Phase</label>
                        <select name="phase" id="u_phase" class="w-full bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl p-3 outline-none">
                            @foreach($allowedPhases as $p)<option value="{{ $p }}" @selected(old('phase', $record->phase) === $p)>{{ ucwords(str_replace('_', ' ', $p)) }}</option>@endforeach
                        </select>
                        @error('phase')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="u_progress" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Progress (%)</label>
                        <input type="number" name="progress" id="u_progress" min="0" max="100" value="{{ old('progress', $record->progress) }}" required class="w-full bg-gray-50 border border-gray-200 text-xs text-gray-700 rounded-xl p-3 outline-none">
                        <p class="text-[10px] text-gray-400 mt-1">Choosing "Completed" sets this to 100%.</p>
                        @error('progress')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="u_note" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">What was done?</label>
                        <textarea name="note" id="u_note" rows="3" maxlength="1000" required class="w-full bg-gray-50 border border-gray-200 text-xs text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal">{{ old('note') }}</textarea>
                        @error('note')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="w-full bg-brand-teal hover:bg-brand-tealHover text-white font-bold py-2.5 rounded-xl text-xs shadow-sm transition">Save Update</button>
                    <p class="text-[10px] text-gray-400">Residents see this only while the project is published.</p>
                </form>
            @endif
        </div>

        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Visibility</h3>
            @include('admin.content._row-actions', ['record' => $record, 'name' => $name])
        </div>
    </div>
</div>
@endsection
