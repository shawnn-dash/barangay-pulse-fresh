@extends('layouts.app')
@section('title', $project->title)
@section('header', 'Barangay Projects')
@section('sub-header', $project->category)

@section('content')
<div class="max-w-4xl">
    <a href="{{ route('resident.infrastructure.index') }}" class="text-xs font-bold text-brand-teal">&larr; All projects</a>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mt-4">
        <article class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            @if($project->hasBanner())<img src="{{ $project->bannerUrl() }}" alt="" class="w-full max-h-72 object-cover">@endif
            <div class="p-8 space-y-4">
                <div class="flex items-center gap-2">@include('partials.project-phase', ['phase' => $project->phase]) @if($project->isOverdue())<span class="text-[10px] font-bold text-red-600">Past its target date</span>@endif</div>
                <h1 class="text-2xl font-extrabold text-brand-navy">{{ $project->title }}</h1>
                @include('partials.progress-bar', ['progress' => $project->progress])
                <div class="text-sm text-gray-700 leading-relaxed">{!! nl2br(e($project->description)) !!}</div>
            </div>
        </article>

        <aside class="space-y-4">
            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3 text-xs">
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Location</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $project->location }}</p></div>
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Budget</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $project->budget !== null ? '₱'.number_format((float) $project->budget, 2) : 'Not stated' }}</p></div>
                @if($project->fund_source)<div><p class="text-[10px] font-bold text-gray-400 uppercase">Fund source</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $project->fund_source }}</p></div>@endif
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Timeline</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $project->start_date?->format('M j, Y') ?? 'TBA' }} to {{ $project->target_date?->format('M j, Y') ?? 'TBA' }}</p>@if($project->completed_on)<p class="text-green-700 mt-0.5">Completed {{ $project->completed_on->format('M j, Y') }}</p>@endif</div>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
                <h3 class="font-bold text-brand-navy text-xs uppercase tracking-wider mb-3">Progress Updates</h3>
                <ol class="space-y-4">
                    @forelse($project->updates as $u)
                        <li class="flex gap-3"><span class="mt-1.5 w-2.5 h-2.5 rounded-full bg-teal-500 shrink-0"></span><div class="text-xs"><p class="font-bold text-brand-navy">{{ $u->progress }}% · {{ ucwords(str_replace('_', ' ', $u->phase)) }}</p><p class="text-gray-600 mt-0.5">{{ $u->note }}</p><p class="text-[10px] text-gray-400 mt-0.5">{{ $u->created_at->format('M j, Y') }}</p></div></li>
                    @empty
                        <li class="text-xs text-gray-400">No updates posted yet.</li>
                    @endforelse
                </ol>
            </div>
        </aside>
    </div>
</div>
@endsection
