@extends('layouts.admin')
@section('title', 'Edit Resident')

@section('content')
<div class="mb-6">
    <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Residents / Edit</div>
    <h2 class="text-2xl font-extrabold text-brand-navy">Edit Resident Record</h2>
</div>
<form method="POST" action="{{ route('admin.residents.update', $resident) }}" class="bg-surface-card p-8 rounded-2xl border border-gray-100 shadow-sm max-w-3xl">
    @csrf
    @method('PUT')
    @include('admin.residents._form')
</form>
@endsection
