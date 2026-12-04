{{-- Shared "edit my account" forms. Needs: $user, $updateRoute, $passwordRoute --}}
@php
    $input = 'w-full bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal';
    $isResident = $user->isResidentArea();
@endphp

@if($isResident && $user->verification_status === 'needs_correction')
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs" role="alert">
        <p class="font-bold">Your barangay asked you to correct your details</p>
        <p class="mt-1">{{ $user->verification_note }}</p>
        <p class="mt-1 text-red-700">Update the information below and save, and it will be sent back for verification.</p>
    </div>
@endif

@php
    $photoPrefix = $user->isSuperAdmin() ? 'superadmin.profile.photo' : ($user->isAdmin() ? 'admin.profile.photo' : 'resident.profile.photo');
@endphp
<!-- Profile photo -->
<div class="bg-surface-card p-8 rounded-2xl border border-gray-100 shadow-sm space-y-4">
    <div class="flex items-center gap-4">
        @include('partials.avatar', ['user' => $user, 'class' => 'w-16 h-16 font-extrabold text-2xl shrink-0'])
        <div>
            <h3 class="font-bold text-brand-navy text-sm">Profile photo</h3>
            <p class="text-[11px] text-gray-400">JPG, PNG or WebP, up to 2 MB. Without a photo, the first letter of your name is shown.</p>
        </div>
    </div>
    <form action="{{ route($photoPrefix) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3" data-auth-form>
        @csrf
        <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp" required class="text-xs text-gray-600 file:mr-3 file:rounded-xl file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-xs file:font-bold file:text-gray-700">
        <button type="submit" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold text-xs px-4 py-2.5 rounded-xl">Upload photo</button>
    </form>
    @error('photo')<p class="text-xs text-red-700" role="alert">{{ $message }}</p>@enderror
    @if($user->avatar_path)
        <form action="{{ route($photoPrefix.'.destroy') }}" method="POST">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-xs font-bold text-red-700 hover:underline">Remove photo</button>
        </form>
    @endif
</div>

<!-- Personal information -->
<div class="bg-surface-card p-8 rounded-2xl border border-gray-100 shadow-sm space-y-6">
    <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
        <div class="w-10 h-10 bg-teal-50 text-brand-teal rounded-xl flex items-center justify-center font-bold">👤</div>
        <div>
            <h3 class="font-bold text-brand-navy text-sm">Personal information</h3>
            <p class="text-[11px] text-gray-400">Update your details here.</p>
        </div>
    </div>

    <form action="{{ $updateRoute }}" method="POST" class="space-y-4" data-auth-form>
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="name" class="block text-xs font-bold text-brand-navy mb-1">Full Name</label>
                <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required class="{{ $input }}">
                @error('name')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="phone" class="block text-xs font-bold text-brand-navy mb-1">Contact Number</label>
                <input type="text" name="phone" id="phone" value="{{ old('phone', $user->phone) }}" @required($isResident) class="{{ $input }}">
                @error('phone')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="email" class="block text-xs font-bold text-brand-navy mb-1">Email Address</label>
            <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required autocomplete="email" class="{{ $input }}">
            @error('email')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="email_password" class="block text-xs font-bold text-brand-navy mb-1">Current password <span class="font-normal text-gray-400">(only needed if you change your email)</span></label>
            <input type="password" name="email_password" id="email_password" autocomplete="current-password" class="{{ $input }}">
            @error('email_password')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>

        @if($isResident)
            <div>
                <label for="address" class="block text-xs font-bold text-brand-navy mb-1">Home Address</label>
                <input type="text" name="address" id="address" value="{{ old('address', $user->address) }}" class="{{ $input }}">
                @error('address')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="purok" class="block text-xs font-bold text-brand-navy mb-1">Purok</label>
                    <input type="text" name="purok" id="purok" value="{{ old('purok', $user->purok) }}" class="{{ $input }}">
                    @error('purok')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="birthdate" class="block text-xs font-bold text-brand-navy mb-1">Birth Date</label>
                    <input type="date" name="birthdate" id="birthdate" value="{{ old('birthdate', $user->birthdate?->format('Y-m-d')) }}" class="{{ $input }}">
                    @error('birthdate')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            @if($user->isVerified())
                <p class="text-[11px] text-gray-400">Your account is verified. If you change your name or birth date, your barangay will need to verify you again.</p>
            @endif
        @endif

        <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
            <a href="{{ url($user->areaPrefix().'/profile') }}" class="px-6 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 font-bold text-xs text-gray-700 transition text-center">Discard Changes</a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-teal hover:bg-brand-tealHover font-bold text-xs text-white shadow-sm transition">Save Profile</button>
        </div>
    </form>
</div>

<!-- Change password -->
<div id="password" class="bg-surface-card p-8 rounded-2xl border border-gray-100 shadow-sm space-y-6">
    <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
        <div class="w-10 h-10 bg-teal-50 text-brand-teal rounded-xl flex items-center justify-center font-bold">🔒</div>
        <div>
            <h3 class="font-bold text-brand-navy text-sm">Change password</h3>
            <p class="text-[11px] text-gray-400">At least {{ $isResident ? 8 : 12 }} characters, with letters and numbers.</p>
        </div>
    </div>

    <form action="{{ $passwordRoute }}" method="POST" class="space-y-4" data-auth-form>
        @csrf
        @method('PUT')
        <div>
            <div class="flex items-center justify-between mb-1"><label for="current_password" class="block text-xs font-bold text-brand-navy">Current password</label><button type="button" data-toggle-password="#current_password" aria-pressed="false" class="text-xs text-brand-teal font-bold">Show</button></div>
            <input type="password" name="current_password" id="current_password" autocomplete="current-password" required class="{{ $input }}">
            @error('current_password')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <div class="flex items-center justify-between mb-1"><label for="new_password" class="block text-xs font-bold text-brand-navy">New password</label><button type="button" data-toggle-password="#new_password" aria-pressed="false" class="text-xs text-brand-teal font-bold">Show</button></div>
                <input type="password" name="password" id="new_password" autocomplete="new-password" required class="{{ $input }}">
                @error('password')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <div class="flex items-center justify-between mb-1"><label for="new_password_confirmation" class="block text-xs font-bold text-brand-navy">Confirm new password</label><button type="button" data-toggle-password="#new_password_confirmation" aria-pressed="false" class="text-xs text-brand-teal font-bold">Show</button></div>
                <input type="password" name="password_confirmation" id="new_password_confirmation" autocomplete="new-password" required class="{{ $input }}">
            </div>
        </div>
        <div class="flex justify-end pt-4 border-t border-gray-100">
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-navy hover:bg-slate-800 font-bold text-xs text-white shadow-sm transition">Update Password</button>
        </div>
    </form>
</div>
@include('auth.partials.form-scripts')
