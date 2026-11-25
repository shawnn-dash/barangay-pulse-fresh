@php
    $input = 'w-full bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal';
    $editing = $resident->exists;
@endphp
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label for="name" class="block text-xs font-bold text-brand-navy mb-1">Full Name <span class="text-red-600">*</span></label>
        <input type="text" name="name" id="name" value="{{ old('name', $resident->name) }}" required class="{{ $input }}">
        @error('name')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="email" class="block text-xs font-bold text-brand-navy mb-1">Email Address <span class="text-red-600">*</span></label>
        <input type="email" name="email" id="email" value="{{ old('email', $resident->email) }}" required autocomplete="off" class="{{ $input }}">
        @error('email')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="phone" class="block text-xs font-bold text-brand-navy mb-1">Contact Number <span class="text-red-600">*</span></label>
        <input type="text" name="phone" id="phone" value="{{ old('phone', $resident->phone) }}" required class="{{ $input }}">
        @error('phone')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="birthdate" class="block text-xs font-bold text-brand-navy mb-1">Birth Date</label>
        <input type="date" name="birthdate" id="birthdate" value="{{ old('birthdate', $resident->birthdate?->format('Y-m-d')) }}" class="{{ $input }}">
        @error('birthdate')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <div class="md:col-span-2">
        <label for="address" class="block text-xs font-bold text-brand-navy mb-1">Home Address</label>
        <input type="text" name="address" id="address" value="{{ old('address', $resident->address) }}" class="{{ $input }}">
        @error('address')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="purok" class="block text-xs font-bold text-brand-navy mb-1">Purok</label>
        <input type="text" name="purok" id="purok" value="{{ old('purok', $resident->purok) }}" placeholder="e.g. Purok 5" class="{{ $input }}">
        @error('purok')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="role" class="block text-xs font-bold text-brand-navy mb-1">Account Type <span class="text-red-600">*</span></label>
        <select name="role" id="role" class="{{ $input }}">
            <option value="resident" @selected(old('role', $resident->role ?: 'resident') === 'resident')>Resident</option>
            <option value="youth" @selected(old('role', $resident->role) === 'youth')>Youth / SK Member</option>
        </select>
        @error('role')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
</div>
@unless($editing)
    <p class="text-[11px] text-gray-500 mt-4">A temporary password is generated for the resident and shown to you once after saving. They must change it the first time they sign in. The account is created as <strong>verified</strong>, in your barangay.</p>
@endunless
<div class="flex justify-end gap-3 pt-6 mt-6 border-t border-gray-100">
    <a href="{{ $editing ? route('admin.residents.show', $resident) : route('admin.residents.index') }}" class="px-6 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 font-bold text-xs text-gray-700 transition text-center">Cancel</a>
    <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-teal hover:bg-brand-tealHover font-bold text-xs text-white shadow-sm transition">{{ $editing ? 'Save Changes' : 'Create Resident' }}</button>
</div>
