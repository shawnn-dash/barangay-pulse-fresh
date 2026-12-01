@php
    $input = 'w-full bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal';
    $val = fn (string $key, $default = null) => old($key, $record?->{$key} ?? $default);
@endphp
<div class="p-3 rounded-xl bg-amber-50 text-amber-800 text-xs mb-6">For emergencies call your barangay hall or the police directly. Reports are visible only to you and the officials of your barangay.</div>
<div class="space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="incident_type" class="block text-xs font-bold text-brand-navy mb-1">Type of incident <span class="text-red-600">*</span></label>
            <select name="incident_type" id="incident_type" required class="{{ $input }}">
                <option value="">Select a type</option>
                @foreach(\App\Models\BlotterReport::INCIDENT_TYPES as $t)<option value="{{ $t }}" @selected($val('incident_type') === $t)>{{ $t }}</option>@endforeach
            </select>
            @error('incident_type')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="incident_date" class="block text-xs font-bold text-brand-navy mb-1">Date <span class="text-red-600">*</span></label>
                <input type="date" name="incident_date" id="incident_date" max="{{ now()->format('Y-m-d') }}" value="{{ old('incident_date', $record?->incident_date?->format('Y-m-d')) }}" required class="{{ $input }}">
                @error('incident_date')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="incident_time" class="block text-xs font-bold text-brand-navy mb-1">Time</label>
                <input type="time" name="incident_time" id="incident_time" value="{{ $val('incident_time') }}" class="{{ $input }}">
                @error('incident_time')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>
    <div>
        <label for="location" class="block text-xs font-bold text-brand-navy mb-1">Where did it happen? <span class="text-red-600">*</span></label>
        <input type="text" name="location" id="location" value="{{ $val('location') }}" required maxlength="255" class="{{ $input }}">
        @error('location')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="description" class="block text-xs font-bold text-brand-navy mb-1">What happened? <span class="text-red-600">*</span></label>
        <textarea name="description" id="description" rows="5" required minlength="20" maxlength="3000" class="{{ $input }}">{{ $val('description') }}</textarea>
        @error('description')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="respondent_name" class="block text-xs font-bold text-brand-navy mb-1">Person complained of (if known)</label>
            <input type="text" name="respondent_name" id="respondent_name" value="{{ $val('respondent_name') }}" maxlength="255" class="{{ $input }}">
            @error('respondent_name')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="respondent_address" class="block text-xs font-bold text-brand-navy mb-1">Their address (if known)</label>
            <input type="text" name="respondent_address" id="respondent_address" value="{{ $val('respondent_address') }}" maxlength="255" class="{{ $input }}">
            @error('respondent_address')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
    </div>
    <div>
        <label for="witnesses" class="block text-xs font-bold text-brand-navy mb-1">Witnesses (names, if any)</label>
        <textarea name="witnesses" id="witnesses" rows="2" maxlength="500" class="{{ $input }}">{{ $val('witnesses') }}</textarea>
        @error('witnesses')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
</div>
