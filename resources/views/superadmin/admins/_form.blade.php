@php
    $input = 'w-full px-4 py-2.5 rounded-lg border border-gray-200 bg-gray-50 text-sm focus:ring-2 focus:ring-brand-teal focus:border-transparent outline-none';
    $editing = $admin->exists;
@endphp
<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div>
        <label for="name" class="block text-xs font-bold text-brand-navy mb-1">Full Name <span class="text-red-600">*</span></label>
        <input type="text" name="name" id="name" value="{{ old('name', $admin->name) }}" required class="{{ $input }}">
        @error('name')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="email" class="block text-xs font-bold text-brand-navy mb-1">Email Address <span class="text-red-600">*</span></label>
        <input type="email" name="email" id="email" value="{{ old('email', $admin->email) }}" required autocomplete="off" class="{{ $input }}">
        @error('email')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="phone" class="block text-xs font-bold text-brand-navy mb-1">Mobile Number</label>
        <input type="text" name="phone" id="phone" value="{{ old('phone', $admin->phone) }}" class="{{ $input }}">
        @error('phone')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="barangay_id" class="block text-xs font-bold text-brand-navy mb-1">Assigned Barangay <span class="text-red-600">*</span></label>
        <select name="barangay_id" id="barangay_id" required class="{{ $input }}">
            <option value="">Select a barangay</option>
            @foreach($barangays as $b)
                <option value="{{ $b->id }}" @selected((string) old('barangay_id', $admin->barangay_id) === (string) $b->id)>{{ $b->name }} — {{ $b->municipality }}@if(isset($b->status) && $b->status !== 'active') (inactive)@endif</option>
            @endforeach
        </select>
        @error('barangay_id')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        @if($barangays->isEmpty())<p class="text-xs text-amber-700 mt-1">Create a barangay first.</p>@endif
    </div>
    <div>
        <label for="password" class="block text-xs font-bold text-brand-navy mb-1">{{ $editing ? 'Reset Password (optional)' : 'Initial Password' }}@unless($editing) <span class="text-red-600">*</span>@endunless</label>
        <input type="password" name="password" id="password" autocomplete="new-password" @required(! $editing) class="{{ $input }}">
        <p class="text-[11px] text-gray-400 mt-1">At least 12 characters, with letters and numbers. Share it with the admin privately.</p>
        @error('password')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="password_confirmation" class="block text-xs font-bold text-brand-navy mb-1">Confirm Password</label>
        <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password" class="{{ $input }}">
    </div>
</div>
<div class="flex items-center gap-3 mt-8">
    <button type="submit" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-5 py-2.5 rounded-lg text-sm">{{ $editing ? 'Save Changes' : 'Create Barangay Admin' }}</button>
    <a href="{{ route('superadmin.admins.index') }}" class="text-sm font-bold text-gray-500">Cancel</a>
</div>
