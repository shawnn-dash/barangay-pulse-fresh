@extends('layouts.app')
@section('title', $activity->title)
@section('header', 'Barangay Activities')
@section('sub-header', $activity->category)

@section('content')
@php
    $joined = $registration && in_array($registration->status, \App\Models\ActivityRegistration::ACTIVE, true);
    $verified = auth()->user()->isVerified();
@endphp
<div class="max-w-4xl">
    <a href="{{ route('resident.activities.index') }}" class="text-xs font-bold text-brand-teal">&larr; All activities</a>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mt-4">
        <article class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            @if($activity->hasBanner())<img src="{{ $activity->bannerUrl() }}" alt="" class="w-full max-h-72 object-cover">@endif
            <div class="p-8 space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="bg-teal-50 text-teal-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase">{{ $activity->category }}</span>
                    @if($activity->participation === 'youth')<span class="bg-purple-50 text-purple-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full">Youth / SK members</span>@endif
                    @if($activity->isCancelled())<span class="bg-red-600 text-white text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">CANCELLED</span>@endif
                </div>
                <h1 class="text-2xl font-extrabold text-brand-navy">{{ $activity->title }}</h1>
                @if($activity->isCancelled())<div class="p-3 rounded-xl bg-red-50 text-red-800 text-xs"><strong>This event was cancelled:</strong> {{ $activity->cancellation_reason }}</div>@endif
                <div class="text-sm text-gray-700 leading-relaxed">{!! nl2br(e($activity->description)) !!}</div>
            </div>
        </article>

        <aside class="space-y-4">
            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3 text-xs">
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">When</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $activity->starts_at->format('l, F j, Y') }}</p><p class="text-gray-500">{{ $activity->starts_at->format('g:i A') }}@if($activity->ends_at) – {{ $activity->ends_at->format('g:i A') }}@if(! $activity->ends_at->isSameDay($activity->starts_at)) ({{ $activity->ends_at->format('M j') }})@endif @endif</p></div>
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Venue</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $activity->venue }}</p></div>
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Places</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $activity->taken_count }}@if($activity->capacity) of {{ $activity->capacity }} taken @else registered @endif</p></div>
            </div>

            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3">
                @if($joined)
                    <div class="p-3 rounded-xl bg-green-50 text-green-800 text-xs"><p class="font-bold">✓ You are registered</p><p class="mt-0.5">Reference <span class="select-all font-bold">{{ $registration->reference_no }}</span>@if($registration->status !== 'registered') · {{ ucfirst($registration->status) }}@endif</p></div>
                    @if($registration->status === 'registered' && ! $activity->hasStarted())
                        <form method="POST" action="{{ route('resident.activities.unregister', $activity->id) }}" onsubmit="return confirm('Cancel your registration?')">@csrf<button type="submit" class="w-full border border-red-200 text-red-600 hover:bg-red-50 font-bold py-2.5 rounded-xl text-xs transition">Cancel my registration</button></form>
                    @endif
                @elseif($activity->isCancelled())
                    <p class="text-xs text-gray-500">Registration is closed because the event was cancelled.</p>
                @elseif($activity->hasStarted())
                    <p class="text-xs text-gray-500">Registration is closed because the event has already started.</p>
                @elseif($activity->isFull())
                    <p class="text-xs text-gray-500">Sorry, this event is full.</p>
                @elseif(! $verified)
                    <p class="text-xs text-amber-700">You can register once your barangay has verified your account.</p>
                @else
                    <form method="POST" action="{{ route('resident.activities.register', $activity->id) }}">@csrf<button type="submit" class="w-full bg-brand-teal hover:bg-brand-tealHover text-white font-bold py-3 rounded-xl text-xs shadow-sm transition">Register for this event</button></form>
                @endif
                <a href="{{ route('resident.transactions', ['type' => 'event']) }}" class="block text-center text-[11px] font-bold text-teal-600">My event registrations</a>
            </div>
        </aside>
    </div>
</div>
@endsection
