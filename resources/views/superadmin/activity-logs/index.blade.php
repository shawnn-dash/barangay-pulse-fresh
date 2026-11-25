@extends('layouts.superadmin')
@section('title', 'Activity Logs')

@section('content')
<h2 class="text-2xl font-bold text-brand-navy mb-1">Activity Logs</h2>
<p class="text-sm text-gray-500 mb-6">Audit trail of important administrative actions.</p>

<form method="GET" class="flex flex-wrap gap-3 mb-6">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search action or description…" class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm w-72">
    <select name="barangay" class="px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm">
        <option value="">All barangays</option>
        @foreach($barangays as $b)
            <option value="{{ $b->id }}" @selected((string) request('barangay') === (string) $b->id)>{{ $b->name }}</option>
        @endforeach
    </select>
    <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2 rounded-lg text-sm">Filter</button>
</form>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead>
            <tr class="text-left text-xs font-bold text-gray-500 uppercase">
                <th class="px-6 py-3">When</th><th class="px-6 py-3">Who</th><th class="px-6 py-3">Action</th><th class="px-6 py-3">Details</th><th class="px-6 py-3">Barangay</th><th class="px-6 py-3">IP</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr class="border-t border-gray-100">
                    <td class="px-6 py-3 text-gray-500 whitespace-nowrap">{{ $log->created_at->format('M d, Y H:i') }}</td>
                    <td class="px-6 py-3">{{ $log->user?->name ?? 'System' }}</td>
                    <td class="px-6 py-3 font-mono text-xs">{{ $log->action }}</td>
                    <td class="px-6 py-3">{{ $log->description }}</td>
                    <td class="px-6 py-3">{{ $log->barangay?->name ?? '—' }}</td>
                    <td class="px-6 py-3 text-gray-500">{{ $log->ip_address ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-6 py-10 text-center text-gray-500">No activity found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
