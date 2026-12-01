@extends('layouts.superadmin')
@section('title', 'Super Admin Dashboard')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-brand-navy">Platform Overview</h2>
        <p class="text-sm text-gray-500">{{ $selected ? 'Showing: '.$selected->name : 'All barangays' }}</p>
    </div>
    <form method="GET" action="{{ route('superadmin.dashboard') }}" class="flex items-center gap-2">
        <label for="barangay" class="text-xs font-bold text-brand-navy">Barangay</label>
        <select name="barangay" id="barangay" onchange="this.form.submit()" class="px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm">
            <option value="">All barangays</option>
            @foreach($barangays as $b)
                <option value="{{ $b->id }}" @selected($selected && (int) $selected->id === (int) $b->id)>{{ $b->name }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
        <p class="text-xs font-bold text-gray-500 uppercase">Barangays</p>
        <p class="text-3xl font-bold text-brand-navy mt-2">{{ $stats['barangays_total'] }}</p>
        <p class="text-xs text-gray-500 mt-1">{{ $stats['barangays_active'] }} active</p>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
        <p class="text-xs font-bold text-gray-500 uppercase">Registered Residents</p>
        <p class="text-3xl font-bold text-brand-navy mt-2">{{ $stats['residents'] }}</p>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
        <p class="text-xs font-bold text-gray-500 uppercase">Barangay Admins</p>
        <p class="text-3xl font-bold text-brand-navy mt-2">{{ $stats['admins'] }}</p>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
        <p class="text-xs font-bold text-gray-500 uppercase">Pending Verifications</p>
        <p class="text-3xl font-bold text-brand-navy mt-2">{{ $stats['pending_verifications'] }}</p>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
        <p class="text-xs font-bold text-gray-500 uppercase">Pending Transactions</p>
        <p class="text-3xl font-bold text-brand-navy mt-2">{{ $stats['pending_transactions'] }}</p>
        <p class="text-xs text-gray-500 mt-1">requests, reports, appointments</p>
    </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm"><p class="text-xs font-bold text-gray-500 uppercase">Announcements</p><p class="text-3xl font-bold text-brand-navy mt-2">{{ $stats['announcements_published'] }}</p><p class="text-xs text-gray-500 mt-1">published</p></div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm"><p class="text-xs font-bold text-gray-500 uppercase">Activities</p><p class="text-3xl font-bold text-brand-navy mt-2">{{ $stats['activities_total'] }}</p><p class="text-xs text-gray-500 mt-1">not archived</p></div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm"><p class="text-xs font-bold text-gray-500 uppercase">Projects</p><p class="text-3xl font-bold text-brand-navy mt-2">{{ $stats['projects_published'] }}</p><p class="text-xs text-gray-500 mt-1">published</p></div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm"><p class="text-xs font-bold text-gray-500 uppercase">Community Reports</p><p class="text-3xl font-bold text-brand-navy mt-2">{{ $stats['reports_total'] }}</p></div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm"><p class="text-xs font-bold text-gray-500 uppercase">Freedom Wall Posts</p><p class="text-3xl font-bold text-brand-navy mt-2">{{ $stats['feedback_posts'] }}</p></div>
</div>

@if(! $selected && $stats['unassigned_users'] > 0)
    <div class="mb-8 p-4 rounded-lg bg-amber-50 text-amber-800 text-sm">
        {{ $stats['unassigned_users'] }} account(s) are not assigned to a barangay and cannot sign in.
        <a href="{{ route('superadmin.residents.index', ['barangay' => 'none']) }}" class="font-bold underline">Assign them</a>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
        <h3 class="font-bold text-brand-navy">Transactions per Month</h3>
        <p class="text-xs text-gray-400 mb-5">{{ $selected ? $selected->name : 'All barangays' }}, last 6 months.</p>
        @include('partials.trend-chart', ['trend' => $trend, 'title' => 'Transactions per month'])
    </div>
    <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
        <h3 class="font-bold text-brand-navy mb-4">Where Everything Stands</h3>
        @include('partials.bar-list', ['items' => $breakdown, 'colors' => ['Waiting' => 'bg-yellow-400', 'In process' => 'bg-blue-500', 'Done' => 'bg-brand-teal', 'Closed' => 'bg-gray-400']])
        <h3 class="font-bold text-brand-navy mt-6 mb-4">By Type</h3>
        @include('partials.bar-list', ['items' => collect($byType)->mapWithKeys(fn ($t) => [$t['label'] => $t['total']])->all()])
    </div>
</div>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm mb-8 overflow-x-auto">
    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
        <h3 class="font-bold text-brand-navy">Barangays</h3>
        <a href="{{ route('superadmin.barangays.create') }}" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-4 py-2 rounded-lg text-sm">Add Barangay</a>
    </div>
    <table class="min-w-full text-sm">
        <thead>
            <tr class="text-left text-xs font-bold text-gray-500 uppercase">
                <th class="px-6 py-3">Barangay</th><th class="px-6 py-3">Code</th><th class="px-6 py-3">Residents</th><th class="px-6 py-3">Admins</th><th class="px-6 py-3">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($overview as $b)
                <tr class="border-t border-gray-100">
                    <td class="px-6 py-3 font-medium">{{ $b->name }}<span class="block text-xs text-gray-500">{{ $b->municipality }}, {{ $b->province }}</span></td>
                    <td class="px-6 py-3">{{ $b->code }}</td>
                    <td class="px-6 py-3">{{ $b->residents_count }}</td>
                    <td class="px-6 py-3">{{ $b->admins_count }}</td>
                    <td class="px-6 py-3"><span class="px-2 py-1 rounded-full text-xs font-bold {{ $b->isActive() ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-600' }}">{{ ucfirst($b->status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-6 py-8 text-center text-gray-500">No barangays yet. Add your first barangay to get started.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
        <h3 class="font-bold text-brand-navy">Recent Activity</h3>
        <a href="{{ route('superadmin.activity-logs.index') }}" class="text-sm text-brand-teal font-bold">View all</a>
    </div>
    <table class="min-w-full text-sm">
        <tbody>
            @forelse($recentLogs as $log)
                <tr class="border-t border-gray-100 first:border-t-0">
                    <td class="px-6 py-3 text-gray-500 whitespace-nowrap">{{ $log->created_at->format('M d, H:i') }}</td>
                    <td class="px-6 py-3">{{ $log->description }}</td>
                    <td class="px-6 py-3 text-gray-500">{{ $log->user?->name ?? 'System' }}</td>
                </tr>
            @empty
                <tr><td class="px-6 py-8 text-center text-gray-500">No activity recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
