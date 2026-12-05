@extends('layouts.superadmin')
@section('title', 'Residents')

@section('content')
<h2 class="text-2xl font-bold text-brand-navy mb-1">Residents</h2>
<p class="text-sm text-gray-500 mb-6">Platform-wide list of resident and Youth/SK accounts. Per-barangay verification is managed by each Barangay Admin.</p>

<form method="GET" class="flex flex-wrap gap-3 mb-6">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name or email…" class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm w-72">
    <select name="barangay" class="px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm">
        <option value="">All barangays</option>
        <option value="none" @selected(request('barangay') === 'none')>Not assigned</option>
        @foreach($barangays as $b)
            <option value="{{ $b->id }}" @selected((string) request('barangay') === (string) $b->id)>{{ $b->name }}</option>
        @endforeach
    </select>
    <select name="role" class="px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm">
        <option value="">All types</option>
        <option value="resident" @selected(request('role') === 'resident')>Resident</option>
        <option value="youth" @selected(request('role') === 'youth')>Youth / SK</option>
    </select>
    <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2 rounded-lg text-sm">Filter</button>
</form>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead>
            <tr class="text-left text-xs font-bold text-gray-500 uppercase">
                <th class="px-6 py-3">Resident</th><th class="px-6 py-3">Barangay &amp; Type</th><th class="px-6 py-3">Status</th><th class="px-6 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($residents as $r)
                <tr class="border-t border-gray-100 align-top">
                    <td class="px-6 py-3 font-medium"><div class="flex items-center gap-3">@include('partials.avatar', ['user' => $r, 'class' => 'w-8 h-8 text-xs font-bold shrink-0'])<div>{{ $r->name }}<span class="block text-xs text-gray-500">{{ $r->email }}</span></div></div></td>
                    <td class="px-6 py-3">
                        <form method="POST" action="{{ route('superadmin.residents.update', $r) }}" class="flex flex-wrap items-center gap-2">
                            @csrf @method('PATCH')
                            <select name="barangay_id" class="px-2 py-1.5 rounded-lg border border-gray-200 bg-white text-xs" aria-label="Barangay">
                                @if(! $r->barangay_id)<option value="">Not assigned</option>@endif
                                @foreach($barangays as $b)
                                    @if($b->status === 'active' || $b->id === $r->barangay_id)
                                        <option value="{{ $b->id }}" @selected((int) $r->barangay_id === (int) $b->id)>{{ $b->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                            <select name="role" class="px-2 py-1.5 rounded-lg border border-gray-200 bg-white text-xs" aria-label="Account type">
                                <option value="resident" @selected($r->role === 'resident')>Resident</option>
                                <option value="youth" @selected($r->role === 'youth')>Youth / SK</option>
                            </select>
                            <button type="submit" class="text-brand-teal font-bold text-xs">Save</button>
                        </form>
                    </td>
                    <td class="px-6 py-3">
                        <span class="px-2 py-1 rounded-full text-xs font-bold {{ $r->is_active ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-600' }}">{{ $r->is_active ? 'Active' : 'Deactivated' }}</span>
                        @unless($r->barangay_id)<span class="block text-xs text-amber-700 mt-1">No barangay</span>@endunless
                    </td>
                    <td class="px-6 py-3 text-right">
                        <form method="POST" action="{{ route('superadmin.residents.status', $r) }}" onsubmit="return confirm('{{ $r->is_active ? 'Deactivate this account?' : 'Activate this account?' }}')">
                            @csrf @method('PATCH')
                            <button type="submit" class="font-bold {{ $r->is_active ? 'text-red-600' : 'text-green-700' }}">{{ $r->is_active ? 'Deactivate' : 'Activate' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-6 py-10 text-center text-gray-500">No residents found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $residents->links() }}</div>
@error('barangay_id')<p class="text-sm text-red-700 mt-4">{{ $message }}</p>@enderror
@error('role')<p class="text-sm text-red-700 mt-4">{{ $message }}</p>@enderror
@endsection
