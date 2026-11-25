@extends('layouts.superadmin')
@section('title', 'My Profile')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-brand-navy">My Profile</h2>
    <p class="text-sm text-gray-500">{{ $user->roleLabel() }} · {{ $user->email }}</p>
</div>
<div class="max-w-3xl space-y-6">
    @include('partials.profile-forms', [
        'user' => $user,
        'updateRoute' => route('superadmin.profile.update'),
        'passwordRoute' => route('superadmin.profile.password'),
    ])
</div>
@endsection
