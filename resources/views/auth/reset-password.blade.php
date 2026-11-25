@extends('layouts.auth-card')
@section('title', 'Reset Password')

@section('form')
<h2 class="text-3xl font-bold text-brand-navy mb-2">Reset Password</h2>
<p class="text-gray-500 text-sm mb-8">Choose a new password for your account.</p>

<form action="{{ route('password.update') }}" method="POST" class="space-y-4" data-auth-form>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    @if($errors->any())<div class="p-3 rounded bg-red-50 text-red-700 text-sm" role="alert">{{ $errors->first() }}</div>@endif

    <div>
        <label for="email" class="block text-sm font-bold text-brand-navy mb-2">Email Address</label>
        <input type="email" id="email" name="email" value="{{ old('email', $email) }}" autocomplete="username" required
            class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-gray-50 text-gray-800 focus:bg-white focus:ring-2 focus:ring-brand-teal focus:border-transparent transition-all">
    </div>

    <div>
        <div class="flex items-center justify-between mb-2"><label for="password" class="block text-sm font-bold text-brand-navy">New Password</label><button type="button" data-toggle-password="#password" aria-pressed="false" class="text-xs text-brand-teal font-bold">Show</button></div>
        <input type="password" id="password" name="password" autocomplete="new-password" autofocus required
            class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-gray-50 text-gray-800 focus:bg-white focus:ring-2 focus:ring-brand-teal focus:border-transparent transition-all">
        <p class="text-[11px] text-gray-400 mt-1">At least 8 characters with letters and numbers (12 for administrators).</p>
    </div>

    <div>
        <div class="flex items-center justify-between mb-2"><label for="password_confirmation" class="block text-sm font-bold text-brand-navy">Confirm Password</label><button type="button" data-toggle-password="#password_confirmation" aria-pressed="false" class="text-xs text-brand-teal font-bold">Show</button></div>
        <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required
            class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-gray-50 text-gray-800 focus:bg-white focus:ring-2 focus:ring-brand-teal focus:border-transparent transition-all">
    </div>

    <button type="submit" class="w-full bg-brand-teal text-white font-bold py-3 rounded-xl text-xs">Reset Password</button>
</form>

<p class="text-center mt-8 text-sm font-medium text-gray-500">
    <a href="{{ route('password.request') }}" class="text-brand-navy font-bold hover:text-brand-teal transition-colors">REQUEST A NEW LINK</a>
</p>
@endsection
