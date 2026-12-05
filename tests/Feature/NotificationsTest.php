<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\CommunityReport;
use App\Models\FeedbackPost;
use App\Models\Announcement;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Notifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Live notifications: who is told, what the sidebar shows, and that nothing leaks across accounts or barangays. */
class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    private Barangay $a;
    private Barangay $b;
    private User $rita;      // resident A
    private User $oscar;     // resident A
    private User $beto;      // resident B
    private User $adminA;
    private User $adminB;
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->a = Barangay::factory()->create(['name' => 'Barangay Alpha']);
        $this->b = Barangay::factory()->create(['name' => 'Barangay Beta']);
        $this->rita = User::factory()->create(['barangay_id' => $this->a->id, 'name' => 'Rita Alpha']);
        $this->oscar = User::factory()->create(['barangay_id' => $this->a->id, 'name' => 'Oscar Alpha']);
        $this->beto = User::factory()->create(['barangay_id' => $this->b->id, 'name' => 'Beto Beta']);
        $this->adminA = User::factory()->admin()->create(['barangay_id' => $this->a->id]);
        $this->adminB = User::factory()->admin()->create(['barangay_id' => $this->b->id]);
        $this->superAdmin = User::factory()->superAdmin()->create();
    }

    private function unread(User $user, ?string $section = null): int
    {
        return UserNotification::where('user_id', $user->id)->whereNull('read_at')
            ->when($section, fn ($q) => $q->where('section', $section))->count();
    }

    private function report(array $overrides = []): array
    {
        return array_merge(['category' => 'Road and infrastructure', 'title' => 'Big pothole', 'description' => 'A deep pothole near the school gate.', 'location' => 'School gate'], $overrides);
    }

    // ---------------------------------------------------------------- who gets told

    public function test_a_new_submission_notifies_only_the_admins_of_that_barangay(): void
    {
        $this->actingAs($this->rita)->post('/resident/reports', $this->report())->assertSessionHasNoErrors();

        $this->assertSame(1, $this->unread($this->adminA, 'reports'));
        $this->assertSame(0, $this->unread($this->adminB), 'another barangay hears nothing');
        $this->assertSame(0, $this->unread($this->rita), 'the sender is not told about their own submission');
        $this->assertSame(0, $this->unread($this->oscar));
        $this->assertSame(0, $this->unread($this->superAdmin));

        $n = UserNotification::where('user_id', $this->adminA->id)->first();
        $this->assertStringContainsString('Rita Alpha', $n->title);
        $this->assertSame('/admin/reports/'.CommunityReport::first()->id, $n->url);
    }

    public function test_a_status_change_notifies_the_resident_who_owns_the_record(): void
    {
        $this->actingAs($this->rita)->post('/resident/reports', $this->report());
        $record = CommunityReport::first();

        $this->actingAs($this->adminA)->patch("/admin/reports/{$record->id}/status", ['status' => 'under_review', 'remarks' => 'We are checking the site.'])->assertSessionHasNoErrors();

        $this->assertSame(1, $this->unread($this->rita, 'transactions'));
        $n = UserNotification::where('user_id', $this->rita->id)->first();
        $this->assertStringContainsString('Under Review', $n->title);
        $this->assertStringContainsString('We are checking the site.', $n->body);
        $this->assertSame("/resident/reports/{$record->reference_no}", $n->url);

        $this->assertSame(0, $this->unread($this->oscar), 'other residents are not told');
        $this->assertSame(0, $this->unread($this->beto));
        $this->assertSame(0, $this->unread($this->adminA, 'transactions'), 'the admin who made the change is not told');
    }

    public function test_publishing_content_notifies_residents_of_that_barangay_once(): void
    {
        $draft = Announcement::factory()->draft()->create(['barangay_id' => $this->a->id, 'author_id' => $this->adminA->id, 'title' => 'Clean-up drive']);
        $this->assertSame(0, $this->unread($this->rita));

        $this->actingAs($this->adminA)->patch("/admin/announcements/{$draft->id}/publish")->assertRedirect();

        $this->assertSame(1, $this->unread($this->rita, 'announcements'));
        $this->assertSame(1, $this->unread($this->oscar, 'announcements'));
        $this->assertSame(0, $this->unread($this->beto), 'residents of another barangay are not told');
        $this->assertSame(0, $this->unread($this->adminA), 'admins are not told about what they published');
        $this->assertStringContainsString('Clean-up drive', UserNotification::where('user_id', $this->rita->id)->value('body'));

        // Publishing again is refused, so nobody is told twice.
        $this->actingAs($this->adminA)->patch("/admin/announcements/{$draft->id}/publish");
        $this->assertSame(1, $this->unread($this->rita, 'announcements'));
    }

    public function test_inactive_residents_are_not_notified(): void
    {
        $gone = User::factory()->inactive()->create(['barangay_id' => $this->a->id]);
        $draft = Announcement::factory()->draft()->create(['barangay_id' => $this->a->id, 'author_id' => $this->adminA->id]);

        $this->actingAs($this->adminA)->patch("/admin/announcements/{$draft->id}/publish");

        $this->assertSame(0, $this->unread($gone));
    }

    public function test_registration_notifies_barangay_admins_and_super_admins(): void
    {
        $this->post('/register', [
            'name' => 'New Person', 'email' => 'new@example.test', 'phone' => '09171234567', 'barangay_id' => $this->a->id,
            'password' => 'Sup3rSecret1', 'password_confirmation' => 'Sup3rSecret1', 'accept_terms' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, $this->unread($this->adminA, 'residents'));
        $this->assertSame(1, $this->unread($this->superAdmin, 'residents'));
        $this->assertSame(0, $this->unread($this->adminB));
    }

    public function test_verification_and_correction_notify_the_resident(): void
    {
        $pending = User::factory()->pending()->create(['barangay_id' => $this->a->id]);

        $this->actingAs($this->adminA)->post("/admin/residents/{$pending->id}/correction", ['note' => 'Please fix your birth date.']);
        $this->assertSame(1, $this->unread($pending, 'profile'));
        $this->assertStringContainsString('birth date', UserNotification::where('user_id', $pending->id)->value('body'));

        $this->actingAs($this->adminA)->post("/admin/residents/{$pending->id}/verify");
        $this->assertSame(2, $this->unread($pending, 'profile'));
    }

    public function test_freedom_wall_replies_reports_and_official_replies(): void
    {
        $post = FeedbackPost::factory()->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id]);

        $this->actingAs($this->rita)->post("/resident/feedback/{$post->id}/replies", ['body' => 'Thanks everyone'])->assertSessionHasNoErrors();
        $this->assertSame(0, $this->unread($this->rita), 'replying to your own post tells nobody');

        $this->actingAs($this->oscar)->post("/resident/feedback/{$post->id}/replies", ['body' => 'Agree with you!']);
        $this->assertSame(1, $this->unread($this->rita, 'feedback'));

        $this->actingAs($this->adminA)->post("/admin/feedback/{$post->id}/replies", ['body' => 'The barangay is on it.']);
        $this->assertSame(2, $this->unread($this->rita, 'feedback'));

        $this->actingAs($this->oscar)->post("/resident/feedback/{$post->id}/report", ['reason' => 'Spam']);
        $this->assertSame(1, $this->unread($this->adminA, 'feedback'));
        $this->assertSame(1, $this->unread($this->superAdmin, 'content'));
        $this->assertSame(0, $this->unread($this->adminB));
    }

    public function test_inter_barangay_messages_notify_the_other_barangay_only(): void
    {
        $this->actingAs($this->adminA)->post('/admin/inter-barangay', [
            'to_barangay_id' => $this->b->id, 'type' => 'resource', 'priority' => 'normal',
            'subject' => 'Borrow the water truck', 'body' => 'We need it on Saturday morning.',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, $this->unread($this->adminB, 'inter-barangay'));
        $this->assertSame(0, $this->unread($this->adminA));

        // The sidebar number for Inter-Barangay is the live "waiting for your reply" count.
        $this->assertSame(['inter-barangay' => 1], Notifier::badges($this->adminB));
        $this->assertSame([], Notifier::badges($this->adminA));
    }

    public function test_muted_sends_nothing(): void
    {
        Notifier::muted(fn () => Notifier::send([$this->rita], 'transactions', 'Hidden'));
        $this->assertSame(0, UserNotification::count());

        Notifier::send([$this->rita], 'transactions', 'Visible');
        $this->assertSame(1, UserNotification::count());
    }

    // ---------------------------------------------------------------- the page: dots, polling, clearing

    public function test_sidebar_shows_the_number_and_the_summary_endpoint_matches_it(): void
    {
        Notifier::send([$this->rita], 'transactions', 'One');
        Notifier::send([$this->rita], 'transactions', 'Two');
        Notifier::send([$this->rita], 'announcements', 'Three');

        $page = $this->actingAs($this->rita)->get('/resident/dashboard')->assertOk();
        $page->assertSee('data-nav-badge="transactions"  class', false)->assertSee('>2</span>', false)->assertSee('>1</span>', false);
        $page->assertSee('notifications\/summary', false);

        $this->getJson('/notifications/summary')->assertOk()
            ->assertJsonPath('badges.transactions', 2)->assertJsonPath('badges.announcements', 1)
            ->assertJsonPath('latest', []);   // the first call only sets a baseline
    }

    public function test_summary_returns_only_new_items_after_the_baseline_and_only_for_the_signed_in_user(): void
    {
        $this->actingAs($this->rita);
        $first = $this->getJson('/notifications/summary')->assertOk()->json();
        $this->assertSame(0, $first['last_id']);

        Notifier::send([$this->rita], 'transactions', 'For Rita', 'body', '/resident/transactions');
        Notifier::send([$this->oscar], 'transactions', 'For Oscar');

        $next = $this->getJson('/notifications/summary?after='.$first['last_id'])->assertOk()->json();
        $this->assertCount(1, $next['latest']);
        $this->assertSame('For Rita', $next['latest'][0]['title']);
        $this->assertSame(['transactions' => 1], $next['badges']);

        // Nothing new after that baseline.
        $this->getJson('/notifications/summary?after='.$next['last_id'])->assertOk()->assertJsonPath('latest', []);
    }

    public function test_polling_does_not_use_up_other_rate_limits(): void
    {
        $this->actingAs($this->rita);

        // A page open for a while polls every 20 s; many tabs and page loads must not block password changes.
        for ($i = 0; $i < 30; $i++) {
            $this->getJson('/notifications/summary')->assertOk();
        }

        $this->put('/resident/profile/password', ['current_password' => 'wrong-password', 'password' => 'N3wSecret-pass1', 'password_confirmation' => 'N3wSecret-pass1'])
            ->assertStatus(302)   // refused for the wrong password, but not rate limited (429)
            ->assertSessionHasErrors('current_password');
    }

    public function test_summary_needs_a_signed_in_user(): void
    {
        $this->getJson('/notifications/summary')->assertUnauthorized();
    }

    public function test_opening_a_section_clears_its_number_and_leaves_the_others(): void
    {
        Notifier::send([$this->rita], 'transactions', 'Status changed', null, '/resident/reports/ABC');
        Notifier::send([$this->rita], 'announcements', 'New announcement', null, '/resident/announcements/9');

        $this->actingAs($this->rita)->get('/resident/transactions')->assertOk();

        $this->assertSame(0, $this->unread($this->rita, 'transactions'));
        $this->assertSame(1, $this->unread($this->rita, 'announcements'));
    }

    public function test_opening_the_exact_record_clears_only_that_notification(): void
    {
        $report = CommunityReport::factory()->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id]);
        Notifier::send([$this->rita], 'transactions', 'About this one', null, "/resident/reports/{$report->reference_no}");
        Notifier::send([$this->rita], 'transactions', 'About another', null, '/resident/reports/OTHER-1');

        $this->actingAs($this->rita)->get("/resident/reports/{$report->reference_no}")->assertOk();

        $this->assertSame(1, $this->unread($this->rita, 'transactions'));
        $this->assertSame('About another', UserNotification::where('user_id', $this->rita->id)->whereNull('read_at')->value('title'));
    }

    public function test_opening_a_page_never_clears_someone_elses_notifications(): void
    {
        Notifier::send([$this->oscar], 'transactions', 'For Oscar', null, '/resident/transactions');

        $this->actingAs($this->rita)->get('/resident/transactions')->assertOk();

        $this->assertSame(1, $this->unread($this->oscar));
    }

    public function test_every_layout_renders_with_the_live_script(): void
    {
        $this->actingAs($this->rita)->get('/resident/dashboard')->assertOk()->assertSee('id="live-toasts"', false);
        $this->actingAs($this->adminA)->get('/admin/dashboard')->assertOk()->assertSee('id="live-toasts"', false);
        $this->actingAs($this->superAdmin)->get('/superadmin/dashboard')->assertOk()->assertSee('id="live-toasts"', false);
    }

    public function test_titles_are_escaped_when_shown(): void
    {
        Notifier::send([$this->adminA], 'services', '<script>alert(1)</script>');

        $this->actingAs($this->adminA)->get('/admin/dashboard')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }
}
