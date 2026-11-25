@extends('layouts.superadmin')
@section('title', 'Edit Barangay Admin')

@section('content')
<h2 class="text-2xl font-bold text-brand-navy mb-6">Edit Barangay Admin</h2>
<form method="POST" action="{{ route('superadmin.admins.update', $admin) }}" class="bg-white p-8 rounded-2xl border border-gray-100 shadow-sm max-w-3xl">
    @csrf
    @method('PUT')
    @include('superadmin.admins._form')
</form>
@endsection
