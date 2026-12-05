@extends('layouts.admin')
@section('title', 'Resident Feedback & Complaints')

@section('content')
@php $maxWeek = max(1, collect($trend)->max('total')); @endphp
<div class="mb-6">
    <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Feedback</div>
    <h2 class="text-2xl font-extrabold text-brand-navy">Resident Feedback &amp; Complaints</h2>
    <p class="text-xs text-gray-500 mt-0.5">The Freedom Wall of {{ auth()->user()->barangay->name ?? 'your barangay' }}: reply officially, track concerns and moderate.</p>
</div>

<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    <div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Total Posts</p><p class="text-2xl font-extrabold text-brand-navy mt-1">{{ $summary['total'] }}</p></div>
    <div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Unresolved</p><p class="text-2xl font-extrabold text-yellow-600 mt-1">{{ $summary['unresolved'] }}</p></div>
    <div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Reported</p><p class="text-2xl font-extrabold text-red-600 mt-1">{{ $summary['reported'] }}</p></div>
    <div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Hidden</p><p class="text-2xl font-extrabold text-gray-600 mt-1">{{ $summary['hidden'] }}</p></div>
    <div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Average Rating</p><p class="text-2xl font-extrabold text-amber-500 mt-1">{{ $summary['rating'] !== null ? number_format((float) $summary['rating'], 1).' ★' : '—' }}</p></div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 space-y-4">
        <form method="GET" action="{{ route('admin.feedback.index') }}" class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm flex flex-wrap gap-3 items-center">
            <input type="text" name="q" value="{{ $term }}" placeholder="Search message or resident..." class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-brand-teal w-56">
            <select name="type" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none"><option value="">All types</option>@foreach($types as $key => $label)<option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>@endforeach</select>
            <select name="status" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none"><option value="">Any status</option>@foreach($statuses as $s)<option value="{{ $s }}" @selected($status === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>@endforeach</select>
            <select name="flag" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none"><option value="">All posts</option><option value="reported" @selected($flag === 'reported')>Reported</option><option value="hidden" @selected($flag === 'hidden')>Hidden</option></select>
            <select name="sort" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none"><option value="newest" @selected($sort === 'newest')>Newest first</option><option value="rating" @selected($sort === 'rating')>Highest rating</option></select>
            <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2.5 rounded-xl text-xs">Filter</button>
        </form>

        <div class="bg-surface-card rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead><tr class="border-b border-gray-100 text-[10px] font-bold text-gray-400 uppercase tracking-wider bg-gray-50"><th class="px-5 py-3">Resident</th><th class="px-5 py-3">Rating</th><th class="px-5 py-3">Feedback</th><th class="px-5 py-3">Date</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Action</th></tr></thead>
                    <tbody class="divide-y divide-gray-50 text-xs">
                        @forelse($posts as $post)
                            <tr class="hover:bg-gray-50/50 transition {{ $post->is_hidden ? 'opacity-60' : '' }}">
                                <td class="px-5 py-4"><div class="flex items-center gap-3">@if($post->author)@include('partials.avatar', ['user' => $post->author, 'class' => 'w-8 h-8 text-xs font-bold shrink-0'])@endif<div><p class="font-bold text-brand-navy">{{ $post->author?->name ?? 'Resident' }}</p>@if($post->is_anonymous)<p class="text-[10px] text-gray-400">posted anonymously</p>@endif</div></div></td>
                                <td class="px-5 py-4 text-amber-500 whitespace-nowrap">{{ $post->rating ? str_repeat('★', $post->rating) : '—' }}</td>
                                <td class="px-5 py-4 max-w-xs"><span class="text-[9px] font-bold uppercase text-teal-700 bg-teal-50 px-2 py-0.5 rounded">{{ $post->typeLabel() }}</span><p class="text-gray-600 truncate mt-1">{{ \Illuminate\Support\Str::limit($post->message, 90) }}</p><p class="text-[10px] text-gray-400">{{ $post->replies_count }} replies · {{ $post->likes_count }} likes</p></td>
                                <td class="px-5 py-4 text-gray-500 whitespace-nowrap">{{ $post->created_at->format('M j, Y') }}</td>
                                <td class="px-5 py-4 space-y-1">
                                    @if($post->status)<span class="block {{ $post->status === 'resolved' ? 'bg-green-50 text-green-700' : ($post->status === 'in_review' ? 'bg-blue-50 text-blue-700' : 'bg-yellow-50 text-yellow-700') }} text-[10px] font-bold px-2.5 py-0.5 rounded-full w-fit">{{ ucwords(str_replace('_', ' ', $post->status)) }}</span>@endif
                                    @if($post->open_reports_count)<span class="block bg-red-50 text-red-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full w-fit">{{ $post->open_reports_count }} report(s)</span>@endif
                                    @if($post->is_hidden)<span class="block bg-gray-200 text-gray-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full w-fit">Hidden</span>@endif
                                </td>
                                <td class="px-5 py-4 text-right"><a href="{{ route('admin.feedback.show', $post->id) }}" class="inline-block bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-4 py-1.5 rounded-xl text-xs transition">Open</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-12 text-center text-gray-400">No feedback found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-4 border-t border-gray-100 text-xs text-gray-500"><p class="mb-3">Showing {{ $posts->count() }} of {{ $posts->total() }}</p>{{ $posts->links() }}</div>
        </div>
    </div>

    <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm h-fit">
        <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider mb-1">Feedback Volume</h3>
        <p class="text-[11px] text-gray-400 mb-4">Posts per week, last 6 weeks</p>
        <div class="flex items-end gap-3 h-36">
            @foreach($trend as $week)
                <div class="flex-1 flex flex-col items-center justify-end h-full">
                    <span class="text-[10px] font-bold text-gray-500 mb-1">{{ $week['total'] }}</span>
                    <div class="w-full bg-teal-400 rounded-t" style="height: {{ max(3, round($week['total'] / $maxWeek * 100)) }}%"></div>
                    <span class="text-[9px] text-gray-400 mt-1">{{ $week['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
