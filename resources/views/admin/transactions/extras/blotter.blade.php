<div>
    <label for="hearing_at" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Hearing / mediation date and time</label>
    <input type="datetime-local" name="hearing_at" id="hearing_at" value="{{ old('hearing_at', $record->hearing_at?->format('Y-m-d\TH:i')) }}" class="w-full bg-gray-50 border border-gray-200 text-xs text-gray-700 rounded-xl p-3 outline-none">
    <p class="text-[10px] text-gray-400 mt-1">Required when scheduling a hearing.</p>
    @error('hearing_at')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
</div>
<div>
    <label for="internal_notes" class="block text-[10px] font-bold text-amber-600 uppercase tracking-wider mb-1">Private notes (never shown to the resident)</label>
    <textarea name="internal_notes" id="internal_notes" rows="3" maxlength="2000" class="w-full bg-amber-50 border border-amber-200 text-xs text-gray-700 rounded-xl p-3 outline-none">{{ old('internal_notes', $record->internal_notes) }}</textarea>
    @error('internal_notes')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
</div>
