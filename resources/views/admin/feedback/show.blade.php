@extends('layouts.admin')
@section('title', 'Feedback')

@section('content')
@php $openReports = $post->reports->whereNull('resolved_at'); @endphp
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Feedback / #{{ $post->id }}</div>
        <h2 class="text-2xl font-extrabold text-brand-navy">{{ $post->typeLabel() }} from {{ $post->author?->name ?? 'a resident' }}</h2>
    </div>
    <a href="{{ route('admin.feedback.index') }}" class="bg-surface-card border border-gray-200 hover:bg-gray-50 text-brand-navy font-bold px-4 py-2 rounded-xl text-xs transition">&larr; Back to feedback</a>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-100">
                <div class="flex items-center gap-3">
                    @if($post->author)@include('partials.avatar', ['user' => $post->author, 'class' => 'w-11 h-11 font-bold'])@endif
                    <div>
                        <p class="font-bold text-brand-navy text-sm">{{ $post->author?->name }}@if($post->is_anonymous) <span class="text-[10px] font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded">ANONYMOUS TO RESIDENTS</span>@endif</p>
                        <p class="text-[11px] text-gray-400">{{ $post->author?->phone ?: 'No phone' }}@if($post->author?->purok) · {{ $post->author->purok }}@endif · {{ $post->created_at->format('M j, Y g:i A') }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    @if($post->is_hidden)<span class="bg-gray-200 text-gray-700 text-xs font-bold px-3 py-1 rounded-full">Hidden</span>@endif
                    @if($post->status)<span class="bg-yellow-50 text-yellow-700 text-xs font-bold px-3 py-1 rounded-full">{{ ucwords(str_replace('_', ' ', $post->status)) }}</span>@endif
                </div>
            </div>
            @if($post->rating)<p class="text-amber-500 text-lg">{{ str_repeat('★', $post->rating) }}<span class="text-gray-300">{{ str_repeat('★', 5 - $post->rating) }}</span></p>@endif
            <p class="text-sm text-gray-700 leading-relaxed">{!! nl2br(e($post->message)) !!}</p>
            <p class="text-[11px] text-gray-400">❤️ {{ $post->likes_count }} {{ \Illuminate\Support\Str::plural('like', $post->likes_count) }}</p>
            @if($post->is_hidden)<div class="p-3 rounded-xl bg-gray-50 text-xs text-gray-600"><strong>Hidden:</strong> {{ $post->hidden_reason }}</div>@endif
        </div>

        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-4">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Replies</h3>
            @forelse($post->replies as $reply)
                <div class="flex justify-between gap-3 text-xs p-3 rounded-xl {{ $reply->is_official ? 'bg-teal-50' : 'bg-gray-50' }}">
                    <div class="flex gap-2">
                        @if($reply->author)@include('partials.avatar', ['user' => $reply->author, 'class' => 'w-7 h-7 text-[10px] font-bold shrink-0'])@endif
                        <div>
                        <p class="font-bold text-brand-navy">{{ $reply->author?->name }} @if($reply->is_official)<span class="bg-teal-600 text-white text-[9px] font-extrabold px-2 py-0.5 rounded">OFFICIAL</span>@endif <span class="font-normal text-gray-400">· {{ $reply->created_at->format('M j, g:i A') }}</span></p>
                        <p class="text-gray-700 mt-1">{!! nl2br(e($reply->body)) !!}</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('admin.feedback.replies.destroy', [$post->id, $reply->id]) }}" onsubmit="return confirm('Remove this reply?')">@csrf @method('DELETE')<button type="submit" class="text-[10px] font-bold text-red-500 hover:underline">Remove</button></form>
                </div>
            @empty
                <p class="text-xs text-gray-400">No replies yet.</p>
            @endforelse

            <form method="POST" action="{{ route('admin.feedback.reply', $post->id) }}" class="space-y-2 pt-2 border-t border-gray-100">
                @csrf
                <label for="body" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Official reply</label>
                <textarea name="body" id="body" rows="3" required maxlength="1000" class="w-full bg-gray-50 border border-gray-200 text-xs text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal">{{ old('body') }}</textarea>
                @error('body')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
                <button type="submit" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-5 py-2 rounded-xl text-xs shadow-sm transition">Post Official Reply</button>
            </form>
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Status</h3>
            @if($post->isTracked())
                <form method="POST" action="{{ route('admin.feedback.status', $post->id) }}" class="flex gap-2">
                    @csrf @method('PATCH')
                    <select name="status" class="flex-1 bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl p-2.5 outline-none">@foreach(\App\Models\FeedbackPost::STATUSES as $s)<option value="{{ $s }}" @selected($post->status === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>@endforeach</select>
                    <button type="submit" class="bg-brand-navy text-white font-bold px-4 rounded-xl text-xs">Save</button>
                </form>
                @error('status')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
            @else
                <p class="text-xs text-gray-500">Only concerns and suggestions are tracked by status.</p>
            @endif
        </div>

        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Reports ({{ $openReports->count() }} open)</h3>
            @forelse($post->reports as $report)
                <div class="text-xs p-2 rounded-lg {{ $report->resolved_at ? 'bg-gray-50 text-gray-400' : 'bg-red-50 text-red-800' }}"><p class="font-bold">{{ $report->reporter?->name }}</p><p>{{ $report->reason }}</p></div>
            @empty
                <p class="text-xs text-gray-400">Nobody has reported this post.</p>
            @endforelse
            @if($openReports->isNotEmpty())
                <form method="POST" action="{{ route('admin.feedback.dismiss', $post->id) }}">@csrf<button type="submit" class="w-full border border-gray-200 text-gray-700 hover:bg-gray-50 font-bold py-2 rounded-xl text-xs transition">Dismiss reports (keep post)</button></form>
            @endif
        </div>

        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Moderation</h3>
            @if($post->is_hidden)
                <form method="POST" action="{{ route('admin.feedback.unhide', $post->id) }}">@csrf<button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 rounded-xl text-xs transition">Restore to the wall</button></form>
            @else
                <form method="POST" action="{{ route('admin.feedback.hide', $post->id) }}" class="space-y-2" onsubmit="return confirm('Hide this post from the wall?')">
                    @csrf
                    <input type="text" name="reason" required maxlength="255" placeholder="Reason for hiding" value="{{ old('reason') }}" class="w-full bg-gray-50 border border-gray-200 text-xs rounded-xl p-2.5 outline-none">
                    @error('reason')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
                    <button type="submit" class="w-full border border-red-200 text-red-600 hover:bg-red-50 font-bold py-2 rounded-xl text-xs transition">Hide from the wall</button>
                </form>
            @endif
            <p class="text-[10px] text-gray-400">Hidden posts are kept for your records. Nothing is permanently deleted.</p>
        </div>
    </div>
</div>
@endsection
