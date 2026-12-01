<div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Service</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->service_type }}</p></div>
    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Preferred Schedule</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->preferred_date->format('F j, Y') }} · {{ $record->preferredTimeLabel() }}</p></div>
    @if($record->concern)<div class="md:col-span-2"><p class="text-[10px] font-bold text-gray-400 uppercase">Health Concern / Notes</p><p class="text-gray-700 text-sm mt-0.5 leading-relaxed">{!! nl2br(e($record->concern)) !!}</p></div>@endif
    @if($record->scheduled_date)
        <div class="md:col-span-2 p-3 rounded-xl bg-green-50 border border-green-100"><p class="text-[10px] font-bold text-green-700 uppercase">Confirmed Appointment</p><p class="font-bold text-green-900 text-sm mt-0.5">{{ $record->scheduled_date->format('l, F j, Y') }}@if($record->scheduled_time) at {{ \Illuminate\Support\Carbon::createFromFormat('H:i', $record->scheduled_time)->format('g:i A') }}@endif</p></div>
    @endif
</div>
