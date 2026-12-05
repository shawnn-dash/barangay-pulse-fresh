<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Support\Str;

use App\Support\Notifier;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Barangay;
use App\Models\CoordinationMessage;
use App\Models\CoordinationRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Inter-Barangay coordination desk.
 *
 * Security model: a barangay can only ever see, answer or change requests it SENT or RECEIVED.
 * Everything is looked up through `involving(<my barangay>)`, so another barangay's request is a
 * plain 404. The sender barangay always comes from the signed-in admin, never from the form.
 */
class CoordinationController extends Controller
{
    private function myBarangayId(Request $request): int
    {
        return (int) $request->user()->barangay_id;
    }

    private function findMine(Request $request, int $id): CoordinationRequest
    {
        return CoordinationRequest::query()->involving($this->myBarangayId($request))
            ->with(['fromBarangay', 'toBarangay', 'creator:id,name,avatar_path', 'responder:id,name'])
            ->findOrFail($id);
    }

    public function index(Request $request): View
    {
        $me = $this->myBarangayId($request);
        $tab = $request->query('tab') === 'outgoing' ? 'outgoing' : 'incoming';
        $filter = (string) $request->query('status', 'open');
        $filter = in_array($filter, [...CoordinationRequest::STATUSES, 'open', 'all'], true) ? $filter : 'open';

        $query = CoordinationRequest::query()->with(['fromBarangay:id,name', 'toBarangay:id,name'])
            ->where($tab === 'incoming' ? 'to_barangay_id' : 'from_barangay_id', $me);

        match ($filter) {
            'all' => null,
            'open' => $query->whereIn('status', CoordinationRequest::OPEN),
            default => $query->where('status', $filter),
        };

        $requests = $query->orderByRaw("case when last_message_barangay_id = ? then 1 else 0 end", [$me])
            ->orderByDesc('last_message_at')->orderByDesc('id')->paginate(10)->withQueryString();

        $mine = fn () => CoordinationRequest::query()->involving($me);

        return view('admin.inter-barangay', [
            'requests' => $requests,
            'tab' => $tab,
            'filter' => $filter,
            'me' => $me,
            'waiting' => [
                'incoming' => CoordinationRequest::query()->needingReply($me)->where('to_barangay_id', $me)->count(),
                'outgoing' => CoordinationRequest::query()->needingReply($me)->where('from_barangay_id', $me)->count(),
            ],
            'stats' => [
                'sent' => CoordinationRequest::where('from_barangay_id', $me)->count(),
                'received' => CoordinationRequest::where('to_barangay_id', $me)->count(),
                'open' => $mine()->whereIn('status', CoordinationRequest::OPEN)->count(),
                'completed' => $mine()->where('status', 'completed')->count(),
            ],
            'partners' => Barangay::query()->active()->where('id', '!=', $me)->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $me = $this->myBarangayId($request);
        $to = $request->query('to');

        return view('admin.coordination.create', [
            'barangays' => Barangay::query()->active()->where('id', '!=', $me)->orderBy('name')->get(['id', 'name', 'municipality']),
            'selected' => is_numeric($to) ? (int) $to : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $me = $this->myBarangayId($request);

        $data = $request->validate([
            'to_barangay_id' => ['required', 'integer', Rule::exists('barangays', 'id')->where('status', Barangay::STATUS_ACTIVE), Rule::notIn([$me])],
            'type' => ['required', Rule::in(array_keys(CoordinationRequest::TYPES))],
            'priority' => ['required', Rule::in(array_keys(CoordinationRequest::PRIORITIES))],
            'subject' => ['required', 'string', 'min:4', 'max:150'],
            'body' => ['required', 'string', 'min:10', 'max:3000'],
        ], [
            'to_barangay_id.required' => 'Choose the barangay you are writing to.',
            'to_barangay_id.exists' => 'That barangay is not available.',
            'to_barangay_id.not_in' => 'You cannot send a request to your own barangay.',
            'subject.min' => 'Give the request a short subject (at least 4 characters).',
            'body.min' => 'Please describe what you need (at least 10 characters).',
        ]);

        $coordination = DB::transaction(function () use ($request, $data, $me) {
            $coordination = new CoordinationRequest(['type' => $data['type'], 'priority' => $data['priority'], 'subject' => trim($data['subject']), 'body' => trim($data['body'])]);
            $coordination->forceFill([
                'reference_no' => CoordinationRequest::newReference(),
                'from_barangay_id' => $me,                       // always the sender's own barangay
                'to_barangay_id' => (int) $data['to_barangay_id'],
                'created_by' => $request->user()->id,
                'status' => 'pending',
                'last_message_barangay_id' => $me,
                'last_message_at' => now(),
            ])->save();

            return $coordination;
        });

        ActivityLog::record('coordination.sent', "Sent request {$coordination->reference_no} to {$coordination->toBarangay->name}: {$coordination->subject}", $coordination, $me);

        Notifier::send(
            Notifier::adminsOf((int) $data['to_barangay_id']), 'inter-barangay',
            'New request from '.$request->user()->barangay->name, $coordination->subject,
            route('admin.coordination.show', $coordination->id, false), (int) $data['to_barangay_id'],
        );

        return redirect()->route('admin.coordination.show', $coordination->id)->with('status', 'Request sent to '.$coordination->toBarangay->name.'.');
    }

    public function show(Request $request, int $id): View
    {
        $me = $this->myBarangayId($request);
        $coordination = $this->findMine($request, $id);
        $coordination->load(['messages.author:id,name,avatar_path', 'messages.barangay:id,name']);

        return view('admin.coordination.show', [
            'req' => $coordination,
            'me' => $me,
            'counterpart' => $coordination->counterpart($me),
            'can' => collect(array_keys(CoordinationRequest::ACTIONS))->mapWithKeys(fn ($a) => [$a => $coordination->allows($a, $me)])->all(),
            'canMessage' => $coordination->acceptsMessages(),
        ]);
    }

    public function message(Request $request, int $id): RedirectResponse
    {
        $me = $this->myBarangayId($request);
        $coordination = $this->findMine($request, $id);

        if (! $coordination->acceptsMessages()) {
            return back()->with('warning', 'This conversation is closed, so no more messages can be added.');
        }

        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:2000']], ['body.required' => 'Write a message first.']);

        $this->addMessage($coordination, $request, trim($data['body']), false);

        $other = (int) ($coordination->from_barangay_id === $me ? $coordination->to_barangay_id : $coordination->from_barangay_id);
        Notifier::send(
            Notifier::adminsOf($other), 'inter-barangay',
            'New message from '.$request->user()->barangay->name, Str::limit(trim($data['body']), 120),
            route('admin.coordination.show', $coordination->id, false), $other,
        );

        return redirect()->route('admin.coordination.show', $coordination->id)->withFragment('latest')->with('status', 'Message sent.');
    }

    public function transition(Request $request, int $id, string $action): RedirectResponse
    {
        $me = $this->myBarangayId($request);
        $coordination = $this->findMine($request, $id);

        abort_unless($coordination->allows($action, $me), 403);

        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        [, , $newStatus, $verb] = CoordinationRequest::ACTIONS[$action];

        DB::transaction(function () use ($request, $coordination, $action, $newStatus, $verb, $data) {
            $coordination->status = $newStatus;
            if (in_array($action, ['accept', 'decline'], true)) {
                $coordination->responded_by = $request->user()->id;
                $coordination->responded_at = now();
            }
            if (! in_array($newStatus, CoordinationRequest::OPEN, true)) {
                $coordination->closed_at = now();
            }
            $coordination->save();

            $this->addMessage($coordination, $request, $request->user()->name.' ('.$request->user()->barangay->name.') '.$verb.'.', true);

            if (filled($data['note'] ?? null)) {
                $this->addMessage($coordination, $request, trim($data['note']), false);
            }
        });

        ActivityLog::record('coordination.'.$action, ucfirst($verb)." {$coordination->reference_no} ({$coordination->subject}).", $coordination, $me);

        $other = (int) ($coordination->from_barangay_id === $me ? $coordination->to_barangay_id : $coordination->from_barangay_id);
        Notifier::send(
            Notifier::adminsOf($other), 'inter-barangay',
            $request->user()->barangay->name.' '.$verb, $coordination->reference_no.' - '.$coordination->subject,
            route('admin.coordination.show', $coordination->id, false), $other,
        );

        return redirect()->route('admin.coordination.show', $coordination->id)->with('status', 'Request '.$newStatus.'.');
    }

    private function addMessage(CoordinationRequest $coordination, Request $request, string $body, bool $system): void
    {
        $message = new CoordinationMessage(['body' => $body]);
        $message->forceFill([
            'coordination_request_id' => $coordination->id,
            'user_id' => $request->user()->id,
            'barangay_id' => $request->user()->barangay_id,
            'is_system' => $system,
        ])->save();

        // A system line (status change) hands the turn to the other barangay as well.
        $coordination->forceFill(['last_message_barangay_id' => $request->user()->barangay_id, 'last_message_at' => now()])->save();
    }
}
