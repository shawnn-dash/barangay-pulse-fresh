@extends('layouts.app')
@section('title', 'Edit ' . $title)
@section('header', 'Edit ' . $title)
@section('sub-header', 'Reference ' . $record->reference_no)

@section('content')
<div class="max-w-3xl">
    <a href="{{ route("resident.{$name}.show", $record->reference_no) }}" class="text-xs font-bold text-brand-teal">&larr; Back to details</a>
    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="bg-surface-card p-8 rounded-2xl border border-gray-100 shadow-sm mt-4" data-auth-form>
        @csrf
        @method('PUT')
        @include($formView)
        <div class="flex justify-end gap-3 pt-6 mt-6 border-t border-gray-100">
            <a href="{{ route("resident.{$name}.show", $record->reference_no) }}" class="px-6 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 font-bold text-xs text-gray-700 transition text-center">Cancel</a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-teal hover:bg-brand-tealHover font-bold text-xs text-white shadow-sm transition">Save Changes</button>
        </div>
    </form>
</div>
@include('auth.partials.form-scripts')
@endsection
