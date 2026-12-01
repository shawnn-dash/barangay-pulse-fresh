@extends('layouts.app')
@section('title', 'Barangay Services')
@section('header', 'Barangay Services')
@section('sub-header', 'Barangay: ' . (auth()->user()->barangay->name ?? ''))
@section('content')
@php
    $cards = [];
    foreach (\App\Support\ServiceCatalog::TYPES as $key => $service) {
        $cards[] = [$service['icon'], $service['label'], route('resident.service-requests.create', ['type' => $key])];
    }
    $cards[] = ['⚕️', 'Health Appointment', route('resident.health.create')];
    $cards[] = ['⚖️', 'Blotter Submission', route('resident.blotter.create')];
    $cards[] = ['📢', 'Community Report', route('resident.reports.create')];
@endphp

@unless(auth()->user()->isVerified())
    <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm">
        You can submit requests once your barangay has verified your account. Until then you can complete your details in <a href="{{ route('resident.profile.edit') }}" class="font-bold underline">My Profile</a>.
    </div>
@endunless

<div class="mb-6 flex justify-between items-center">
    <h3 class="text-xl font-bold text-gray-800">Request a Service</h3>
    <a href="{{ route('resident.transactions') }}" class="text-sm font-semibold text-teal-600 hover:text-teal-700">My Transactions &rarr;</a>
</div>
<div class="grid grid-cols-2 md:grid-cols-4 gap-6">
    @foreach($cards as [$icon, $label, $url])
        <a href="{{ $url }}" class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:border-teal-300 transition flex flex-col items-center justify-center text-center group">
            <div class="w-16 h-16 bg-teal-50 text-teal-600 rounded-2xl flex items-center justify-center mb-4 group-hover:bg-teal-600 group-hover:text-white transition text-2xl">{{ $icon }}</div>
            <p class="text-sm font-bold text-gray-800">{{ $label }}</p>
        </a>
    @endforeach
</div>
@endsection
