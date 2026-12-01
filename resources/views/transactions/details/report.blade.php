@php
    $attachmentUrl = $record->attachment_path
        ? ($audience === 'admin' ? route('admin.reports.attachment', $record->id) : route('resident.reports.attachment', $record->reference_no))
        : null;
@endphp
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Category</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->category }}</p></div>
    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Location</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->location }}</p></div>
    <div class="md:col-span-2"><p class="text-[10px] font-bold text-gray-400 uppercase">Title</p><p class="font-bold text-brand-navy text-sm mt-0.5">{{ $record->title }}</p></div>
    <div class="md:col-span-2"><p class="text-[10px] font-bold text-gray-400 uppercase">Description</p><p class="text-gray-700 text-sm mt-0.5 leading-relaxed">{!! nl2br(e($record->description)) !!}</p></div>
    @if($attachmentUrl)
        <div class="md:col-span-2"><p class="text-[10px] font-bold text-gray-400 uppercase mb-1">Attached Photo</p><img src="{{ $attachmentUrl }}" alt="Photo attached to this report" class="max-h-72 rounded-xl border border-gray-100"></div>
    @endif
</div>
