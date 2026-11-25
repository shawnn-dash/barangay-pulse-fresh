@php
    $input = 'w-full px-4 py-2.5 rounded-lg border border-gray-200 bg-gray-50 text-sm focus:ring-2 focus:ring-brand-teal focus:border-transparent outline-none';
    $fields = [
        ['name', 'Barangay Name', 'text', true],
        ['code', 'Barangay Code (e.g. SUK-001)', 'text', true],
        ['municipality', 'Municipality / City', 'text', true],
        ['province', 'Province', 'text', true],
        ['address', 'Address', 'text', false],
        ['contact_number', 'Contact Number', 'text', false],
        ['contact_email', 'Contact Email', 'email', false],
    ];
@endphp
<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    @foreach($fields as [$field, $label, $type, $required])
        <div class="{{ in_array($field, ['address']) ? 'md:col-span-2' : '' }}">
            <label for="{{ $field }}" class="block text-xs font-bold text-brand-navy mb-1">{{ $label }}@if($required) <span class="text-red-600">*</span>@endif</label>
            <input type="{{ $type }}" name="{{ $field }}" id="{{ $field }}" value="{{ old($field, $barangay->{$field}) }}" @required($required) class="{{ $input }}">
            @error($field)<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
    @endforeach
</div>
<div class="flex items-center gap-3 mt-8">
    <button type="submit" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-5 py-2.5 rounded-lg text-sm">{{ $barangay->exists ? 'Save Changes' : 'Create Barangay' }}</button>
    <a href="{{ route('superadmin.barangays.index') }}" class="text-sm font-bold text-gray-500">Cancel</a>
</div>
