@php
    $input = 'w-full bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal';
    $val = fn (string $key, $default = null) => old($key, $record?->{$key} ?? $default);
@endphp
<div class="space-y-4">
    <div>
        <label for="service_type" class="block text-xs font-bold text-brand-navy mb-1">Service needed <span class="text-red-600">*</span></label>
        <select name="service_type" id="service_type" required class="{{ $input }}">
            <option value="">Select a service</option>
            @foreach(\App\Models\HealthAppointment::SERVICES as $s)<option value="{{ $s }}" @selected($val('service_type') === $s)>{{ $s }}</option>@endforeach
        </select>
        @error('service_type')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="preferred_date" class="block text-xs font-bold text-brand-navy mb-1">Preferred date <span class="text-red-600">*</span></label>
            <input type="date" name="preferred_date" id="preferred_date" min="{{ now()->format('Y-m-d') }}" max="{{ now()->addDays(60)->format('Y-m-d') }}" value="{{ old('preferred_date', $record?->preferred_date?->format('Y-m-d')) }}" required class="{{ $input }}">
            @error('preferred_date')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="preferred_time" class="block text-xs font-bold text-brand-navy mb-1">Preferred time <span class="text-red-600">*</span></label>
            <select name="preferred_time" id="preferred_time" required class="{{ $input }}">
                @foreach(\App\Models\HealthAppointment::TIMES as $key => $label)<option value="{{ $key }}" @selected($val('preferred_time') === $key)>{{ $label }}</option>@endforeach
            </select>
            @error('preferred_time')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
    </div>
    <div>
        <label for="concern" class="block text-xs font-bold text-brand-navy mb-1">Health concern / notes</label>
        <textarea name="concern" id="concern" rows="4" maxlength="1000" class="{{ $input }}">{{ $val('concern') }}</textarea>
        @error('concern')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <p class="text-[11px] text-gray-500">The health center will confirm or reschedule your appointment. Check My Transactions for the final date and time.</p>
</div>
