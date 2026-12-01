@extends('layouts.superadmin')
@section('title', 'Content Overview')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-brand-navy">Content Overview</h2>
    <p class="text-sm text-gray-500">Everything the barangays have published, across the platform. You can archive or hide inappropriate items; barangays manage their own wording.</p>
</div>

<div class="flex flex-wrap gap-2 mb-4">
    @foreach($types as $key => $label)
        <a href="{{ route('superadmin.content.index', array_filter(['type' => $key, 'barangay' => $barangayId])) }}" class="px-4 py-1.5 rounded-full text-xs font-bold {{ $type === $key ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">{{ $label }}</a>
    @endforeach
</div>

<form method="GET" action="{{ route('superadmin.content.index') }}" class="flex flex-wrap gap-3 mb-6">
    <input type="hidden" name="type" value="{{ $type }}">
    <input type="text" name="q" value="{{ $term }}" placeholder="Search..." class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm w-64">
    <select name="barangay" class="px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm">
        <option value="">All barangays</option>
        @foreach($barangays as $b)<option value="{{ $b->id }}" @selected((int) $barangayId === (int) $b->id)>{{ $b->name }}</option>@endforeach
    </select>
    <select name="status" class="px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm">
        <option value="">Any status</option>
        @if($type === 'feedback')
            <option value="visible" @selected($status === 'visible')>Visible</option>
            <option value="hidden" @selected($status === 'hidden')>Hidden</option>
        @else
            @foreach(['draft', 'published', 'archived'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>@endforeach
        @endif
    </select>
    <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2 rounded-lg text-sm">Filter</button>
</form>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead>
            <tr class="text-left text-xs font-bold text-gray-500 uppercase"><th class="px-6 py-3">{{ $type === 'feedback' ? 'Post' : 'Title' }}</th><th class="px-6 py-3">Barangay</th><th class="px-6 py-3">Status</th><th class="px-6 py-3">Date</th><th class="px-6 py-3 text-right">Moderate</th></tr>
        </thead>
        <tbody>
            @forelse($records as $r)
                <tr class="border-t border-gray-100 align-top">
                    @if($type === 'feedback')
                        <td class="px-6 py-3 max-w-md"><p class="font-medium">{{ \Illuminate\Support\Str::limit($r->message, 110) }}</p><p class="text-xs text-gray-500">{{ $r->typeLabel() }} · {{ $r->author?->name }}@if($r->is_anonymous) (anonymous) @endif</p></td>
                    @else
                        <td class="px-6 py-3 max-w-md"><p class="font-medium">{{ $r->title }}</p><p class="text-xs text-gray-500">{{ $r->category }}</p></td>
                    @endif
                    <td class="px-6 py-3">{{ $r->barangay?->name }}</td>
                    <td class="px-6 py-3">
                        @if($type === 'feedback')
                            <span class="px-2 py-1 rounded-full text-xs font-bold {{ $r->is_hidden ? 'bg-gray-200 text-gray-700' : 'bg-green-50 text-green-700' }}">{{ $r->is_hidden ? 'Hidden' : 'Visible' }}</span>
                            @if($r->open_reports_count)<span class="block text-xs text-red-600 font-bold mt-1">{{ $r->open_reports_count }} report(s)</span>@endif
                        @else
                            <span class="px-2 py-1 rounded-full text-xs font-bold {{ $r->status === 'published' ? 'bg-green-50 text-green-700' : ($r->status === 'archived' ? 'bg-gray-200 text-gray-700' : 'bg-yellow-50 text-yellow-700') }}">{{ ucfirst($r->status) }}</span>
                        @endif
                    </td>
                    <td class="px-6 py-3 text-gray-500 whitespace-nowrap">{{ $r->created_at->format('M j, Y') }}</td>
                    <td class="px-6 py-3 text-right">
                        @if($type === 'feedback')
                            @unless($r->is_hidden)
                                <form method="POST" action="{{ route('superadmin.content.feedback.hide', $r->id) }}" class="flex gap-2 justify-end" onsubmit="return confirm('Hide this post from the wall?')">
                                    @csrf
                                    <input type="text" name="reason" required maxlength="255" placeholder="Reason" class="px-2 py-1 rounded border border-gray-200 text-xs w-32">
                                    <button type="submit" class="text-red-600 font-bold text-xs">Hide</button>
                                </form>
                            @else
                                <span class="text-xs text-gray-400">{{ $r->hidden_reason }}</span>
                            @endunless
                        @elseif($r->status !== 'archived')
                            <form method="POST" action="{{ route('superadmin.content.archive', [$type, $r->id]) }}" onsubmit="return confirm('Archive this? Residents will no longer see it.')">@csrf<button type="submit" class="text-red-600 font-bold text-xs">Archive</button></form>
                        @else
                            <span class="text-xs text-gray-400">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-6 py-10 text-center text-gray-500">Nothing found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $records->links() }}</div>
@error('reason')<p class="text-sm text-red-700 mt-4">{{ $message }}</p>@enderror
@endsection
