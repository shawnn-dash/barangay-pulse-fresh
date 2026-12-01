@extends('layouts.app')
@section('title', $title)
@section('header', $title)
@section('sub-header', 'Reference ' . $record->reference_no)

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-100">
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase">Reference Number</p>
                    <p class="font-extrabold text-brand-navy text-lg select-all">{{ $record->reference_no }}</p>
                    <p class="text-[11px] text-gray-400">Submitted {{ $record->created_at->format('F j, Y g:i A') }}</p>
                </div>
                @include('transactions._badge', ['status' => $record->status])
            </div>

            @include($detailsView, ['record' => $record, 'audience' => 'resident'])

            @if($record->admin_remarks)
                <div class="p-4 rounded-xl bg-teal-50 border border-teal-100 text-xs">
                    <p class="text-[10px] font-bold text-brand-teal uppercase mb-1">Message from your barangay</p>
                    <p class="text-gray-700 leading-relaxed">{!! nl2br(e($record->admin_remarks)) !!}</p>
                </div>
            @endif
        </div>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('resident.transactions') }}" class="bg-surface-card border border-gray-200 hover:bg-gray-50 text-brand-navy font-bold px-4 py-2 rounded-xl text-xs transition">&larr; My Transactions</a>
            @if($record->isEditable())
                <a href="{{ route("resident.{$name}.edit", $record->reference_no) }}" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-4 py-2 rounded-xl text-xs shadow-sm transition">Edit</a>
            @endif
            @if($record->isCancellable())
                <form method="POST" action="{{ route("resident.{$name}.cancel", $record->reference_no) }}" onsubmit="return confirm('Cancel this? It will stay in your history but will no longer be processed.')">
                    @csrf
                    <button type="submit" class="border border-red-200 text-red-600 hover:bg-red-50 font-bold px-4 py-2 rounded-xl text-xs transition">Cancel Request</button>
                </form>
            @endif
        </div>
    </div>

    <div>
        @include('transactions._timeline', ['record' => $record, 'audience' => 'resident'])
    </div>
</div>
@endsection
