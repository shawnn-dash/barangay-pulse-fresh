@extends('layouts.admin')

@section('title', $barangay->name)

@section('content')
<div class="space-y-6">
    <a href="{{ route('admin.network.index') }}" class="text-xs font-bold text-brand-teal hover:underline">&larr; Barangay Network</a>

    <!-- Banner -->
    <div class="bg-brand-navy p-8 rounded-2xl text-white shadow-sm relative overflow-hidden flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="absolute -right-12 -bottom-12 w-48 h-48 bg-brand-teal rounded-full filter blur-3xl opacity-20"></div>
        <div class="relative z-10">
            <span class="bg-brand-teal text-white text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-wider">{{ $isOwn ? 'Your barangay: this is how others see you' : 'Public profile' }}</span>
            <h2 class="text-2xl font-extrabold mt-3">{{ $barangay->name }}</h2>
            <p class="text-xs text-gray-300 mt-1">{{ $barangay->municipality }}, {{ $barangay->province }}</p>
        </div>
        @unless ($isOwn)
            <a href="{{ route('admin.coordination.create', ['to' => $barangay->id]) }}" class="relative z-10 bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-5 py-2.5 rounded-xl text-sm transition shrink-0">Send a request</a>
        @endunless
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">

            <div class="grid grid-cols-3 gap-4">
                @foreach ([['Residents', $stats['residents']], ['Ongoing projects', $stats['ongoing_projects']], ['Upcoming events', $stats['upcoming_events']]] as [$label, $value])
                    <div class="bg-surface-card p-5 rounded-2xl border border-gray-100 shadow-sm">
                        <p class="text-3xl font-black text-brand-navy">{{ number_format($value) }}</p>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mt-1">{{ $label }}</p>
                    </div>
                @endforeach
            </div>

            <!-- Announcements -->
            <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
                <h3 class="font-bold text-brand-navy mb-4">Latest Announcements</h3>
                <div class="space-y-3">
                    @forelse ($announcements as $a)
                        <div class="p-4 bg-gray-50 rounded-xl border {{ $a->is_urgent ? 'border-red-200' : 'border-gray-100' }}">
                            <p class="text-[10px] font-bold uppercase tracking-wider {{ $a->is_urgent ? 'text-red-600' : 'text-gray-400' }}">{{ $a->is_urgent ? 'Urgent · ' : '' }}{{ $a->category }} · {{ $a->published_at?->format('M j, Y') }}</p>
                            <h4 class="font-bold text-brand-navy text-sm mt-1">{{ $a->title }}</h4>
                            <p class="text-xs text-gray-500 mt-1 leading-relaxed">{{ $a->excerpt(180) }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400">No public announcements yet.</p>
                    @endforelse
                </div>
            </div>

            <!-- Projects -->
            <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
                <h3 class="font-bold text-brand-navy mb-4">Infrastructure Projects</h3>
                <div class="space-y-4">
                    @forelse ($projects as $p)
                        <div>
                            <div class="flex justify-between text-sm">
                                <span class="font-bold text-brand-navy">{{ $p->title }}</span>
                                <span class="text-xs font-bold text-gray-400 uppercase">{{ ucfirst($p->phase) }} · {{ $p->progress }}%</span>
                            </div>
                            <div class="h-2 bg-gray-100 rounded-full mt-2 overflow-hidden"><div class="h-full bg-brand-teal rounded-full" style="width: {{ (int) $p->progress }}%"></div></div>
                            <p class="text-[11px] text-gray-400 mt-1">{{ $p->location }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400">No public projects yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <!-- Contact -->
            <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
                <h3 class="font-bold text-brand-navy mb-4">Contact</h3>
                <dl class="space-y-3 text-sm">
                    <div><dt class="text-[10px] font-bold text-gray-400 uppercase">Address</dt><dd class="text-gray-700">{{ $barangay->address ?: 'Not provided' }}</dd></div>
                    <div><dt class="text-[10px] font-bold text-gray-400 uppercase">Phone</dt><dd class="text-gray-700">{{ $barangay->contact_number ?: 'Not provided' }}</dd></div>
                    <div><dt class="text-[10px] font-bold text-gray-400 uppercase">Email</dt><dd class="text-gray-700 break-all">{{ $barangay->contact_email ?: 'Not provided' }}</dd></div>
                    <div><dt class="text-[10px] font-bold text-gray-400 uppercase">Barangay admins</dt><dd class="text-gray-700">{{ $contacts->isEmpty() ? 'None assigned' : $contacts->implode(', ') }}</dd></div>
                </dl>
            </div>

            <!-- Events -->
            <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
                <h3 class="font-bold text-brand-navy mb-4">Upcoming Events</h3>
                <div class="space-y-3">
                    @forelse ($events as $e)
                        <div class="flex gap-3">
                            <div class="w-12 shrink-0 text-center bg-teal-50 text-teal-700 rounded-xl py-1.5">
                                <p class="text-[10px] font-bold uppercase">{{ $e->starts_at->format('M') }}</p>
                                <p class="text-lg font-black leading-none">{{ $e->starts_at->format('j') }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-brand-navy truncate">{{ $e->title }}</p>
                                <p class="text-xs text-gray-500">{{ $e->starts_at->format('g:i A') }} · {{ $e->venue }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400">No upcoming public events.</p>
                    @endforelse
                </div>
            </div>

            @unless ($isOwn)
                <!-- Conversations with them -->
                <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
                    <h3 class="font-bold text-brand-navy mb-4">Your Conversations</h3>
                    <div class="space-y-3">
                        @forelse ($conversations as $c)
                            <a href="{{ route('admin.coordination.show', $c->id) }}" class="block p-3 bg-gray-50 rounded-xl border border-gray-100 hover:bg-gray-100 transition">
                                <p class="text-xs font-bold text-brand-navy truncate">{{ $c->subject }}</p>
                                <p class="text-[10px] text-gray-400 mt-0.5 flex items-center gap-2">@include('admin.coordination._status', ['status' => $c->status]) {{ $c->last_message_at?->diffForHumans() }}</p>
                            </a>
                        @empty
                            <p class="text-sm text-gray-400">No requests between your barangays yet.</p>
                        @endforelse
                    </div>
                </div>
            @endunless
        </div>
    </div>
</div>
@endsection
