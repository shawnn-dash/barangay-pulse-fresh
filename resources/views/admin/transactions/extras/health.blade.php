<div class="grid grid-cols-2 gap-3">
    <div>
        <label for="scheduled_date" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Appointment date</label>
        <input type="date" name="scheduled_date" id="scheduled_date" min="{{ now()->format('Y-m-d') }}" value="{{ old('scheduled_date', $record->scheduled_date?->format('Y-m-d') ?? $record->preferred_date->format('Y-m-d')) }}" class="w-full bg-gray-50 border border-gray-200 text-xs text-gray-700 rounded-xl p-3 outline-none">
        @error('scheduled_date')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="scheduled_time" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Time</label>
        <input type="time" name="scheduled_time" id="scheduled_time" value="{{ old('scheduled_time', $record->scheduled_time ?? ($record->preferred_time === 'afternoon' ? '13:00' : '09:00')) }}" class="w-full bg-gray-50 border border-gray-200 text-xs text-gray-700 rounded-xl p-3 outline-none">
        @error('scheduled_time')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
    </div>
</div>
<p class="text-[10px] text-gray-400 -mt-2">Date and time are required when approving or rescheduling.</p>
