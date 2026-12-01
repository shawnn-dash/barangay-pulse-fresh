@extends('layouts.app')
@section('title', 'Barangay Activities')
@section('header', 'Barangay Activities')
@section('sub-header', 'Events and programs in ' . (auth()->user()->barangay->name ?? 'your barangay'))

@section('content')
<div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm mb-6 space-y-4">
    <div class="flex flex-wrap gap-2">
        @foreach(['' => 'All', 'upcoming' => 'Upcoming', 'past' => 'Past'] as $key => $label)
            <a href="{{ route('resident.activities.index', array_filter(['when' => $key, 'category' => $category, 'q' => $term])) }}" class="px-4 py-1.5 rounded-full text-xs font-bold transition {{ $when === $key ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">{{ $label }}</a>
        @endforeach
    </div>
    <form method="GET" action="{{ route('resident.activities.index') }}" class="flex flex-wrap gap-3">
        @if($when !== '')<input type="hidden" name="when" value="{{ $when }}">@endif
        <input type="text" name="q" value="{{ $term }}" placeholder="Search events..." class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-brand-teal w-64">
        <select name="category" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none">
            <option value="">All types</option>
            @foreach($categories as $c)<option value="{{ $c }}" @selected($category === $c)>{{ $c }}</option>@endforeach
        </select>
        <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2.5 rounded-xl text-xs">Filter</button>
    </form>
</div>

@if($activities->isEmpty())
    <div class="bg-white p-12 rounded-2xl border border-gray-100 text-center text-gray-400 text-sm">No activities found.</div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
        @foreach($activities as $a)
            @php $mine = $a->registrations->first(); $joined = $mine && in_array($mine->status, \App\Models\ActivityRegistration::ACTIVE, true); @endphp
            <a href="{{ route('resident.activities.show', $a->id) }}" class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:border-teal-100 transition overflow-hidden flex flex-col group">
                <div class="relative">
                    @if($a->hasBanner())
                        <img src="{{ $a->bannerUrl() }}" alt="" class="h-36 w-full object-cover">
                    @else
                        <div class="h-36 w-full bg-gradient-to-br from-teal-50 to-teal-100 flex items-center justify-center text-4xl">🎉</div>
                    @endif
                    <div class="absolute top-3 left-3 bg-white rounded-xl px-3 py-1.5 text-center shadow-sm">
                        <p class="text-[10px] font-extrabold text-teal-600 uppercase">{{ $a->starts_at->format('M') }}</p>
                        <p class="text-lg font-extrabold text-gray-900 leading-none">{{ $a->starts_at->format('d') }}</p>
                    </div>
                    @if($a->isCancelled())<span class="absolute top-3 right-3 bg-red-600 text-white text-[10px] font-extrabold px-2.5 py-1 rounded-full">CANCELLED</span>@endif
                </div>
                <div class="p-5 flex-1 flex flex-col">
                    <p class="text-[10px] font-bold text-teal-600 uppercase mb-1">{{ $a->category }}@if($a->participation === 'youth') · Youth / SK @endif</p>
                    <h3 class="font-bold text-gray-900 mb-2 group-hover:text-teal-700 transition">{{ $a->title }}</h3>
                    <p class="text-xs text-gray-500 flex-1">{{ $a->excerpt() }}</p>
                    <div class="mt-4 space-y-1 text-[11px] text-gray-500">
                        <p>🕒 {{ $a->starts_at->format('g:i A') }}@if($a->ends_at) – {{ $a->ends_at->format('g:i A') }}@endif · 📍 {{ $a->venue }}</p>
                        <p>👥 {{ $a->taken_count }}@if($a->capacity) / {{ $a->capacity }}@endif registered</p>
                    </div>
                    <div class="flex justify-between items-center mt-4 text-[11px]">
                        @if($joined)<span class="bg-green-50 text-green-700 font-bold px-2.5 py-0.5 rounded-full">✓ You are registered</span>@else<span></span>@endif
                        <span class="text-teal-600 font-bold">View Details &rarr;</span>
                    </div>
                </div>
            </a>
        @endforeach
    </div>
    <div class="mt-6">{{ $activities->links() }}</div>
@endif
@endsection
