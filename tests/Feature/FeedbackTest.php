<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\FeedbackPost;
use App\Models\FeedbackReply;
use App\Models\FeedbackReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    private Barangay $a;

    private Barangay $b;

    private User $adminA;

    private User $adminB;

    private User $rita;

    private User $oscar;

    private User $beto;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->a = Barangay::factory()->create();
        $this->b = Barangay::factory()->create();
        $this->adminA = User::factory()->admin()->create(['barangay_id' => $this->a->id]);
        $this->adminB = User::factory()->admin()->create(['barangay_id' => $this->b->id]);
        $this->rita = User::factory()->create(['barangay_id' => $this->a->id, 'purok' => 'Purok 1']);
        $this->oscar = User::factory()->create(['barangay_id' => $this->a->id, 'purok' => 'Purok 2']);
        $this->beto = User::factory()->create(['barangay_id' => $this->b->id]);
    }

    private function makePost(User $owner, array $attrs = []): FeedbackPost
    {
        return FeedbackPost::factory()->create(array_merge(['barangay_id' => $owner->barangay_id, 'user_id' => $owner->id], $attrs));
    }

    private function makeReply(FeedbackPost $post, User $user, bool $official = false, string $body = 'A reply'): FeedbackReply
    {
        $reply = new FeedbackReply(['body' => $body]);
        $reply->forceFill(['feedback_post_id' => $post->id, 'user_id' => $user->id, 'is_official' => $official])->save();

        return $reply;
    }

    private function makeReport(FeedbackPost $post, User $user, string $reason = 'Rude'): FeedbackReport
    {
        $r = new FeedbackReport(['reason' => $reason]);
        $r->forceFill(['feedback_post_id' => $post->id, 'user_id' => $user->id])->save();

        return $r;
    }

    private function wallMessages(User $viewer, string $query = ''): array
    {
        return $this->actingAs($viewer)->get('/resident/feedback'.$query)->assertOk()->viewData('posts')->getCollection()->pluck('message')->all();
    }

    // ================================================================ Residents: posting

    public function test_a_verified_resident_can_post_and_the_server_sets_the_owner(): void
    {
        $this->actingAs($this->rita)->post('/resident/feedback', [
            'type' => 'concern', 'message' => 'The drainage on our street floods every time it rains.', 'rating' => 2, 'is_anonymous' => '1',
            // none of these may be accepted from the request:
            'barangay_id' => $this->b->id, 'user_id' => $this->oscar->id, 'is_hidden' => 1, 'status' => 'resolved', 'hidden_by' => $this->adminA->id,
        ])->assertRedirect('/resident/feedback')->assertSessionHas('status');

        $p = FeedbackPost::firstOrFail();
        $this->assertSame($this->a->id, $p->barangay_id);
        $this->assertSame($this->rita->id, $p->user_id);
        $this->assertFalse($p->is_hidden);
        $this->assertNull($p->hidden_by);
        $this->assertSame('open', $p->status);       // a concern is tracked
        $this->assertSame(2, $p->rating);
        $this->assertTrue($p->is_anonymous);

        $this->actingAs($this->rita)->post('/resident/feedback', ['type' => 'appreciation', 'message' => 'Thank you for the new road!']);
        $thanks = FeedbackPost::where('type', 'appreciation')->firstOrFail();
        $this->assertNull($thanks->status);           // praise is not tracked
        $this->assertFalse($thanks->is_anonymous);
        $this->assertNull($thanks->rating);
    }

    public function test_posting_is_validated(): void
    {
        $this->actingAs($this->rita);

        $this->post('/resident/feedback', [])->assertSessionHasErrors(['type', 'message']);
        $this->post('/resident/feedback', ['type' => 'feedback', 'message' => 'ok'])->assertSessionHasErrors('message');
        $this->post('/resident/feedback', ['type' => 'rant', 'message' => 'A valid message here'])->assertSessionHasErrors('type');
        $this->post('/resident/feedback', ['type' => 'feedback', 'message' => 'A valid message here', 'rating' => 0])->assertSessionHasErrors('rating');
        $this->post('/resident/feedback', ['type' => 'feedback', 'message' => 'A valid message here', 'rating' => 6])->assertSessionHasErrors('rating');
        $this->post('/resident/feedback', ['type' => 'feedback', 'message' => str_repeat('a', 1001)])->assertSessionHasErrors('message');
        $this->assertSame(0, FeedbackPost::count());
    }

    public function test_residents_who_are_not_verified_can_read_but_not_write(): void
    {
        $post = $this->makePost($this->oscar, ['message' => 'Public message on the wall']);

        foreach ([User::factory()->pending(), User::factory()->needsCorrection()] as $factory) {
            $resident = $factory->create(['barangay_id' => $this->a->id]);

            $this->actingAs($resident)->get('/resident/feedback')->assertOk()->assertSee('Public message on the wall')->assertSee('once your barangay has verified');
            $this->post('/resident/feedback', ['type' => 'feedback', 'message' => 'Hello wall'])->assertRedirect('/resident/dashboard')->assertSessionHas('warning');
            $this->post("/resident/feedback/{$post->id}/replies", ['body' => 'Hi'])->assertRedirect('/resident/dashboard');
            $this->post("/resident/feedback/{$post->id}/like")->assertRedirect('/resident/dashboard');
            $this->post("/resident/feedback/{$post->id}/report", ['reason' => 'x'])->assertRedirect('/resident/dashboard');
        }

        $this->assertSame(1, FeedbackPost::count());
        $this->assertSame(0, FeedbackReply::count());
        $this->assertSame(0, $post->likes()->count());
    }

    public function test_guests_and_other_roles_are_kept_out(): void
    {
        $post = $this->makePost($this->rita);

        $this->get('/resident/feedback')->assertRedirect('/');
        $this->post('/resident/feedback', ['type' => 'feedback', 'message' => 'Hello wall'])->assertRedirect('/');
        $this->get('/admin/feedback')->assertRedirect('/admin/login');

        $this->actingAs($this->rita);
        $this->get('/admin/feedback')->assertForbidden();
        $this->get("/admin/feedback/{$post->id}")->assertForbidden();
        $this->post("/admin/feedback/{$post->id}/hide", ['reason' => 'x'])->assertForbidden();

        $this->actingAs($this->adminA)->get('/resident/feedback')->assertForbidden();
        $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/feedback')->assertForbidden();
    }

    // ================================================================ Residents: reading the wall

    public function test_the_wall_shows_only_visible_posts_of_the_own_barangay(): void
    {
        $this->makePost($this->rita, ['message' => 'Visible post']);
        $this->makePost($this->oscar, ['message' => 'Hidden post', 'is_hidden' => true]);
        $deleted = $this->makePost($this->oscar, ['message' => 'Deleted post']);
        $deleted->delete();
        $this->makePost($this->beto, ['message' => 'Other barangay post']);

        $this->assertSame(['Visible post'], $this->wallMessages($this->oscar));
        $this->assertSame(['Visible post'], $this->wallMessages($this->rita));
        $this->assertSame(['Other barangay post'], $this->wallMessages($this->beto));
    }

    public function test_the_wall_can_be_filtered_searched_and_is_paged(): void
    {
        $this->makePost($this->rita, ['message' => 'Drainage is blocked', 'type' => 'concern', 'status' => 'open', 'rating' => null]);
        $this->makePost($this->oscar, ['message' => 'Great health mission', 'type' => 'appreciation']);

        $this->assertSame(['Drainage is blocked'], $this->wallMessages($this->rita, '?type=concern'));
        $this->assertSame(['Great health mission'], $this->wallMessages($this->rita, '?q=health'));
        $this->assertCount(2, $this->wallMessages($this->rita));

        FeedbackPost::factory()->count(10)->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id]);
        $this->get('/resident/feedback')->assertViewHas('posts', fn ($p) => $p->total() === 12 && $p->count() === 10 && $p->lastPage() === 2);
    }

    public function test_anonymous_posts_hide_the_author_from_other_residents_but_not_from_admins(): void
    {
        $this->makePost($this->rita, ['message' => 'Secret complaint about the court', 'is_anonymous' => true]);

        $this->actingAs($this->oscar)->get('/resident/feedback')->assertOk()->assertSee('Anonymous resident')->assertDontSee($this->rita->name);

        $this->actingAs($this->rita)->get('/resident/feedback')->assertSee($this->rita->name)->assertSee('(anonymous to others)');

        $this->actingAs($this->adminA)->get('/admin/feedback')->assertOk()->assertSee($this->rita->name)->assertSee('posted anonymously');
        $id = FeedbackPost::firstOrFail()->id;
        $this->get("/admin/feedback/{$id}")->assertOk()->assertSee($this->rita->name)->assertSee('ANONYMOUS TO RESIDENTS');
    }

    public function test_popular_topics_and_active_neighbors_are_computed_from_real_posts(): void
    {
        $this->makePost($this->rita, ['message' => 'Broken light #Streetlight near school']);
        $this->makePost($this->oscar, ['message' => 'Still no light #streetlight and #drainage']);
        $this->makePost($this->oscar, ['message' => 'Another one #Streetlight', 'created_at' => now()->subDays(2)]);
        $this->makePost($this->rita, ['message' => 'Secret #hidden thing', 'is_hidden' => true]);
        $this->makePost($this->beto, ['message' => 'Foreign #beta topic']);
        $this->makePost($this->rita, ['message' => 'Anonymous rant', 'is_anonymous' => true, 'created_at' => now()->subHour()]);
        $this->makePost($this->rita, ['message' => 'Old post', 'created_at' => now()->subDays(10)]);

        $page = $this->actingAs($this->rita)->get('/resident/feedback')->assertOk();

        $this->assertSame(['streetlight' => 3, 'drainage' => 1], $page->viewData('topics'));
        $page->assertDontSee('#hidden')->assertDontSee('#beta');

        // This week, visible non-anonymous posts only: Oscar 2, Rita 1 (her anonymous, hidden and old posts do not count).
        $names = $page->viewData('neighbors')->map(fn ($n) => $n->author->name.':'.$n->total)->all();
        $this->assertSame([$this->oscar->name.':2', $this->rita->name.':1'], $names);
    }

    public function test_hashtags_are_highlighted_without_breaking_escaped_text(): void
    {
        $this->makePost($this->rita, ['message' => "It's #urgent <b>today</b>"]);

        $this->actingAs($this->oscar)->get('/resident/feedback')->assertOk()
            ->assertSee('It&#039;s <span class="text-teal-600 font-bold">#urgent</span> &lt;b&gt;today&lt;/b&gt;', false);
    }

    public function test_user_text_is_escaped(): void
    {
        $script = "<script>alert('x')</script>";
        $p = $this->makePost($this->rita, ['message' => "Hello {$script} wall"]);
        $this->makeReply($p, $this->oscar, false, "Reply {$script}");

        $this->actingAs($this->oscar)->get('/resident/feedback')->assertOk()->assertDontSee($script, false)->assertSee(e($script), false);
        $this->actingAs($this->adminA)->get('/admin/feedback')->assertDontSee($script, false);
        $this->get("/admin/feedback/{$p->id}")->assertDontSee($script, false);
    }

    // ================================================================ Residents: own posts

    public function test_an_author_can_edit_until_the_post_is_answered_resolved_or_hidden(): void
    {
        $p = $this->makePost($this->rita, ['message' => 'Original text here']);
        $this->actingAs($this->rita);

        $this->put("/resident/feedback/{$p->id}", ['message' => 'Edited text here', 'rating' => 3, 'is_anonymous' => '1', 'type' => 'concern', 'user_id' => $this->oscar->id])->assertSessionHas('status');
        $p->refresh();
        $this->assertSame('Edited text here', $p->message);
        $this->assertSame(3, $p->rating);
        $this->assertTrue($p->is_anonymous);
        $this->assertSame('feedback', $p->type);                 // the type is fixed
        $this->assertSame($this->rita->id, $p->user_id);

        $this->put("/resident/feedback/{$p->id}", ['message' => 'x'])->assertSessionHasErrors('message');

        $this->makeReply($p, $this->adminA, true);                  // an official reply locks it
        $this->put("/resident/feedback/{$p->id}", ['message' => 'Too late to edit'])->assertSessionHas('warning');
        $this->assertSame('Edited text here', $p->fresh()->message);

        $resolved = $this->makePost($this->rita, ['type' => 'concern', 'status' => 'resolved']);
        $this->put("/resident/feedback/{$resolved->id}", ['message' => 'Edit resolved'])->assertSessionHas('warning');

        $hiddenPost = $this->makePost($this->rita, ['is_hidden' => true]);
        $this->put("/resident/feedback/{$hiddenPost->id}", ['message' => 'Edit hidden'])->assertSessionHas('warning');
    }

    public function test_an_author_can_delete_their_post_which_is_kept_in_the_database(): void
    {
        $p = $this->makePost($this->rita, ['message' => 'Delete me please']);

        $this->actingAs($this->rita)->delete("/resident/feedback/{$p->id}")->assertSessionHas('status');

        $this->assertSoftDeleted('feedback_posts', ['id' => $p->id]);
        $this->assertSame([], $this->wallMessages($this->rita));
        $this->actingAs($this->adminA)->get('/admin/feedback')->assertDontSee('Delete me please');
    }

    public function test_nobody_can_edit_or_delete_someone_elses_post(): void
    {
        $p = $this->makePost($this->rita, ['message' => 'Rita wrote this']);

        foreach ([$this->oscar, $this->beto] as $intruder) {
            $this->actingAs($intruder)->put("/resident/feedback/{$p->id}", ['message' => 'Hijacked text'])->assertNotFound();
            $this->delete("/resident/feedback/{$p->id}")->assertNotFound();
        }

        $this->assertSame('Rita wrote this', $p->fresh()->message);
        $this->assertNull($p->fresh()->deleted_at);
    }

    // ================================================================ Residents: replies, likes, reports

    public function test_residents_can_reply_and_remove_only_their_own_replies(): void
    {
        $p = $this->makePost($this->rita);
        $this->actingAs($this->oscar)->post("/resident/feedback/{$p->id}/replies", ['body' => 'I agree with you', 'is_official' => 1, 'user_id' => $this->rita->id])->assertSessionHas('status');

        $reply = FeedbackReply::firstOrFail();
        $this->assertSame($this->oscar->id, $reply->user_id);
        $this->assertFalse($reply->is_official);
        $this->get('/resident/feedback')->assertSee('I agree with you');

        $this->post("/resident/feedback/{$p->id}/replies", [])->assertSessionHasErrors('body');
        $this->post("/resident/feedback/{$p->id}/replies", ['body' => str_repeat('a', 501)])->assertSessionHasErrors('body');

        $this->actingAs($this->rita)->delete("/resident/feedback/{$p->id}/replies/{$reply->id}")->assertNotFound();
        $this->assertNull($reply->fresh()->deleted_at);

        $this->actingAs($this->oscar)->delete("/resident/feedback/{$p->id}/replies/{$reply->id}")->assertSessionHas('status');
        $this->assertSoftDeleted('feedback_replies', ['id' => $reply->id]);
        $this->get('/resident/feedback')->assertDontSee('I agree with you');
    }

    public function test_hidden_and_foreign_posts_cannot_be_replied_to_liked_or_reported(): void
    {
        $hidden = $this->makePost($this->oscar, ['is_hidden' => true]);
        $foreign = $this->makePost($this->beto);
        $this->actingAs($this->rita);

        foreach ([$hidden, $foreign] as $p) {
            $this->post("/resident/feedback/{$p->id}/replies", ['body' => 'Hello'])->assertNotFound();
            $this->post("/resident/feedback/{$p->id}/like")->assertNotFound();
            $this->post("/resident/feedback/{$p->id}/report", ['reason' => 'x'])->assertNotFound();
        }
        $this->assertSame(0, FeedbackReply::count());
        $this->assertSame(0, FeedbackReport::count());
    }

    public function test_likes_toggle_and_are_counted(): void
    {
        $p = $this->makePost($this->rita);

        $this->actingAs($this->oscar)->post("/resident/feedback/{$p->id}/like")->assertRedirect();
        $this->assertSame(1, $p->likes()->count());
        $this->get('/resident/feedback')->assertSee('1 Like');

        $this->actingAs($this->rita)->post("/resident/feedback/{$p->id}/like");
        $this->assertSame(2, $p->likes()->count());

        $this->actingAs($this->oscar)->post("/resident/feedback/{$p->id}/like");   // unlike
        $this->assertSame(1, $p->likes()->count());
        $this->assertSame([$this->rita->id], $p->likes()->pluck('users.id')->all());
    }

    public function test_a_post_can_be_reported_once_but_not_by_its_author(): void
    {
        $p = $this->makePost($this->rita);
        $this->actingAs($this->oscar);

        $this->post("/resident/feedback/{$p->id}/report", [])->assertSessionHasErrors('reason');
        $this->post("/resident/feedback/{$p->id}/report", ['reason' => 'Insults a neighbour'])->assertSessionHas('status');
        $this->post("/resident/feedback/{$p->id}/report", ['reason' => 'Again'])->assertSessionHas('warning');
        $this->assertSame(1, $p->reports()->count());
        $this->assertSame('Insults a neighbour', $p->reports()->first()->reason);

        $this->actingAs($this->rita)->post("/resident/feedback/{$p->id}/report", ['reason' => 'Self report'])->assertSessionHas('warning');
        $this->assertSame(1, $p->reports()->count());
    }

    // ================================================================ Admin: reading and filtering

    public function test_the_admin_list_shows_only_the_own_barangay_with_real_summary_numbers(): void
    {
        $open = $this->makePost($this->rita, ['message' => 'Concern one', 'type' => 'concern', 'status' => 'open', 'rating' => 2]);
        $this->makePost($this->oscar, ['message' => 'Concern two', 'type' => 'concern', 'status' => 'resolved', 'rating' => 4]);
        $this->makePost($this->oscar, ['message' => 'Hidden one', 'is_hidden' => true, 'rating' => null]);
        $this->makePost($this->beto, ['message' => 'Beta feedback']);
        $this->makeReport($open, $this->oscar);

        $page = $this->actingAs($this->adminA)->get('/admin/feedback')->assertOk()->assertSee('Concern one')->assertDontSee('Beta feedback');
        $page->assertViewHas('summary', fn ($s) => $s['total'] === 3 && $s['unresolved'] === 1 && $s['reported'] === 1 && $s['hidden'] === 1 && (float) $s['rating'] === 3.0);
    }

    public function test_the_admin_list_can_be_filtered_searched_and_sorted(): void
    {
        $this->makePost($this->rita, ['message' => 'Drainage problem', 'type' => 'concern', 'status' => 'open', 'rating' => 1]);
        $this->makePost($this->oscar, ['message' => 'Lovely event', 'type' => 'appreciation', 'rating' => 5]);
        $reported = $this->makePost($this->oscar, ['message' => 'Rude post', 'rating' => null]);
        $this->makePost($this->rita, ['message' => 'Hidden post', 'is_hidden' => true, 'rating' => 3]);
        $this->makeReport($reported, $this->rita);
        $this->actingAs($this->adminA);

        $msgs = fn (string $q) => $this->get('/admin/feedback'.$q)->assertOk()->viewData('posts')->getCollection()->pluck('message')->all();

        $this->assertSame(['Drainage problem'], $msgs('?type=concern'));
        $this->assertSame(['Drainage problem'], $msgs('?status=open'));
        $this->assertSame(['Rude post'], $msgs('?flag=reported'));
        $this->assertSame(['Hidden post'], $msgs('?flag=hidden'));
        $this->assertSame(['Lovely event'], $msgs('?q=Lovely'));
        $this->assertSame(['Drainage problem'], $msgs('?q='.urlencode($this->rita->name).'&type=concern'));
        $this->assertSame(['Lovely event', 'Hidden post', 'Drainage problem', 'Rude post'], $msgs('?sort=rating'));
    }

    public function test_the_volume_chart_counts_real_posts_per_week(): void
    {
        $this->makePost($this->rita);
        $this->makePost($this->rita);
        $this->makePost($this->oscar, ['created_at' => now()->subWeeks(2)]);
        $this->makePost($this->oscar, ['created_at' => now()->subWeeks(20)]);   // outside the six weeks
        $this->makePost($this->beto);                                           // other barangay

        $trend = $this->actingAs($this->adminA)->get('/admin/feedback')->viewData('trend');

        $this->assertCount(6, $trend);
        $this->assertSame(2, $trend[5]['total']);
        $this->assertSame(1, $trend[3]['total']);
        $this->assertSame(3, collect($trend)->sum('total'));
    }

    // ================================================================ Admin: replying and moderating

    public function test_an_official_reply_is_flagged_and_shown_without_the_admins_name(): void
    {
        $p = $this->makePost($this->rita, ['message' => 'Please fix the road']);
        $this->actingAs($this->adminA);

        $this->post("/admin/feedback/{$p->id}/replies", [])->assertSessionHasErrors('body');
        $this->post("/admin/feedback/{$p->id}/replies", ['body' => 'We have scheduled the repair.'])->assertSessionHas('status');

        $reply = FeedbackReply::firstOrFail();
        $this->assertTrue($reply->is_official);
        $this->assertSame($this->adminA->id, $reply->user_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'feedback.replied', 'barangay_id' => $this->a->id]);

        $this->actingAs($this->oscar)->get('/resident/feedback')->assertSee('We have scheduled the repair.')->assertSee('BARANGAY OFFICIAL')->assertDontSee($this->adminA->name);
    }

    public function test_the_status_of_a_concern_can_be_tracked(): void
    {
        $concern = $this->makePost($this->rita, ['type' => 'concern', 'status' => 'open']);
        $praise = $this->makePost($this->rita, ['type' => 'appreciation']);
        $this->actingAs($this->adminA);

        $this->patch("/admin/feedback/{$concern->id}/status", ['status' => 'bogus'])->assertSessionHasErrors('status');
        $this->patch("/admin/feedback/{$concern->id}/status", ['status' => 'in_review'])->assertSessionHas('status');
        $this->assertSame('in_review', $concern->fresh()->status);
        $this->patch("/admin/feedback/{$concern->id}/status", ['status' => 'resolved']);
        $this->assertSame('resolved', $concern->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'feedback.status_changed']);

        $this->patch("/admin/feedback/{$praise->id}/status", ['status' => 'resolved'])->assertSessionHas('warning');
        $this->assertNull($praise->fresh()->status);

        // The resident now sees it as resolved.
        $this->actingAs($this->rita)->get('/resident/feedback')->assertSee('Resolved');
    }

    public function test_a_post_can_be_hidden_with_a_reason_and_restored(): void
    {
        $p = $this->makePost($this->rita, ['message' => 'Rule breaking post']);
        $r1 = $this->makeReport($p, $this->oscar);
        $this->actingAs($this->adminA);

        $this->post("/admin/feedback/{$p->id}/hide", [])->assertSessionHasErrors('reason');
        $this->assertFalse($p->fresh()->is_hidden);

        $this->post("/admin/feedback/{$p->id}/hide", ['reason' => 'Personal attack'])->assertSessionHas('status');
        $p->refresh();
        $this->assertTrue($p->is_hidden);
        $this->assertSame('Personal attack', $p->hidden_reason);
        $this->assertSame($this->adminA->id, $p->hidden_by);
        $this->assertNotNull($r1->fresh()->resolved_at);                         // the report was acted on
        $this->assertDatabaseHas('activity_logs', ['action' => 'feedback.hidden']);

        $this->post("/admin/feedback/{$p->id}/hide", ['reason' => 'Again'])->assertSessionHas('warning');
        $this->assertSame([], $this->wallMessages($this->oscar));                    // gone from the wall
        $this->assertSame([], $this->wallMessages($this->rita));                     // even for its author

        $this->actingAs($this->adminA)->post("/admin/feedback/{$p->id}/unhide")->assertSessionHas('status');
        $this->assertFalse($p->fresh()->is_hidden);
        $this->assertNull($p->fresh()->hidden_reason);
        $this->assertSame(['Rule breaking post'], $this->wallMessages($this->oscar));

        $this->actingAs($this->adminA)->post("/admin/feedback/{$p->id}/unhide")->assertSessionHas('warning');
    }

    public function test_reports_can_be_dismissed_without_hiding_the_post(): void
    {
        $p = $this->makePost($this->rita, ['message' => 'Fine post']);
        $r = $this->makeReport($p, $this->oscar);

        $this->actingAs($this->adminA)->get("/admin/feedback/{$p->id}")->assertOk()->assertSee('1 open');
        $this->post("/admin/feedback/{$p->id}/dismiss-reports")->assertSessionHas('status');

        $this->assertNotNull($r->fresh()->resolved_at);
        $this->assertFalse($p->fresh()->is_hidden);
        $this->assertSame(['Fine post'], $this->wallMessages($this->oscar));
        $this->assertDatabaseHas('activity_logs', ['action' => 'feedback.reports_dismissed']);
    }

    public function test_an_admin_can_remove_a_reply_and_nothing_is_hard_deleted(): void
    {
        $p = $this->makePost($this->rita);
        $reply = $this->makeReply($p, $this->oscar, false, 'Offensive reply text');
        $this->actingAs($this->adminA);

        $this->delete("/admin/feedback/{$p->id}/replies/{$reply->id}")->assertSessionHas('status');
        $this->assertSoftDeleted('feedback_replies', ['id' => $reply->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'feedback.reply_removed']);

        $this->delete("/admin/feedback/{$p->id}")->assertStatus(405);
        $this->assertDatabaseHas('feedback_posts', ['id' => $p->id]);
    }

    public function test_an_admin_cannot_touch_another_barangays_wall(): void
    {
        $foreign = $this->makePost($this->beto, ['message' => 'Beta wall post', 'type' => 'concern', 'status' => 'open']);
        $reply = $this->makeReply($foreign, $this->beto);
        $this->makeReport($foreign, $this->beto);
        $this->actingAs($this->adminA);

        $this->get("/admin/feedback/{$foreign->id}")->assertNotFound();
        $this->post("/admin/feedback/{$foreign->id}/replies", ['body' => 'Official reply'])->assertNotFound();
        $this->patch("/admin/feedback/{$foreign->id}/status", ['status' => 'resolved'])->assertNotFound();
        $this->post("/admin/feedback/{$foreign->id}/hide", ['reason' => 'x'])->assertNotFound();
        $this->post("/admin/feedback/{$foreign->id}/unhide")->assertNotFound();
        $this->post("/admin/feedback/{$foreign->id}/dismiss-reports")->assertNotFound();
        $this->delete("/admin/feedback/{$foreign->id}/replies/{$reply->id}")->assertNotFound();

        $foreign->refresh();
        $this->assertFalse($foreign->is_hidden);
        $this->assertSame('open', $foreign->status);
        $this->assertSame(1, $foreign->replies()->count());
        $this->assertSame(1, $foreign->openReports()->count());
    }

    public function test_the_admin_detail_page_shows_the_author_replies_and_reports(): void
    {
        $p = $this->makePost($this->rita, ['message' => 'Detail page post', 'is_anonymous' => true]);
        $this->makeReply($p, $this->adminA, true, 'Official words');
        $this->makeReport($p, $this->oscar, 'Spam content');

        $this->actingAs($this->adminA)->get("/admin/feedback/{$p->id}")->assertOk()
            ->assertSee($this->rita->name)->assertSee('Official words')->assertSee('OFFICIAL')->assertSee('Spam content')->assertSee($this->oscar->name);
    }
}
