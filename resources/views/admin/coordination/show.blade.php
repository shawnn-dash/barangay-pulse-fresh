@extends('layouts.admin')

@section('title', $req->subject)

@section('content')
@php $iAmSender = $req->isSender($me); @endphp
<div class="space-y-6">
    <a href="{{ route('admin.coordination.index', ['tab' => $iAmSender ? 'outgoing' : 'incoming', 'status' => 'all']) }}" class="text-xs font-bold text-brand-teal hover:underline">&larr; Inter-Barangay</a>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">

            <!-- Request -->
            <div class="bg-surface-card rounded-2xl border border-gray-100 shadow-sm p-6">
                <div class="flex items-start justify-between gap-4">
                    @if($req->creator)@include('partials.avatar', ['user' => $req->creator, 'class' => 'w-11 h-11 font-bold shrink-0'])@endif
                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">{{ $req->reference_no }} · {{ \App\Models\CoordinationRequest::TYPES[$req->type] ?? $req->type }}</p>
                        <h2 class="text-xl font-extrabold text-brand-navy mt-1">{{ $req->subject }}</h2>
                        <p class="text-xs text-gray-500 mt-1">
                            {{ $iAmSender ? 'Sent to' : 'Received from' }}
                            <a href="{{ route('admin.network.show', $counterpart->id) }}" class="font-bold text-brand-teal hover:underline">{{ $counterpart->name }}</a>
                            · {{ $req->created_at->format('M j, Y g:i A') }} · by {{ $req->creator?->name }} ({{ $req->fromBarangay->name }})
                        </p>
                    </div>
                    <div class="flex flex-col items-end gap-1.5 shrink-0">
                        @include('admin.coordination._status', ['status' => $req->status])
                        @if ($req->priority === 'urgent')<span class="text-[10px] font-bold bg-red-100 text-red-700 px-2 py-0.5 rounded-full uppercase">Urgent</span>@endif
                    </div>
                </div>
                <div class="mt-5 text-sm text-gray-700 leading-relaxed whitespace-pre-line break-words">{{ $req->body }}</div>
            </div>

            <!-- Conversation -->
            <div class="bg-surface-card rounded-2xl border border-gray-100 shadow-sm p-6">
                <h3 class="font-bold text-brand-navy mb-4">Conversation</h3>
                <div class="space-y-4">
                    @forelse ($req->messages as $m)
                        @if ($m->is_system)
                            <p class="text-center text-[11px] text-gray-400"><span class="bg-gray-100 rounded-full px-3 py-1">{{ $m->body }} · {{ $m->created_at->format('M j, g:i A') }}</span></p>
                        @else
                            @php $mine = $m->barangay_id === $me; @endphp
                            <div class="flex items-end gap-2 {{ $mine ? 'justify-end flex-row-reverse' : 'justify-start' }}">
                                @if($m->author)@include('partials.avatar', ['user' => $m->author, 'class' => 'w-8 h-8 text-xs font-bold shrink-0'])@endif
                                <div class="max-w-[85%] rounded-2xl px-4 py-3 {{ $mine ? 'bg-brand-teal text-white rounded-br-sm' : 'bg-gray-100 text-gray-800 rounded-bl-sm' }}">
                                    <p class="text-sm whitespace-pre-line break-words">{{ $m->body }}</p>
                                    <p class="text-[10px] mt-1.5 {{ $mine ? 'text-teal-100' : 'text-gray-400' }}">{{ $m->author?->name }} · {{ $m->barangay?->name }} · {{ $m->created_at->format('M j, g:i A') }}</p>
                                </div>
                            </div>
                        @endif
                    @empty
                        <p class="text-sm text-gray-400 text-center py-4">No replies yet.</p>
                    @endforelse
                    <span id="latest"></span>
                </div>

                @if ($canMessage)
                    <form method="POST" action="{{ route('admin.coordination.message', $req->id) }}" class="mt-6 border-t border-gray-100 pt-5"
                          onsubmit="var b=this.querySelector('[data-send]'); b.disabled=true; b.textContent='Sending…';">
                        @csrf
                        <label for="body" class="block text-sm font-bold text-brand-navy mb-1">Write a reply</label>
                        <textarea id="body" name="body" rows="3" maxlength="2000" required class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-teal">{{ old('body') }}</textarea>
                        @error('body')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        <div class="flex justify-end mt-3"><button data-send class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold text-sm px-5 py-2 rounded-xl disabled:opacity-60">Send reply</button></div>
                    </form>
                @else
                    <p class="mt-6 border-t border-gray-100 pt-5 text-sm text-gray-400 text-center">
                        {{ $req->isOpen() ? 'One of the barangays is no longer active, so this conversation is read-only.' : 'This request is '.$req->status.', so the conversation is closed.' }}
                    </p>
                @endif
            </div>
        </div>

        <!-- Side -->
        <div class="space-y-6">
            @if ($req->needsReplyFrom($me))
                <div class="bg-red-50 border border-red-200 rounded-2xl p-5">
                    <p class="text-sm font-bold text-red-800">{{ $req->status === 'pending' && ! $iAmSender ? 'This request is waiting for your decision.' : 'The last word was theirs. A reply is due.' }}</p>
                </div>
            @endif

            @if (collect($can)->contains(true))
                <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
                    <h3 class="font-bold text-brand-navy mb-4">Actions</h3>
                    <form method="POST" id="action-form" class="space-y-3">
                        @csrf
                        <label for="note" class="block text-xs font-bold text-gray-500">Optional note (sent with the action)</label>
                        <textarea id="note" name="note" rows="2" maxlength="500" class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-teal"></textarea>
                        @error('note')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        <div class="grid grid-cols-2 gap-2">
                            @foreach ([
                                'accept' => ['Accept', 'bg-brand-teal hover:bg-brand-tealHover text-white'],
                                'decline' => ['Decline', 'bg-red-600 hover:bg-red-700 text-white'],
                                'complete' => ['Mark completed', 'bg-brand-navy hover:opacity-90 text-white'],
                                'cancel' => ['Cancel request', 'bg-gray-100 hover:bg-gray-200 text-gray-700'],
                            ] as $action => [$label, $classes])
                                @if ($can[$action])
                                    <button type="submit" formaction="{{ route('admin.coordination.transition', [$req->id, $action]) }}"
                                            @if (in_array($action, ['decline', 'cancel'])) onclick="return confirm('{{ $action === 'decline' ? 'Decline this request?' : 'Cancel this request?' }}')" @endif
                                            class="{{ $classes }} font-bold text-xs py-2.5 rounded-xl transition col-span-2 sm:col-span-1">{{ $label }}</button>
                                @endif
                            @endforeach
                        </div>
                    </form>
                </div>
            @endif

            <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
                <h3 class="font-bold text-brand-navy mb-4">Details</h3>
                <dl class="space-y-3 text-sm">
                    <div><dt class="text-[10px] font-bold text-gray-400 uppercase">From</dt><dd class="text-gray-700">{{ $req->fromBarangay->name }}</dd></div>
                    <div><dt class="text-[10px] font-bold text-gray-400 uppercase">To</dt><dd class="text-gray-700">{{ $req->toBarangay->name }}</dd></div>
                    <div><dt class="text-[10px] font-bold text-gray-400 uppercase">Status</dt><dd class="text-gray-700">{{ ucfirst($req->status) }}@if ($req->responder) · by {{ $req->responder->name }}@endif</dd></div>
                    @if ($req->responded_at)<div><dt class="text-[10px] font-bold text-gray-400 uppercase">Responded</dt><dd class="text-gray-700">{{ $req->responded_at->format('M j, Y g:i A') }}</dd></div>@endif
                    @if ($req->closed_at)<div><dt class="text-[10px] font-bold text-gray-400 uppercase">Closed</dt><dd class="text-gray-700">{{ $req->closed_at->format('M j, Y g:i A') }}</dd></div>@endif
                </dl>
                <a href="{{ route('admin.network.show', $counterpart->id) }}" class="block text-center mt-5 bg-gray-100 hover:bg-gray-200 text-brand-navy font-bold text-xs py-2.5 rounded-xl transition">View {{ $counterpart->name }}</a>
            </div>
        </div>
    </div>
</div>
@endsection
