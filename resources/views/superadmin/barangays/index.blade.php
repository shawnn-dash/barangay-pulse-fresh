@extends('layouts.superadmin')
@section('title', 'Barangays')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <h2 class="text-2xl font-bold text-brand-navy">Barangays</h2>
    <a href="{{ route('superadmin.barangays.create') }}" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-4 py-2 rounded-lg text-sm">Add Barangay</a>
</div>

<form method="GET" class="flex flex-wrap gap-3 mb-6">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, code, municipality…" class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm w-72">
    <select name="status" class="px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm">
        <option value="">All statuses</option>
        <option value="active" @selected(request('status') === 'active')>Active</option>
        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
    </select>
    <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2 rounded-lg text-sm">Filter</button>
</form>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead>
            <tr class="text-left text-xs font-bold text-gray-500 uppercase">
                <th class="px-6 py-3">Barangay</th><th class="px-6 py-3">Code</th><th class="px-6 py-3">Residents</th><th class="px-6 py-3">Admins</th><th class="px-6 py-3">Status</th><th class="px-6 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($barangays as $b)
                <tr class="border-t border-gray-100">
                    <td class="px-6 py-3 font-medium">{{ $b->name }}<span class="block text-xs text-gray-500">{{ $b->municipality }}, {{ $b->province }}</span></td>
                    <td class="px-6 py-3">{{ $b->code }}</td>
                    <td class="px-6 py-3">{{ $b->residents_count }}</td>
                    <td class="px-6 py-3">{{ $b->admins_count }}</td>
                    <td class="px-6 py-3"><span class="px-2 py-1 rounded-full text-xs font-bold {{ $b->isActive() ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-600' }}">{{ ucfirst($b->status) }}</span></td>
                    <td class="px-6 py-3">
                        <div class="flex items-center justify-end gap-3">
                            <a href="{{ route('superadmin.barangays.edit', $b) }}" class="text-brand-teal font-bold">Edit</a>
                            <form method="POST" action="{{ route('superadmin.barangays.status', $b) }}" onsubmit="return confirm('{{ $b->isActive() ? 'Deactivate this barangay? Its admins and residents will no longer be able to use the system.' : 'Activate this barangay?' }}')">
                                @csrf @method('PATCH')
                                <button type="submit" class="font-bold {{ $b->isActive() ? 'text-red-600' : 'text-green-700' }}">{{ $b->isActive() ? 'Deactivate' : 'Activate' }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-6 py-10 text-center text-gray-500">No barangays found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $barangays->links() }}</div>
@endsection
