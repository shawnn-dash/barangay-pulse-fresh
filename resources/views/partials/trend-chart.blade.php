{{--
    Monthly bar chart, plain HTML/CSS (no chart library).
    Expects $trend: array of [label, month, total, by_type]. Optional $title.
--}}
@php
    $max = max(1, collect($trend)->max('total'));
    $sum = collect($trend)->sum('total');
@endphp
<div role="img" aria-label="{{ $title ?? 'Transactions per month' }}: {{ collect($trend)->map(fn ($m) => $m['month'].' '.$m['total'])->implode(', ') }}">
    @if ($sum === 0)
        <p class="text-sm text-gray-400 py-10 text-center">No transactions in the last {{ count($trend) }} months yet.</p>
    @else
        <div class="flex items-end gap-3 h-44">
            @foreach ($trend as $m)
                <div class="flex-1 h-full flex flex-col justify-end items-center gap-1 min-w-0"
                     title="{{ $m['month'] }}: {{ $m['total'] }} total (Services {{ $m['by_type']['service'] }}, Blotter {{ $m['by_type']['blotter'] }}, Health {{ $m['by_type']['health'] }}, Reports {{ $m['by_type']['report'] }})">
                    <span class="text-xs font-bold text-brand-navy">{{ $m['total'] }}</span>
                    <div class="w-full rounded-t-lg {{ $loop->last ? 'bg-brand-teal' : 'bg-brand-navy/70' }}"
                         style="height: {{ $m['total'] === 0 ? 2 : max(4, round($m['total'] / $max * 100)) }}%"></div>
                </div>
            @endforeach
        </div>
        <div class="flex gap-3 mt-2">
            @foreach ($trend as $m)
                <span class="flex-1 text-center text-[11px] font-semibold text-gray-400 uppercase">{{ $m['label'] }}</span>
            @endforeach
        </div>
    @endif
</div>
