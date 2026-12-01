<div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Type of Incident</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->incident_type }}</p></div>
    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Date &amp; Time of Incident</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->incident_date->format('F j, Y') }}@if($record->incident_time), {{ \Illuminate\Support\Carbon::createFromFormat('H:i', $record->incident_time)->format('g:i A') }}@endif</p></div>
    <div class="md:col-span-2"><p class="text-[10px] font-bold text-gray-400 uppercase">Location</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->location }}</p></div>
    <div class="md:col-span-2"><p class="text-[10px] font-bold text-gray-400 uppercase">What Happened</p><p class="text-gray-700 text-sm mt-0.5 leading-relaxed">{!! nl2br(e($record->description)) !!}</p></div>
    @if($record->respondent_name)<div><p class="text-[10px] font-bold text-gray-400 uppercase">Person Complained Of</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->respondent_name }}</p></div>@endif
    @if($record->respondent_address)<div><p class="text-[10px] font-bold text-gray-400 uppercase">Their Address</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->respondent_address }}</p></div>@endif
    @if($record->witnesses)<div class="md:col-span-2"><p class="text-[10px] font-bold text-gray-400 uppercase">Witnesses</p><p class="text-gray-700 text-sm mt-0.5">{!! nl2br(e($record->witnesses)) !!}</p></div>@endif
    @if($record->hearing_at)
        <div class="md:col-span-2 p-3 rounded-xl bg-blue-50 border border-blue-100"><p class="text-[10px] font-bold text-blue-700 uppercase">Hearing / Mediation Scheduled</p><p class="font-bold text-blue-900 text-sm mt-0.5">{{ $record->hearing_at->format('F j, Y \a\t g:i A') }}</p></div>
    @endif
    @if($audience === 'admin' && $record->internal_notes)
        <div class="md:col-span-2 p-3 rounded-xl bg-amber-50 border border-amber-100"><p class="text-[10px] font-bold text-amber-700 uppercase">Private notes (not visible to the resident)</p><p class="text-amber-900 text-sm mt-0.5">{!! nl2br(e($record->internal_notes)) !!}</p></div>
    @endif
</div>
