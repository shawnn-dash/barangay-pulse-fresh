@extends('layouts.superadmin')
@section('title', 'Barangay Admins')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <h2 class="text-2xl font-bold text-brand-navy">Barangay Admins</h2>
    <a href="{{ route('superadmin.admins.create') }}" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-4 py-2 rounded-lg text-sm">Add Barangay Admin</a>
</div>

<form method="GET" class="flex flex-wrap gap-3 mb-6">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name or email…" class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm w-72">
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
                <th class="px-6 py-3">Admin</th><th class="px-6 py-3">Barangay</th><th class="px-6 py-3">Status</th><th class="px-6 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($admins as $a)
                <tr class="border-t border-gray-100">
                    <td class="px-6 py-3 font-medium"><div class="flex items-center gap-3">@include('partials.avatar', ['user' => $a, 'class' => 'w-8 h-8 text-xs font-bold shrink-0'])<div>{{ $a->name }}<span class="block text-xs text-gray-500">{{ $a->email }}</span></div></div></td>
                    <td class="px-6 py-3">{{ $a->barangay?->name ?? '—' }}@if($a->barangay && ! $a->barangay->isActive()) <span class="text-xs text-red-600">(inactive)</span>@endif</td>
                    <td class="px-6 py-3"><span class="px-2 py-1 rounded-full text-xs font-bold {{ $a->is_active ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-600' }}">{{ $a->is_active ? 'Active' : 'Deactivated' }}</span></td>
                    <td class="px-6 py-3">
                        <div class="flex items-center justify-end gap-3">
                            <a href="{{ route('superadmin.admins.edit', $a) }}" class="text-brand-teal font-bold">Edit</a>
                            <form method="POST" action="{{ route('superadmin.admins.status', $a) }}" onsubmit="return confirm('{{ $a->is_active ? 'Deactivate this admin account?' : 'Activate this admin account?' }}')">
                                @csrf @method('PATCH')
                                <button type="submit" class="font-bold {{ $a->is_active ? 'text-red-600' : 'text-green-700' }}">{{ $a->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-6 py-10 text-center text-gray-500">No Barangay Admins yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $admins->links() }}</div>
@endsection
