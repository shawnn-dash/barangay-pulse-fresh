@extends('layouts.app')
@section('title', 'Barangay Projects')
@section('header', 'Barangay Projects')
@section('sub-header', 'Infrastructure in ' . (auth()->user()->barangay->name ?? 'your barangay'))

@section('content')
<div class="grid grid-cols-3 gap-4 mb-6">
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm text-center"><p class="text-3xl font-extrabold text-brand-navy">{{ $metrics['total'] }}</p><p class="text-[10px] font-bold text-gray-400 uppercase mt-1">Total Projects</p></div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm text-center"><p class="text-3xl font-extrabold text-blue-600">{{ $metrics['ongoing'] }}</p><p class="text-[10px] font-bold text-gray-400 uppercase mt-1">Ongoing</p></div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm text-center"><p class="text-3xl font-extrabold text-green-600">{{ $metrics['completed'] }}</p><p class="text-[10px] font-bold text-gray-400 uppercase mt-1">Completed</p></div>
</div>

<form method="GET" action="{{ route('resident.infrastructure.index') }}" class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm mb-6 flex flex-wrap gap-3 items-center">
    <input type="text" name="q" value="{{ $term }}" placeholder="Search projects..." class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-brand-teal w-64">
    <select name="phase" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none">
        <option value="">All statuses</option>
        @foreach($phases as $p)<option value="{{ $p }}" @selected($phase === $p)>{{ ucwords(str_replace('_', ' ', $p)) }}</option>@endforeach
    </select>
    <select name="category" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none">
        <option value="">All categories</option>
        @foreach($categories as $c)<option value="{{ $c }}" @selected($category === $c)>{{ $c }}</option>@endforeach
    </select>
    <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2.5 rounded-xl text-xs">Filter</button>
</form>

@if($projects->isEmpty())
    <div class="bg-white p-12 rounded-2xl border border-gray-100 text-center text-gray-400 text-sm">No projects to show yet.</div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
        @foreach($projects as $p)
            <a href="{{ route('resident.infrastructure.show', $p->id) }}" class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:border-teal-100 transition overflow-hidden flex flex-col group">
                @if($p->hasBanner())<img src="{{ $p->bannerUrl() }}" alt="" class="h-36 w-full object-cover">@else<div class="h-36 w-full bg-gradient-to-br from-teal-50 to-teal-100 flex items-center justify-center text-4xl">🏗️</div>@endif
                <div class="p-5 flex-1 flex flex-col">
                    <div class="flex items-center justify-between mb-2"><span class="text-[10px] font-bold text-teal-600 uppercase">{{ $p->category }}</span>@include('partials.project-phase', ['phase' => $p->phase])</div>
                    <h3 class="font-bold text-gray-900 mb-1 group-hover:text-teal-700 transition">{{ $p->title }}</h3>
                    <p class="text-[11px] text-gray-400 mb-3">📍 {{ $p->location }}</p>
                    <p class="text-xs text-gray-500 flex-1">{{ $p->excerpt() }}</p>
                    <div class="mt-4">@include('partials.progress-bar', ['progress' => $p->progress])</div>
                    <p class="text-teal-600 font-bold text-[11px] mt-3 text-right">View Progress &rarr;</p>
                </div>
            </a>
        @endforeach
    </div>
    <div class="mt-6">{{ $projects->links() }}</div>
@endif
@endsection
