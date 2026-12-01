@extends('layouts.app')
@section('title', $announcement->title)
@section('header', 'Barangay Announcements')
@section('sub-header', $announcement->category)

@section('content')
<div class="max-w-3xl">
    <a href="{{ route('resident.announcements.index') }}" class="text-xs font-bold text-brand-teal">&larr; All announcements</a>
    <article class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden mt-4">
        @if($announcement->hasBanner())<img src="{{ $announcement->bannerUrl() }}" alt="" class="w-full max-h-80 object-cover">@endif
        <div class="p-8 space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="bg-teal-50 text-teal-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase">{{ $announcement->category }}</span>
                @if($announcement->is_urgent)<span class="bg-red-100 text-red-700 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">URGENT</span>@endif
                @if($announcement->audience_purok)<span class="bg-gray-100 text-gray-600 text-[10px] font-bold px-2.5 py-0.5 rounded-full">For {{ $announcement->audience_purok }}</span>@endif
            </div>
            <h1 class="text-2xl font-extrabold text-brand-navy">{{ $announcement->title }}</h1>
            <p class="text-[11px] text-gray-400">Posted {{ $announcement->published_at->format('F j, Y g:i A') }}@if($announcement->author) by {{ $announcement->author->name }}@endif</p>
            <div class="text-sm text-gray-700 leading-relaxed">{!! nl2br(e($announcement->body)) !!}</div>
        </div>
    </article>
</div>
@endsection
