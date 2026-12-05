<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\CoordinationMessage;
use App\Models\CoordinationRequest;
use App\Models\Project;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\BarangayAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Barangay Network (browse) and Inter-Barangay coordination (ask, answer, talk). */
class InterBarangayTest extends TestCase
{
    use RefreshDatabase;

    private Barangay $a;

    private Barangay $b;

    private Barangay $c;

    private User $adminA;

    private User $adminB;

    private User $adminC;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->a = Barangay::factory()->create(['name' => 'Barangay Alpha', 'contact_email' => 'alpha@example.test']);
        $this->b = Barangay::factory()->create(['name' => 'Barangay Bravo', 'contact_number' => '09171234567']);
        $this->c = Barangay::factory()->create(['name' => 'Barangay Charlie']);
        $this->adminA = User::factory()->admin()->create(['barangay_id' => $this->a->id, 'name' => 'Ana Alpha']);
        $this->adminB = User::factory()->admin()->create(['barangay_id' => $this->b->id, 'name' => 'Ben Bravo']);
        $this->adminC = User::factory()->admin()->create(['barangay_id' => $this->c->id, 'name' => 'Cora Charlie']);
    }

    private function deactivate(Barangay $barangay): void
    {
        $barangay->forceFill(['status' => Barangay::STATUS_INACTIVE])->save();
    }

    /** A pending request from A to B. */
    private function request(array $overrides = [], ?Barangay $from = null, ?Barangay $to = null, ?User $by = null): CoordinationRequest
    {
        $from ??= $this->a;
        $to ??= $this->b;
        $by ??= $from->id === $this->a->id ? $this->adminA : $this->adminB;

        $r = new CoordinationRequest(['type' => 'resource', 'priority' => 'normal', 'subject' => 'Borrow the water truck', 'body' => 'We need it on Saturday morning.']);
        $r->forceFill(array_merge([
            'reference_no' => CoordinationRequest::newReference(), 'from_barangay_id' => $from->id, 'to_barangay_id' => $to->id, 'created_by' => $by->id,
            'status' => 'pending', 'last_message_barangay_id' => $from->id, 'last_message_at' => now(),
        ], $overrides))->save();

        return $r;
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'to_barangay_id' => $this->b->id, 'type' => 'information', 'priority' => 'normal',
            'subject' => 'Fogging schedule', 'body' => 'Could you share how you schedule fogging per purok?',
        ], $overrides);
    }

    // =====================================================================
    // Barangay Network
    // =====================================================================

    public function test_directory_lists_other_active_barangays_only(): void
    {
        $inactive = Barangay::factory()->create(['name' => 'Barangay Dormant']);
        $this->deactivate($inactive);

        $this->actingAs($this->adminA)->get('/admin/network')
            ->assertOk()
            ->assertSee('Barangay Bravo')
            ->assertSee('Barangay Charlie')
            ->assertDontSee('Barangay Dormant')
            ->assertDontSeeText('Viewing: Barangay San Jose');   // the old static mockup is gone
    }

    public function test_directory_search_and_empty_states(): void
    {
        $this->actingAs($this->adminA)->get('/admin/network?q=Bravo')->assertOk()->assertSee('Barangay Bravo')->assertDontSee('Barangay Charlie');
        $this->actingAs($this->adminA)->get('/admin/network?q=zzzz')->assertOk()->assertSee('No barangay matches');

        $solo = Barangay::factory()->create();
        $soloAdmin = User::factory()->admin()->create(['barangay_id' => $solo->id]);
        foreach ([$this->a, $this->b, $this->c] as $other) {
            $this->deactivate($other);
        }
        $this->actingAs($soloAdmin)->get('/admin/network')->assertOk()->assertSee('only active barangay');
    }

    public function test_directory_shows_public_counts_and_open_conversations(): void
    {
        $resident = User::factory()->create(['barangay_id' => $this->b->id]);
        Project::factory()->create(['barangay_id' => $this->b->id, 'created_by' => $this->adminB->id, 'phase' => 'ongoing']);
        $this->request();

        $response = $this->actingAs($this->adminA)->get('/admin/network');

        $response->assertOk();
        $this->assertSame(1, $response->viewData('residents')[$this->b->id]);
        $this->assertSame(1, $response->viewData('projects')[$this->b->id]);
        $this->assertSame(1, $response->viewData('open')[$this->b->id]);
        $this->assertArrayNotHasKey($this->c->id, $response->viewData('open')->all());
        $this->assertNotNull($resident);
    }

    public function test_profile_shows_public_information_only(): void
    {
        $resident = User::factory()->create(['barangay_id' => $this->b->id, 'name' => 'Private Resident Name']);
        ServiceRequest::factory()->create(['barangay_id' => $this->b->id, 'user_id' => $resident->id, 'purpose' => 'PRIVATE-PURPOSE-TEXT']);

        Announcement::factory()->create(['barangay_id' => $this->b->id, 'author_id' => $this->adminB->id, 'title' => 'Public water advisory']);
        Announcement::factory()->create(['barangay_id' => $this->b->id, 'author_id' => $this->adminB->id, 'title' => 'Purok-only notice', 'audience_purok' => 'Purok 5']);
        Announcement::factory()->draft()->create(['barangay_id' => $this->b->id, 'author_id' => $this->adminB->id, 'title' => 'Unpublished draft']);
        Activity::factory()->create(['barangay_id' => $this->b->id, 'created_by' => $this->adminB->id, 'title' => 'Open clean-up']);
        Activity::factory()->youthOnly()->create(['barangay_id' => $this->b->id, 'created_by' => $this->adminB->id, 'title' => 'Youth-only league']);
        Activity::factory()->cancelled()->create(['barangay_id' => $this->b->id, 'created_by' => $this->adminB->id, 'title' => 'Cancelled fair']);
        Project::factory()->create(['barangay_id' => $this->b->id, 'created_by' => $this->adminB->id, 'title' => 'Covered court roof']);

        $this->actingAs($this->adminA)->get('/admin/network/'.$this->b->id)
            ->assertOk()
            ->assertSee('Barangay Bravo')
            ->assertSee('09171234567')
            ->assertSee('Ben Bravo')
            ->assertSee('Public water advisory')
            ->assertSee('Open clean-up')
            ->assertSee('Covered court roof')
            ->assertDontSee('Purok-only notice')
            ->assertDontSee('Unpublished draft')
            ->assertDontSee('Youth-only league')
            ->assertDontSee('Cancelled fair')
            ->assertDontSee('Private Resident Name')
            ->assertDontSee('PRIVATE-PURPOSE-TEXT');
    }

    public function test_profile_of_an_inactive_or_unknown_barangay_is_404_and_own_profile_works(): void
    {
        $this->deactivate($this->c);

        $this->actingAs($this->adminA)->get('/admin/network/'.$this->c->id)->assertNotFound();
        $this->actingAs($this->adminA)->get('/admin/network/999999')->assertNotFound();
        $this->actingAs($this->adminA)->get('/admin/network/'.$this->a->id)->assertOk()->assertSee('this is how others see you');
    }

    public function test_network_and_inter_barangay_are_for_barangay_admins_only(): void
    {
        $resident = User::factory()->create(['barangay_id' => $this->a->id]);
        $super = User::factory()->superAdmin()->create(['barangay_id' => null]);

        $urls = ['/admin/network', '/admin/network/'.$this->b->id, '/admin/inter-barangay', '/admin/inter-barangay/create'];

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect();
        }
        foreach ([$resident, $super] as $outsider) {
            foreach ($urls as $url) {
                $this->actingAs($outsider)->get($url)->assertForbidden();
            }
        }
    }

    // =====================================================================
    // Sending a request
    // =====================================================================

    public function test_admin_can_send_a_request_and_the_sender_is_always_their_own_barangay(): void
    {
        $response = $this->actingAs($this->adminA)->post('/admin/inter-barangay', $this->payload([
            // everything below must be ignored: the sender comes from the signed-in admin
            'from_barangay_id' => $this->c->id, 'created_by' => $this->adminC->id, 'status' => 'completed', 'reference_no' => 'HACKED',
        ]));

        $request = CoordinationRequest::firstOrFail();
        $response->assertRedirect(route('admin.coordination.show', $request->id));

        $this->assertSame($this->a->id, $request->from_barangay_id);
        $this->assertSame($this->b->id, $request->to_barangay_id);
        $this->assertSame($this->adminA->id, $request->created_by);
        $this->assertSame('pending', $request->status);
        $this->assertMatchesRegularExpression('/^CRD-\d{2}-[A-Z0-9]{6}$/', $request->reference_no);
        $this->assertSame($this->a->id, $request->last_message_barangay_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'coordination.sent', 'barangay_id' => $this->a->id, 'user_id' => $this->adminA->id]);
    }

    public function test_request_validation(): void
    {
        $this->deactivate($this->c);

        $cases = [
            'own barangay' => ['to_barangay_id' => $this->a->id],
            'inactive barangay' => ['to_barangay_id' => $this->c->id],
            'unknown barangay' => ['to_barangay_id' => 999999],
            'no barangay' => ['to_barangay_id' => ''],
            'bad type' => ['type' => 'hack'],
            'bad priority' => ['priority' => 'whenever'],
            'short subject' => ['subject' => 'Hi'],
            'short body' => ['body' => 'Too short'],
            'long body' => ['body' => str_repeat('x', 3001)],
        ];

        foreach ($cases as $label => $override) {
            $this->actingAs($this->adminA)->post('/admin/inter-barangay', $this->payload($override))->assertSessionHasErrors(array_keys($override), "case: {$label}");
        }

        $this->assertSame(0, CoordinationRequest::count());
    }

    public function test_create_form_lists_only_other_active_barangays_and_preselects(): void
    {
        $this->deactivate($this->c);

        $this->actingAs($this->adminA)->get('/admin/inter-barangay/create?to='.$this->b->id)
            ->assertOk()
            ->assertSee('Barangay Bravo')
            ->assertDontSee('Barangay Charlie')
            ->assertDontSee('value="'.$this->a->id.'"', false)
            ->assertSee('value="'.$this->b->id.'" selected', false);
    }

    // =====================================================================
    // Who can see what
    // =====================================================================

    public function test_inbox_and_outbox_are_separated_and_a_third_barangay_sees_nothing(): void
    {
        $this->request(['subject' => 'A asks B']);
        $this->request(['subject' => 'B asks A'], $this->b, $this->a, $this->adminB);
        $this->request(['subject' => 'B asks C'], $this->b, $this->c, $this->adminB);

        $this->actingAs($this->adminA)->get('/admin/inter-barangay?tab=incoming')->assertOk()->assertSee('B asks A')->assertDontSee('A asks B')->assertDontSee('B asks C');
        $this->actingAs($this->adminA)->get('/admin/inter-barangay?tab=outgoing')->assertOk()->assertSee('A asks B')->assertDontSee('B asks A')->assertDontSee('B asks C');
        $this->actingAs($this->adminC)->get('/admin/inter-barangay?tab=incoming')->assertOk()->assertSee('B asks C')->assertDontSee('A asks B');
        $this->actingAs($this->adminC)->get('/admin/inter-barangay?tab=outgoing&status=all')->assertOk()->assertDontSee('A asks B')->assertDontSee('B asks C');
    }

    public function test_a_third_barangay_cannot_view_message_or_change_a_conversation(): void
    {
        $r = $this->request(['subject' => 'Secret between A and B']);

        $this->actingAs($this->adminC)->get('/admin/inter-barangay/'.$r->id)->assertNotFound();
        $this->actingAs($this->adminC)->post('/admin/inter-barangay/'.$r->id.'/messages', ['body' => 'Butting in'])->assertNotFound();
        foreach (['accept', 'decline', 'complete', 'cancel'] as $action) {
            $this->actingAs($this->adminC)->post("/admin/inter-barangay/{$r->id}/{$action}")->assertNotFound();
        }

        $r->refresh();
        $this->assertSame('pending', $r->status);
        $this->assertSame(0, CoordinationMessage::count());
    }

    public function test_both_sides_can_open_the_conversation(): void
    {
        $r = $this->request(['subject' => 'Borrow the water truck']);

        $this->actingAs($this->adminA)->get('/admin/inter-barangay/'.$r->id)->assertOk()->assertSee('Borrow the water truck')->assertSee('Barangay Bravo');
        $this->actingAs($this->adminB)->get('/admin/inter-barangay/'.$r->id)->assertOk()->assertSee('Borrow the water truck')->assertSee('waiting for your decision');
    }

    // =====================================================================
    // Workflow
    // =====================================================================

    public function test_receiver_accepts_then_either_side_completes(): void
    {
        $r = $this->request();

        $this->actingAs($this->adminB)->post("/admin/inter-barangay/{$r->id}/accept", ['note' => 'Pick it up Friday.'])->assertRedirect();
        $r->refresh();
        $this->assertSame('accepted', $r->status);
        $this->assertSame($this->adminB->id, $r->responded_by);
        $this->assertNotNull($r->responded_at);
        $this->assertNull($r->closed_at);
        $this->assertSame($this->b->id, $r->last_message_barangay_id);

        $thread = $r->messages;
        $this->assertTrue($thread[0]->is_system);
        $this->assertStringContainsString('Ben Bravo (Barangay Bravo) accepted this request', $thread[0]->body);
        $this->assertFalse($thread[1]->is_system);
        $this->assertSame('Pick it up Friday.', $thread[1]->body);

        $this->actingAs($this->adminA)->post("/admin/inter-barangay/{$r->id}/complete")->assertRedirect();
        $r->refresh();
        $this->assertSame('completed', $r->status);
        $this->assertNotNull($r->closed_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'coordination.accept', 'barangay_id' => $this->b->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'coordination.complete', 'barangay_id' => $this->a->id]);
    }

    public function test_receiver_can_decline_and_sender_can_cancel(): void
    {
        $declined = $this->request();
        $this->actingAs($this->adminB)->post("/admin/inter-barangay/{$declined->id}/decline", ['note' => 'Out of stock'])->assertRedirect();
        $this->assertSame('declined', $declined->fresh()->status);
        $this->assertNotNull($declined->fresh()->closed_at);

        $cancelled = $this->request();
        $this->actingAs($this->adminA)->post("/admin/inter-barangay/{$cancelled->id}/cancel")->assertRedirect();
        $this->assertSame('cancelled', $cancelled->fresh()->status);
        $this->assertNull($cancelled->fresh()->responded_by);
    }

    public function test_only_the_right_side_may_take_each_action(): void
    {
        $r = $this->request();   // A -> B, pending

        // The sender can't accept / decline its own request; the receiver can't cancel it.
        $this->actingAs($this->adminA)->post("/admin/inter-barangay/{$r->id}/accept")->assertForbidden();
        $this->actingAs($this->adminA)->post("/admin/inter-barangay/{$r->id}/decline")->assertForbidden();
        $this->actingAs($this->adminB)->post("/admin/inter-barangay/{$r->id}/cancel")->assertForbidden();
        // Nothing can be completed before it was accepted.
        $this->actingAs($this->adminA)->post("/admin/inter-barangay/{$r->id}/complete")->assertForbidden();
        $this->actingAs($this->adminB)->post("/admin/inter-barangay/{$r->id}/complete")->assertForbidden();

        $this->assertSame('pending', $r->fresh()->status);
        $this->assertSame(0, CoordinationMessage::count());
    }

    public function test_finished_requests_cannot_be_changed_again(): void
    {
        foreach (['declined', 'completed', 'cancelled'] as $final) {
            $r = $this->request(['status' => $final]);
            foreach (['accept', 'decline', 'complete', 'cancel'] as $action) {
                $this->actingAs($this->adminB)->post("/admin/inter-barangay/{$r->id}/{$action}")->assertForbidden();
                $this->actingAs($this->adminA)->post("/admin/inter-barangay/{$r->id}/{$action}")->assertForbidden();
            }
            $this->assertSame($final, $r->fresh()->status);
        }

        $accepted = $this->request(['status' => 'accepted']);
        $this->actingAs($this->adminB)->post("/admin/inter-barangay/{$accepted->id}/accept")->assertForbidden();   // already accepted
    }

    public function test_unknown_actions_do_not_exist(): void
    {
        $r = $this->request();
        $this->actingAs($this->adminB)->post("/admin/inter-barangay/{$r->id}/delete")->assertNotFound();
        $this->actingAs($this->adminB)->post("/admin/inter-barangay/{$r->id}/approve")->assertNotFound();
    }

    public function test_the_action_matrix_in_the_model(): void
    {
        $r = $this->request();
        $this->assertTrue($r->allows('accept', $this->b->id));
        $this->assertTrue($r->allows('decline', $this->b->id));
        $this->assertTrue($r->allows('cancel', $this->a->id));
        $this->assertFalse($r->allows('accept', $this->a->id));
        $this->assertFalse($r->allows('cancel', $this->b->id));
        $this->assertFalse($r->allows('accept', $this->c->id), 'an outsider can do nothing');
        $this->assertFalse($r->allows('explode', $this->b->id));

        $r->status = 'accepted';
        $this->assertTrue($r->allows('complete', $this->a->id));
        $this->assertTrue($r->allows('complete', $this->b->id));
        $this->assertTrue($r->allows('cancel', $this->a->id));
        $this->assertFalse($r->allows('accept', $this->b->id));
    }

    // =====================================================================
    // Conversation
    // =====================================================================

    public function test_messages_flow_both_ways_and_hand_over_the_turn(): void
    {
        $r = $this->request(['status' => 'accepted']);

        $this->actingAs($this->adminB)->post("/admin/inter-barangay/{$r->id}/messages", ['body' => 'We can lend it on Friday.'])->assertRedirect();
        $this->assertSame($this->b->id, $r->fresh()->last_message_barangay_id);
        $this->assertTrue($r->fresh()->needsReplyFrom($this->a->id));
        $this->assertFalse($r->fresh()->needsReplyFrom($this->b->id));

        $this->actingAs($this->adminA)->post("/admin/inter-barangay/{$r->id}/messages", ['body' => 'Perfect, thank you.'])->assertRedirect();
        $this->assertSame($this->a->id, $r->fresh()->last_message_barangay_id);

        $this->actingAs($this->adminA)->get("/admin/inter-barangay/{$r->id}")->assertOk()->assertSee('We can lend it on Friday.')->assertSee('Perfect, thank you.');

        $message = CoordinationMessage::where('body', 'Perfect, thank you.')->first();
        $this->assertSame($this->adminA->id, $message->user_id);
        $this->assertSame($this->a->id, $message->barangay_id);
    }

    public function test_message_author_cannot_be_forged(): void
    {
        $r = $this->request(['status' => 'accepted']);

        $this->actingAs($this->adminA)->post("/admin/inter-barangay/{$r->id}/messages", [
            'body' => 'Hello', 'user_id' => $this->adminB->id, 'barangay_id' => $this->b->id, 'is_system' => true, 'coordination_request_id' => 999,
        ])->assertRedirect();

        $m = CoordinationMessage::firstOrFail();
        $this->assertSame($this->adminA->id, $m->user_id);
        $this->assertSame($this->a->id, $m->barangay_id);
        $this->assertFalse($m->is_system);
        $this->assertSame($r->id, $m->coordination_request_id);
    }

    public function test_message_validation_and_html_is_escaped(): void
    {
        $r = $this->request(['status' => 'accepted', 'body' => '<script>alert("body")</script>', 'subject' => '<b>Bold subject</b> here']);

        $this->actingAs($this->adminA)->post("/admin/inter-barangay/{$r->id}/messages", ['body' => ''])->assertSessionHasErrors('body');
        $this->actingAs($this->adminA)->post("/admin/inter-barangay/{$r->id}/messages", ['body' => str_repeat('x', 2001)])->assertSessionHasErrors('body');

        $this->actingAs($this->adminA)->post("/admin/inter-barangay/{$r->id}/messages", ['body' => '<img src=x onerror=alert(1)>'])->assertRedirect();

        $page = $this->actingAs($this->adminB)->get("/admin/inter-barangay/{$r->id}")->assertOk();
        $page->assertDontSee('<script>alert("body")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertDontSee('<b>Bold subject</b>', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
    }

    public function test_closed_conversations_reject_messages(): void
    {
        foreach (['declined', 'completed', 'cancelled'] as $final) {
            $r = $this->request(['status' => $final]);
            $this->actingAs($this->adminA)->post("/admin/inter-barangay/{$r->id}/messages", ['body' => 'One more thing'])->assertSessionHas('warning');
        }

        $this->assertSame(0, CoordinationMessage::count());
        $this->actingAs($this->adminA)->get('/admin/inter-barangay/'.CoordinationRequest::first()->id)->assertOk()->assertSee('the conversation is closed');
    }

    public function test_a_conversation_becomes_read_only_when_a_barangay_is_deactivated(): void
    {
        $r = $this->request(['status' => 'accepted']);
        $this->deactivate($this->b);

        $this->actingAs($this->adminA)->post("/admin/inter-barangay/{$r->id}/messages", ['body' => 'Anyone there?'])->assertSessionHas('warning');
        $this->actingAs($this->adminA)->get("/admin/inter-barangay/{$r->id}")->assertOk()->assertSee('read-only');
        $this->assertSame(0, CoordinationMessage::count());
    }

    // =====================================================================
    // Awareness: nav badge, dashboard, filters
    // =====================================================================

    public function test_waiting_counts_follow_whose_turn_it_is(): void
    {
        $r = $this->request();   // A -> B, B has the turn

        $this->assertSame(1, BarangayAnalytics::counts($this->b->id)['coordination_waiting']);
        $this->assertSame(0, BarangayAnalytics::counts($this->a->id)['coordination_waiting']);
        $this->assertSame(0, BarangayAnalytics::counts($this->c->id)['coordination_waiting']);

        $this->actingAs($this->adminB)->post("/admin/inter-barangay/{$r->id}/accept")->assertRedirect();   // turn goes back to A

        $this->assertSame(0, BarangayAnalytics::counts($this->b->id)['coordination_waiting']);
        $this->assertSame(1, BarangayAnalytics::counts($this->a->id)['coordination_waiting']);

        $this->actingAs($this->adminA)->post("/admin/inter-barangay/{$r->id}/complete")->assertRedirect();   // closed: nobody owes anything
        $this->assertSame(0, BarangayAnalytics::counts($this->a->id)['coordination_waiting']);
        $this->assertSame(0, BarangayAnalytics::counts($this->b->id)['coordination_waiting']);
    }

    public function test_nav_badge_and_dashboard_show_the_waiting_count(): void
    {
        $this->request();

        // The sidebar number is always in the page (the live script redraws it); it is only hidden when there is nothing waiting.
        $this->actingAs($this->adminB)->get('/admin/dashboard')->assertOk()->assertSee('Inter-barangay replies due')
            ->assertSee('data-nav-badge="inter-barangay"', false)
            ->assertDontSee('data-nav-badge="inter-barangay" hidden', false);
        $this->actingAs($this->adminA)->get('/admin/dashboard')->assertOk()
            ->assertSee('data-nav-badge="inter-barangay" hidden', false);
    }

    public function test_list_filters_and_waiting_markers(): void
    {
        $this->request(['subject' => 'Open one']);
        $this->request(['subject' => 'Finished one', 'status' => 'completed', 'closed_at' => now()]);

        $this->actingAs($this->adminB)->get('/admin/inter-barangay?tab=incoming')->assertOk()->assertSee('Open one')->assertSee('Needs your reply')->assertDontSee('Finished one');
        $this->actingAs($this->adminB)->get('/admin/inter-barangay?tab=incoming&status=completed')->assertOk()->assertSee('Finished one')->assertDontSee('Open one');
        $this->actingAs($this->adminB)->get('/admin/inter-barangay?tab=incoming&status=all')->assertOk()->assertSee('Open one')->assertSee('Finished one');
        $this->actingAs($this->adminB)->get('/admin/inter-barangay?tab=incoming&status=bogus')->assertOk()->assertSee('Open one');   // falls back to "open"
    }

    public function test_references_are_unique_and_no_request_can_be_deleted_by_route(): void
    {
        $refs = collect(range(1, 5))->map(fn () => $this->request()->reference_no);
        $this->assertSame(5, $refs->unique()->count());

        $r = CoordinationRequest::first();
        $this->actingAs($this->adminA)->delete('/admin/inter-barangay/'.$r->id)->assertStatus(405);
        $this->assertSame(5, CoordinationRequest::count());
    }
}
