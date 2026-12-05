@extends('layouts.app')
@section('title', 'Freedom Wall')
@section('header', 'Freedom Wall')
@section('sub-header', 'Share feedback with ' . (auth()->user()->barangay->name ?? 'your barangay'))

@section('content')
@php
    $me = auth()->user();
    $verified = $me->isVerified();
    $input = 'bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-brand-teal';
    // Escape first, then highlight #hashtags (never touching HTML entities such as &#039;).
    $format = fn (string $text) => preg_replace('/(?<![&\p{L}\p{N}_])#([\p{L}\p{N}_]{2,30})/u', '<span class="text-teal-600 font-bold">#$1</span>', nl2br(e($text)));
@endphp
<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 space-y-6">

        {{-- Post box --}}
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            @if($verified)
                <form method="POST" action="{{ route('resident.feedback.store') }}" class="space-y-3">
                    @csrf
                    <div class="flex gap-3">
                        @include('partials.avatar', ['user' => $me, 'class' => 'w-10 h-10 font-bold shrink-0'])
                        <textarea name="message" rows="3" required minlength="3" maxlength="1000" placeholder="What's on your mind, {{ \Illuminate\Support\Str::of($me->name)->before(' ') }}? Use #hashtags to start a topic." class="w-full bg-gray-50 border border-gray-200 rounded-xl p-3 text-sm outline-none focus:ring-2 focus:ring-brand-teal">{{ old('message') }}</textarea>
                    </div>
                    @error('message')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
                    <div class="flex flex-wrap items-center gap-3 justify-between">
                        <div class="flex flex-wrap items-center gap-3">
                            <select name="type" class="{{ $input }}" aria-label="Type of post">@foreach($types as $key => $label)<option value="{{ $key }}" @selected(old('type', 'feedback') === $key)>{{ $label }}</option>@endforeach</select>
                            <select name="rating" class="{{ $input }}" aria-label="Rating"><option value="">No rating</option>@for($i = 5; $i >= 1; $i--)<option value="{{ $i }}" @selected((string) old('rating') === (string) $i)>{{ str_repeat('★', $i) }}</option>@endfor</select>
                            <label class="flex items-center gap-1.5 text-xs font-bold text-gray-600"><input type="checkbox" name="is_anonymous" value="1" @checked(old('is_anonymous')) class="rounded border-gray-300 text-brand-teal"> Post anonymously</label>
                        </div>
                        <button type="submit" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-6 py-2 rounded-xl text-xs shadow-sm transition">Post Feedback</button>
                    </div>
                    @error('type')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
                    @error('rating')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
                </form>
            @else
                <p class="text-sm text-amber-700">You can post, reply and react once your barangay has verified your account. You can read everything on the wall in the meantime.</p>
            @endif
        </div>

        {{-- Filters --}}
        <div class="flex flex-wrap items-center gap-2">
            @foreach(['' => 'All'] + $types as $key => $label)
                <a href="{{ route('resident.feedback.index', array_filter(['type' => $key, 'q' => $term])) }}" class="px-4 py-1.5 rounded-full text-xs font-bold transition {{ $type === (string) $key ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">{{ $label }}</a>
            @endforeach
            <form method="GET" action="{{ route('resident.feedback.index') }}" class="ml-auto flex gap-2">
                @if($type !== '')<input type="hidden" name="type" value="{{ $type }}">@endif
                <input type="text" name="q" value="{{ $term }}" placeholder="Search the wall..." class="{{ $input }} w-48">
                <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2 rounded-xl text-xs">Search</button>
            </form>
        </div>

        {{-- Posts --}}
        @forelse($posts as $post)
            @php $mine = (int) $post->user_id === (int) $me->id; @endphp
            <article id="post-{{ $post->id }}" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex gap-3">
                        @if(($post->is_anonymous && ! $mine) || ! $post->author)
                            <div class="w-10 h-10 rounded-full bg-gray-300 text-white flex items-center justify-center font-bold shrink-0" aria-hidden="true">?</div>
                        @else
                            @include('partials.avatar', ['user' => $post->author, 'class' => 'w-10 h-10 font-bold shrink-0'])
                        @endif
                        <div>
                            <p class="font-bold text-gray-900 text-sm">{{ $post->authorLabel($me) }}</p>
                            <p class="text-[11px] text-gray-400">{{ $post->created_at->diffForHumans() }}@if(! $post->is_anonymous && $post->author?->purok) · {{ $post->author->purok }}@endif</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="bg-teal-50 text-teal-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase">{{ $post->typeLabel() }}</span>
                        @if($post->status)
                            <span class="{{ $post->status === 'resolved' ? 'bg-green-50 text-green-700' : ($post->status === 'in_review' ? 'bg-blue-50 text-blue-700' : 'bg-yellow-50 text-yellow-700') }} text-[10px] font-bold px-2.5 py-0.5 rounded-full">{{ ucwords(str_replace('_', ' ', $post->status)) }}</span>
                        @endif
                        <details class="relative">
                            <summary class="list-none cursor-pointer text-gray-400 hover:text-gray-600 font-bold px-2" aria-label="More options">•••</summary>
                            <div class="absolute right-0 mt-1 w-64 bg-white border border-gray-100 rounded-xl shadow-lg p-3 z-10 space-y-3 text-xs">
                                @if($mine)
                                    @if($post->isEditable())
                                        <form method="POST" action="{{ route('resident.feedback.update', $post->id) }}" class="space-y-2">
                                            @csrf @method('PUT')
                                            <textarea name="message" rows="3" required minlength="3" maxlength="1000" class="w-full bg-gray-50 border border-gray-200 rounded-lg p-2 text-xs">{{ $post->message }}</textarea>
                                            <label class="flex items-center gap-1.5 font-bold text-gray-600"><input type="checkbox" name="is_anonymous" value="1" @checked($post->is_anonymous) class="rounded border-gray-300"> Anonymous</label>
                                            <button type="submit" class="w-full bg-brand-teal text-white font-bold py-1.5 rounded-lg">Save edit</button>
                                        </form>
                                    @else
                                        <p class="text-gray-400">Locked: it has a reply or was resolved.</p>
                                    @endif
                                    <form method="POST" action="{{ route('resident.feedback.destroy', $post->id) }}" onsubmit="return confirm('Delete this post?')">@csrf @method('DELETE')<button type="submit" class="w-full text-red-600 font-bold py-1.5 border border-red-100 rounded-lg hover:bg-red-50">Delete post</button></form>
                                @else
                                    <form method="POST" action="{{ route('resident.feedback.report', $post->id) }}" class="space-y-2">
                                        @csrf
                                        <label class="block font-bold text-gray-600">Report this post</label>
                                        <input type="text" name="reason" required maxlength="255" placeholder="What is wrong with it?" class="w-full bg-gray-50 border border-gray-200 rounded-lg p-2 text-xs">
                                        <button type="submit" class="w-full text-red-600 font-bold py-1.5 border border-red-100 rounded-lg hover:bg-red-50">Report</button>
                                    </form>
                                @endif
                            </div>
                        </details>
                    </div>
                </div>

                @if($post->rating)<p class="text-amber-500 text-sm tracking-wide" aria-label="{{ $post->rating }} out of 5">{{ str_repeat('★', $post->rating) }}<span class="text-gray-300">{{ str_repeat('★', 5 - $post->rating) }}</span></p>@endif
                <div class="text-sm text-gray-700 leading-relaxed">{!! $format($post->message) !!}</div>

                <div class="flex items-center gap-5 pt-2 border-t border-gray-50 text-xs font-bold text-gray-500">
                    <form method="POST" action="{{ route('resident.feedback.like', $post->id) }}">@csrf<button type="submit" class="flex items-center gap-1.5 {{ $post->liked_by_me ? 'text-red-500' : 'hover:text-red-500' }}">{{ $post->liked_by_me ? '❤️' : '🤍' }} {{ $post->likes_count }} {{ \Illuminate\Support\Str::plural('Like', $post->likes_count) }}</button></form>
                    <span>💬 {{ $post->replies_count }} {{ \Illuminate\Support\Str::plural('Reply', $post->replies_count) }}</span>
                </div>

                @if($post->replies->isNotEmpty())
                    <div class="space-y-3 pl-4 border-l-2 border-gray-100">
                        @foreach($post->replies as $reply)
                            <div class="text-xs flex gap-2">
                                @if($reply->author)
                                    @include('partials.avatar', ['user' => $reply->author, 'class' => 'w-7 h-7 text-[10px] font-bold shrink-0'])
                                @endif
                                <div class="min-w-0">
                                <p class="font-bold text-gray-900">
                                    @if($reply->is_official)<span class="bg-teal-600 text-white text-[9px] font-extrabold px-2 py-0.5 rounded mr-1">BARANGAY OFFICIAL</span>Official reply
                                    @else{{ $reply->author?->name ?? 'Resident' }}@endif
                                    <span class="font-normal text-gray-400"> · {{ $reply->created_at->diffForHumans() }}</span>
                                </p>
                                <p class="text-gray-700 mt-0.5">{!! nl2br(e($reply->body)) !!}</p>
                                @if((int) $reply->user_id === (int) $me->id)
                                    <form method="POST" action="{{ route('resident.feedback.replies.destroy', [$post->id, $reply->id]) }}" onsubmit="return confirm('Remove your reply?')" class="mt-1">@csrf @method('DELETE')<button type="submit" class="text-[10px] font-bold text-red-500 hover:underline">Remove</button></form>
                                @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($verified)
                    <form method="POST" action="{{ route('resident.feedback.reply', $post->id) }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="body" required maxlength="500" placeholder="Write a reply..." class="flex-1 bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs outline-none focus:ring-2 focus:ring-brand-teal">
                        <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2 rounded-xl text-xs">Reply</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="bg-white p-12 rounded-2xl border border-gray-100 text-center text-gray-400 text-sm">Nothing on the wall yet. Be the first to post.</div>
        @endforelse

        <div>{{ $posts->links() }}</div>
        @error('body')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
        @error('reason')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
    </div>

    {{-- Right column --}}
    <div class="space-y-6">
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h3 class="font-bold text-gray-900 text-sm mb-3">Wall Rules</h3>
            <ul class="text-xs text-gray-500 space-y-2 leading-relaxed list-disc pl-4">
                <li>Be respectful. No bullying, hate or personal attacks.</li>
                <li>No spam, advertising or false information.</li>
                <li>Anonymous posts are hidden from neighbours, but barangay admins can see who wrote them.</li>
                <li>Use "Report" on posts that break the rules.</li>
            </ul>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h3 class="font-bold text-gray-900 text-sm mb-3">Popular Topics</h3>
            @forelse($topics as $tag => $count)
                <a href="{{ route('resident.feedback.index', ['q' => '#'.$tag]) }}" class="flex justify-between items-center py-1.5 text-xs hover:bg-gray-50 rounded-lg px-2"><span class="font-bold text-teal-600">#{{ $tag }}</span><span class="text-gray-400">{{ $count }} {{ \Illuminate\Support\Str::plural('post', $count) }}</span></a>
            @empty
                <p class="text-xs text-gray-400">No topics yet. Add a #hashtag to your post to start one.</p>
            @endforelse
        </div>

        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h3 class="font-bold text-gray-900 text-sm mb-3">Active Neighbors</h3>
            @forelse($neighbors as $n)
                <div class="flex items-center gap-3 py-2">
                    @if($n->author)@include('partials.avatar', ['user' => $n->author, 'class' => 'w-8 h-8 text-xs font-bold'])@endif
                    <div class="text-xs"><p class="font-bold text-gray-900">{{ $n->author?->name }}</p><p class="text-[10px] text-gray-400">{{ $n->total }} {{ \Illuminate\Support\Str::plural('post', $n->total) }} this week</p></div>
                </div>
            @empty
                <p class="text-xs text-gray-400">Nobody has posted this week yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
