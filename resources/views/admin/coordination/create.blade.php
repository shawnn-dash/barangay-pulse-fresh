@extends('layouts.admin')

@section('title', 'New Request')

@section('content')
<div class="max-w-3xl space-y-6">
    <a href="{{ route('admin.coordination.index') }}" class="text-xs font-bold text-brand-teal hover:underline">&larr; Inter-Barangay</a>

    <div>
        <h2 class="text-2xl font-extrabold text-brand-navy">New Request</h2>
        <p class="text-sm text-gray-500">Your request goes to the admins of the barangay you choose. Do not include residents' private details.</p>
    </div>

    @if ($barangays->isEmpty())
        <div class="bg-surface-card rounded-2xl border border-gray-100 p-10 text-center">
            <p class="font-bold text-brand-navy">There is no other active barangay to write to yet.</p>
        </div>
    @else
        <form method="POST" action="{{ route('admin.coordination.store') }}" class="bg-surface-card rounded-2xl border border-gray-100 shadow-sm p-6 space-y-5" onsubmit="var b=this.querySelector('[data-send]'); b.disabled=true; b.textContent='Sending…';">
            @csrf

            @if ($errors->any())
                <div class="p-3 rounded bg-red-50 text-red-700 text-sm" role="alert">Please fix the highlighted fields.</div>
            @endif

            <div>
                <label for="to_barangay_id" class="block text-sm font-bold text-brand-navy mb-1">To barangay</label>
                <select id="to_barangay_id" name="to_barangay_id" required class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-teal">
                    <option value="">Select a barangay</option>
                    @foreach ($barangays as $b)
                        <option value="{{ $b->id }}" @selected((int) old('to_barangay_id', $selected) === $b->id)>{{ $b->name }} ({{ $b->municipality }})</option>
                    @endforeach
                </select>
                @error('to_barangay_id')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="type" class="block text-sm font-bold text-brand-navy mb-1">Type of request</label>
                    <select id="type" name="type" required class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-teal">
                        @foreach (\App\Models\CoordinationRequest::TYPES as $key => $label)
                            <option value="{{ $key }}" @selected(old('type', 'information') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="priority" class="block text-sm font-bold text-brand-navy mb-1">Priority</label>
                    <select id="priority" name="priority" required class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-teal">
                        @foreach (\App\Models\CoordinationRequest::PRIORITIES as $key => $label)
                            <option value="{{ $key }}" @selected(old('priority', 'normal') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('priority')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="subject" class="block text-sm font-bold text-brand-navy mb-1">Subject</label>
                <input id="subject" name="subject" type="text" value="{{ old('subject') }}" maxlength="150" required placeholder="e.g. Borrow the water truck for Saturday"
                       class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-teal">
                @error('subject')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="body" class="block text-sm font-bold text-brand-navy mb-1">Details</label>
                <textarea id="body" name="body" rows="6" maxlength="3000" required placeholder="What do you need, when, and how can they reach you?"
                          class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-teal">{{ old('body') }}</textarea>
                @error('body')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="flex gap-3 justify-end">
                <a href="{{ route('admin.coordination.index') }}" class="px-5 py-2.5 text-sm font-bold text-gray-500 hover:text-gray-700">Cancel</a>
                <button data-send type="submit" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold text-sm px-6 py-2.5 rounded-xl shadow-sm transition disabled:opacity-60">Send request</button>
            </div>
        </form>
    @endif
</div>
@endsection
