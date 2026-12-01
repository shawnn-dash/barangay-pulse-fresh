{{--
    Horizontal bars. Expects $items: array of label => number. Optional $colors: array of label => tailwind bg class.
--}}
@php
    $total = array_sum($items);
    $max = max(1, max($items ?: [0]));
@endphp
@if ($total === 0)
    <p class="text-sm text-gray-400 py-4 text-center">Nothing to show yet.</p>
@else
    <ul class="space-y-3">
        @foreach ($items as $label => $value)
            <li>
                <div class="flex justify-between text-xs mb-1">
                    <span class="font-semibold text-gray-600">{{ $label }}</span>
                    <span class="font-bold text-brand-navy">{{ $value }} <span class="font-normal text-gray-400">({{ round($value / $total * 100) }}%)</span></span>
                </div>
                <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-full rounded-full {{ ($colors ?? [])[$label] ?? 'bg-brand-teal' }}" style="width: {{ $value === 0 ? 0 : max(3, round($value / $max * 100)) }}%"></div>
                </div>
            </li>
        @endforeach
    </ul>
@endif
