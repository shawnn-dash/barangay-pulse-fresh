@php
    $input = 'w-full bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal';
    $val = fn (string $key, $default = null) => old($key, $record?->{$key} ?? $default);
@endphp
<div class="space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="category" class="block text-xs font-bold text-brand-navy mb-1">Category <span class="text-red-600">*</span></label>
            <select name="category" id="category" required class="{{ $input }}">
                <option value="">Select a category</option>
                @foreach(\App\Models\CommunityReport::CATEGORIES as $c)<option value="{{ $c }}" @selected($val('category') === $c)>{{ $c }}</option>@endforeach
            </select>
            @error('category')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="location" class="block text-xs font-bold text-brand-navy mb-1">Location <span class="text-red-600">*</span></label>
            <input type="text" name="location" id="location" value="{{ $val('location') }}" required maxlength="255" class="{{ $input }}">
            @error('location')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
    </div>
    <div>
        <label for="title" class="block text-xs font-bold text-brand-navy mb-1">Short title <span class="text-red-600">*</span></label>
        <input type="text" name="title" id="title" value="{{ $val('title') }}" required maxlength="255" class="{{ $input }}">
        @error('title')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="description" class="block text-xs font-bold text-brand-navy mb-1">Describe the problem <span class="text-red-600">*</span></label>
        <textarea name="description" id="description" rows="5" required minlength="10" maxlength="3000" class="{{ $input }}">{{ $val('description') }}</textarea>
        @error('description')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="attachment" class="block text-xs font-bold text-brand-navy mb-1">Photo (optional)</label>
        <input type="file" name="attachment" id="attachment" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-gray-600">
        <p class="text-[11px] text-gray-400 mt-1">JPG, PNG or WebP, up to 2 MB.@if($record?->attachment_path) A photo is already attached; choosing a new one replaces it.@endif</p>
        @error('attachment')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
</div>
