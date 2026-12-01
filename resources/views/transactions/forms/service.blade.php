@php
    $input = 'w-full bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal';
    $val = fn (string $key, $default = null) => old($key, $record?->{$key} ?? $default);
@endphp
@unless($record)<input type="hidden" name="service_type" value="{{ $type }}">@endunless

<div class="flex items-center gap-3 pb-4 mb-2 border-b border-gray-100">
    <div class="w-12 h-12 bg-teal-50 rounded-xl flex items-center justify-center text-2xl">{{ $config['icon'] ?? '📄' }}</div>
    <div>
        <h3 class="font-bold text-brand-navy">{{ $config['label'] ?? 'Service Request' }}</h3>
        <p class="text-[11px] text-gray-500">{{ $config['description'] ?? '' }}</p>
    </div>
</div>

<div class="space-y-4">
    <div>
        <label for="purpose" class="block text-xs font-bold text-brand-navy mb-1">Purpose <span class="text-red-600">*</span></label>
        <input type="text" name="purpose" id="purpose" list="purposes" value="{{ $val('purpose') }}" required maxlength="255" class="{{ $input }}">
        <datalist id="purposes">@foreach(($config['purposes'] ?? []) as $p)<option value="{{ $p }}">@endforeach</datalist>
        @error('purpose')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>

    @if($config['copies'] ?? false)
        <div>
            <label for="copies" class="block text-xs font-bold text-brand-navy mb-1">Number of copies <span class="text-red-600">*</span></label>
            <input type="number" name="copies" id="copies" min="1" max="5" value="{{ $val('copies', 1) }}" required class="{{ $input }}">
            @error('copies')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
    @endif

    @if($config['income'] ?? false)
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="household_members" class="block text-xs font-bold text-brand-navy mb-1">Household members</label>
                <input type="number" name="household_members" id="household_members" min="1" max="50" value="{{ $val('household_members') }}" class="{{ $input }}">
                @error('household_members')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="monthly_income" class="block text-xs font-bold text-brand-navy mb-1">Monthly household income (₱)</label>
                <input type="number" name="monthly_income" id="monthly_income" min="0" step="0.01" value="{{ $val('monthly_income') }}" class="{{ $input }}">
                @error('monthly_income')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
    @endif

    <div>
        <label for="details" class="block text-xs font-bold text-brand-navy mb-1">{{ $config['details_label'] ?? 'Details' }}@if($config['details_required'] ?? false) <span class="text-red-600">*</span>@endif</label>
        <textarea name="details" id="details" rows="4" maxlength="1000" @required($config['details_required'] ?? false) class="{{ $input }}">{{ $val('details') }}</textarea>
        @error('details')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
</div>
