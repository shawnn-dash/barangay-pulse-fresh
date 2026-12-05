{{-- Red number on a sidebar item. Needs: $section. $navBadges comes from the layout's view composer; the page redraws it live. --}}
@php $n = (int) ($navBadges[$section] ?? 0); @endphp
<span data-nav-badge="{{ $section }}" {{ $n < 1 ? 'hidden' : '' }} class="ml-auto shrink-0 bg-red-500 text-white text-[10px] font-bold rounded-full px-2 py-0.5" title="New updates">{{ $n > 99 ? '99+' : $n }}</span>
