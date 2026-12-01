{{-- Status history. Needs $record (with statusHistory.actor loaded) and $audience ('resident' | 'admin'). --}}
<div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
    <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider mb-4">Status History</h3>
    <ol class="space-y-4">
        @forelse($record->statusHistory as $entry)
            @php
                $who = $entry->actor
                    ? (($audience === 'resident' && ! $entry->actor->isResidentArea()) ? 'Barangay staff' : $entry->actor->name)
                    : 'System';
            @endphp
            <li class="flex gap-3">
                <span class="mt-1.5 w-2.5 h-2.5 rounded-full bg-brand-teal shrink-0"></span>
                <div class="text-xs">
                    <p class="font-bold text-brand-navy">
                        {{ ucwords(str_replace('_', ' ', $entry->to_status)) }}
                        @if($entry->from_status === $entry->to_status)<span class="font-normal text-gray-400">(update)</span>@endif
                    </p>
                    @if($entry->remarks)<p class="text-gray-600 mt-0.5">{{ $entry->remarks }}</p>@endif
                    <p class="text-[10px] text-gray-400 mt-0.5">{{ $who }} · {{ $entry->created_at->format('M j, Y g:i A') }}</p>
                </div>
            </li>
        @empty
            <li class="text-xs text-gray-400">No history yet.</li>
        @endforelse
    </ol>
</div>
