@php $config = \App\Support\ServiceCatalog::get($record->service_type) ?? []; @endphp
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Service</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->serviceLabel() }}</p></div>
    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Purpose</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->purpose }}</p></div>
    @if($config['copies'] ?? false)
        <div><p class="text-[10px] font-bold text-gray-400 uppercase">Copies</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->copies }}</p></div>
    @endif
    @if($record->household_members)
        <div><p class="text-[10px] font-bold text-gray-400 uppercase">Household Members</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->household_members }}</p></div>
    @endif
    @if($record->monthly_income !== null)
        <div><p class="text-[10px] font-bold text-gray-400 uppercase">Monthly Household Income</p><p class="font-bold text-brand-navy text-sm mt-0.5">₱{{ number_format((float) $record->monthly_income, 2) }}</p></div>
    @endif
    @if($record->details)
        <div class="md:col-span-2"><p class="text-[10px] font-bold text-gray-400 uppercase">{{ $config['details_label'] ?? 'Details' }}</p><p class="text-gray-700 text-sm mt-0.5 leading-relaxed">{!! nl2br(e($record->details)) !!}</p></div>
    @endif
</div>
