@extends('layouts.admin')
@section('title', 'Add Resident')

@section('content')
<div class="mb-6">
    <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Residents / Add Resident</div>
    <h2 class="text-2xl font-extrabold text-brand-navy">Add Resident</h2>
    <p class="text-xs text-gray-500 mt-0.5">Register a resident in person, for example someone without a phone or email access.</p>
</div>
<form method="POST" action="{{ route('admin.residents.store') }}" class="bg-surface-card p-8 rounded-2xl border border-gray-100 shadow-sm max-w-3xl">
    @csrf
    @include('admin.residents._form')
</form>
@endsection
