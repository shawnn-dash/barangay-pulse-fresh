@extends('layouts.admin')
@section('title', $title)

@section('content')
@php $next = $record->nextStatuses(); @endphp
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / {{ $title }} / {{ $record->reference_no }}</div>
        <h2 class="text-2xl font-extrabold text-brand-navy">{{ $record->reference_no }}</h2>
    </div>
    <a href="{{ route("admin.{$name}.index") }}" class="bg-surface-card border border-gray-200 hover:bg-gray-50 text-brand-navy font-bold px-4 py-2 rounded-xl text-xs transition">&larr; Back to list</a>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-100">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-full bg-brand-teal text-white flex items-center justify-center font-bold">{{ $record->user->initial() }}</div>
                    <div>
                        <p class="font-bold text-brand-navy text-sm">{{ $record->user->name }}</p>
                        <p class="text-[11px] text-gray-400">{{ $record->user->phone ?: 'No phone' }} · {{ $record->user->email }}@if($record->user->purok) · {{ $record->user->purok }}@endif</p>
                        <a href="{{ route('admin.residents.show', $record->user_id) }}" class="text-[11px] font-bold text-brand-teal">View resident record</a>
                    </div>
                </div>
                <div class="text-right">
                    @include('transactions._badge', ['status' => $record->status])
                    <p class="text-[10px] text-gray-400 mt-1">Submitted {{ $record->created_at->format('M j, Y g:i A') }}</p>
                </div>
            </div>

            @include($detailsView, ['record' => $record, 'audience' => 'admin'])

            @if($record->admin_remarks)
                <div class="p-4 rounded-xl bg-teal-50 border border-teal-100 text-xs">
                    <p class="text-[10px] font-bold text-brand-teal uppercase mb-1">Latest remarks sent to the resident</p>
                    <p class="text-gray-700">{!! nl2br(e($record->admin_remarks)) !!}</p>
                </div>
            @endif
        </div>

        @include('transactions._timeline', ['record' => $record, 'audience' => 'admin'])
    </div>

    <div>
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-4">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Process</h3>
            @if($next)
                <form method="POST" action="{{ route("admin.{$name}.status", $record->id) }}" class="space-y-4" data-auth-form>
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="status" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Change status to</label>
                        <select name="status" id="status" required class="w-full bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl p-3 outline-none">
                            @foreach($next as $s)<option value="{{ $s }}" @selected(old('status') === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>@endforeach
                        </select>
                        @error('status')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="remarks" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Remarks for the resident</label>
                        <textarea name="remarks" id="remarks" rows="3" maxlength="1000" class="w-full bg-gray-50 border border-gray-200 text-xs text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal">{{ old('remarks') }}</textarea>
                        <p class="text-[10px] text-gray-400 mt-1">Required when rejecting, dismissing or resolving.</p>
                        @error('remarks')<p class="text-xs text-red-700 mt-1">{{ $message }}</p>@enderror
                    </div>
                    @if($extrasView)@include($extrasView, ['record' => $record])@endif
                    <button type="submit" class="w-full bg-brand-teal hover:bg-brand-tealHover text-white font-bold py-2.5 rounded-xl text-xs shadow-sm transition">Update Status</button>
                </form>
            @else
                <p class="text-xs text-gray-500">This is a final status ({{ $record->statusLabel() }}), so nothing more can be changed.</p>
            @endif
        </div>
    </div>
</div>
@include('auth.partials.form-scripts')
@endsection
