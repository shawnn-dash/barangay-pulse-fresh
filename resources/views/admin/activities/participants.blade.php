@extends('layouts.admin')
@section('title', 'Participants')

@section('content')
@php $total = $counts->sum(); $canRecord = $activity->hasStarted() && ! $activity->isCancelled(); @endphp
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Activities &amp; Events / Participants</div>
        <h2 class="text-2xl font-extrabold text-brand-navy">{{ $activity->title }}</h2>
        <p class="text-xs text-gray-500 mt-0.5">{{ $activity->starts_at->format('l, F j, Y g:i A') }} · {{ $activity->venue }}</p>
    </div>
    <a href="{{ route('admin.activities.index') }}" class="bg-surface-card border border-gray-200 hover:bg-gray-50 text-brand-navy font-bold px-4 py-2 rounded-xl text-xs transition">&larr; Back to events</a>
</div>

@if($activity->isCancelled())
    <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm"><strong>Cancelled:</strong> {{ $activity->cancellation_reason }}</div>
@elseif(! $activity->hasStarted())
    <div class="mb-6 p-4 rounded-xl bg-blue-50 border border-blue-100 text-blue-800 text-xs">Attendance can be recorded once the event has started.</div>
@endif

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 space-y-4">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.activities.participants', $activity->id) }}" class="px-4 py-1.5 rounded-full text-xs font-bold {{ $status === '' ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">All ({{ $total }})</a>
            @foreach(\App\Models\ActivityRegistration::STATUSES as $s)
                <a href="{{ route('admin.activities.participants', [$activity->id, 'status' => $s]) }}" class="px-4 py-1.5 rounded-full text-xs font-bold {{ $status === $s ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">{{ ucfirst($s) }} ({{ $counts[$s] ?? 0 }})</a>
            @endforeach
        </div>

        <div class="bg-surface-card rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 text-[10px] font-bold text-gray-400 uppercase tracking-wider bg-gray-50">
                            <th class="px-6 py-3">Resident</th><th class="px-6 py-3">Reference</th><th class="px-6 py-3">Registered</th><th class="px-6 py-3">Status</th><th class="px-6 py-3 text-right">Attendance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 text-xs">
                        @forelse($registrations as $r)
                            <tr>
                                <td class="px-6 py-4"><div class="flex items-center gap-3">@include('partials.avatar', ['user' => $r->user, 'class' => 'w-8 h-8 text-xs font-bold shrink-0'])<div><p class="font-bold text-brand-navy">{{ $r->user->name }}</p><p class="text-[10px] text-gray-400">{{ $r->user->phone ?: 'No phone' }}@if($r->user->purok) · {{ $r->user->purok }}@endif @if($r->user->isYouth()) · Youth / SK @endif</p></div></div></td>
                                <td class="px-6 py-4 text-gray-600">{{ $r->reference_no }}</td>
                                <td class="px-6 py-4 text-gray-500 whitespace-nowrap">{{ $r->created_at->format('M j, g:i A') }}</td>
                                <td class="px-6 py-4">@include('transactions._badge', ['status' => $r->status])</td>
                                <td class="px-6 py-4">
                                    @if($canRecord && $r->status !== 'cancelled')
                                        <div class="flex justify-end gap-2">
                                            @foreach(['attended' => 'Present', 'absent' => 'Absent', 'registered' => 'Reset'] as $value => $label)
                                                @if($r->status !== $value)
                                                    <form method="POST" action="{{ route('admin.activities.attendance', [$activity->id, $r->id]) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $value }}"><button type="submit" class="px-3 py-1 rounded-lg text-[11px] font-bold {{ $value === 'attended' ? 'bg-green-50 text-green-700' : ($value === 'absent' ? 'bg-red-50 text-red-700' : 'bg-gray-100 text-gray-600') }}">{{ $label }}</button></form>
                                                @endif
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-right text-gray-300">—</p>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-gray-400">Nobody has registered yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-100">{{ $registrations->links() }}</div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-2 text-xs">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider mb-2">Summary</h3>
            <p class="flex justify-between"><span class="text-gray-500">Places taken</span><span class="font-bold text-brand-navy">{{ $activity->takenCount() }}@if($activity->capacity) / {{ $activity->capacity }}@endif</span></p>
            <p class="flex justify-between"><span class="text-gray-500">Attended</span><span class="font-bold text-green-700">{{ $counts['attended'] ?? 0 }}</span></p>
            <p class="flex justify-between"><span class="text-gray-500">Absent</span><span class="font-bold text-red-600">{{ $counts['absent'] ?? 0 }}</span></p>
            <p class="flex justify-between"><span class="text-gray-500">Cancelled by residents</span><span class="font-bold text-gray-600">{{ $counts['cancelled'] ?? 0 }}</span></p>
        </div>

        @unless($activity->isCancelled())
            <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3">
                <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Cancel this event</h3>
                <p class="text-[11px] text-gray-500">Residents will see the reason. Registrations are kept for your records.</p>
                <form method="POST" action="{{ route('admin.activities.cancel', $activity->id) }}" class="space-y-2" onsubmit="return confirm('Cancel this event? This cannot be undone.')">
                    @csrf
                    <textarea name="reason" rows="3" maxlength="255" required placeholder="Why is it cancelled?" class="w-full bg-gray-50 border border-gray-200 text-xs text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal">{{ old('reason') }}</textarea>
                    @error('reason')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
                    <button type="submit" class="w-full border border-red-200 text-red-600 hover:bg-red-50 font-bold py-2 rounded-xl text-xs transition">Cancel Event</button>
                </form>
            </div>
        @endunless
    </div>
</div>
@endsection
