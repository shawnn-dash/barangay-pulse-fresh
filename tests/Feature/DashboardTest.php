<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityLog;
use App\Models\ActivityRegistration;
use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\BlotterReport;
use App\Models\CommunityReport;
use App\Models\FeedbackPost;
use App\Models\FeedbackReport;
use App\Models\HealthAppointment;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\BarangayAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Phase 7: the dashboards show real, correctly scoped numbers. */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Barangay $a;

    private Barangay $b;

    private User $adminA;

    private User $adminB;

    private User $rita;   // verified resident of A

    private User $beto;   // verified resident of B

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->a = Barangay::factory()->create(['name' => 'Barangay Alpha']);
        $this->b = Barangay::factory()->create(['name' => 'Barangay Bravo']);
        $this->adminA = User::factory()->admin()->create(['barangay_id' => $this->a->id, 'name' => 'Ana Admin']);
        $this->adminB = User::factory()->admin()->create(['barangay_id' => $this->b->id]);
        $this->rita = User::factory()->create(['barangay_id' => $this->a->id, 'name' => 'Rita Resident']);
        $this->beto = User::factory()->create(['barangay_id' => $this->b->id, 'name' => 'Beto Other']);
    }

    private function service(User $resident, string $status = 'pending', array $extra = []): ServiceRequest
    {
        return ServiceRequest::factory()->status($status)->create(['barangay_id' => $resident->barangay_id, 'user_id' => $resident->id] + $extra);
    }

    // ---------- Barangay Admin ----------

    public function test_admin_dashboard_shows_only_own_barangay_counts(): void
    {
        $this->service($this->rita);
        $this->service($this->rita, 'under_review');
        $this->service($this->rita, 'approved');                // not waiting any more
        $this->service($this->beto);                            // other barangay
        BlotterReport::factory()->status('pending')->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id]);
        HealthAppointment::factory()->status('pending')->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id]);
        CommunityReport::factory()->status('in_progress')->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id]);
        CommunityReport::factory()->status('pending')->create(['barangay_id' => $this->b->id, 'user_id' => $this->beto->id]);
        User::factory()->create(['barangay_id' => $this->a->id, 'verification_status' => User::VERIFICATION_PENDING]);
        User::factory()->create(['barangay_id' => $this->b->id, 'verification_status' => User::VERIFICATION_PENDING]);

        $counts = BarangayAnalytics::counts($this->a->id);

        $this->assertSame(1, $counts['pending_services']);        // approved and under_review are not "pending"
        $this->assertSame(1, $counts['pending_blotter']);
        $this->assertSame(1, $counts['pending_appointments']);
        $this->assertSame(0, $counts['pending_reports']);          // the only own report is in_progress
        $this->assertSame(1, $counts['open_reports']);
        $this->assertSame(1, $counts['pending_verifications']);
        $this->assertSame(2 + 1 + 1 + 1, $counts['open_total']);   // 2 services + blotter + health + report
        $this->assertSame(2, $counts['residents']);                // rita + the resident awaiting verification
    }

    public function test_admin_dashboard_renders_real_data_and_never_leaks_other_barangays(): void
    {
        $this->service($this->rita, 'pending', ['purpose' => 'Scholarship paperwork']);
        $this->service($this->beto, 'pending', ['purpose' => 'SECRET-OTHER-BARANGAY']);

        $response = $this->actingAs($this->adminA)->get('/admin/dashboard');

        $response->assertOk()
            ->assertSee('Barangay Alpha')
            ->assertSee('Rita Resident')
            ->assertSee('Waiting for Action')
            ->assertDontSee('Beto Other')
            ->assertDontSee('SECRET-OTHER-BARANGAY')
            ->assertDontSee('Maria Clara')      // the old hard-coded mockup rows are gone
            ->assertDontSee('Jose Rizal');
    }

    public function test_admin_dashboard_ignores_a_barangay_in_the_request(): void
    {
        $this->service($this->beto, 'pending');

        $this->actingAs($this->adminA)->get('/admin/dashboard?barangay='.$this->b->id.'&barangay_id='.$this->b->id)
            ->assertOk()
            ->assertDontSee('Beto Other')
            ->assertSee('Barangay Alpha');
    }

    public function test_admin_dashboard_empty_state(): void
    {
        $this->actingAs($this->adminA)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Nothing is waiting')
            ->assertSee('No admin actions recorded yet');
    }

    public function test_queue_links_to_the_record_and_flags_old_pending_items(): void
    {
        $old = $this->service($this->rita);
        $old->forceFill(['created_at' => now()->subDays(5)])->save();
        $this->service($this->rita, 'pending');

        $attention = BarangayAnalytics::queue($this->a->id, 3, oldestFirst: true, overdueOnly: true);

        $this->assertCount(1, $attention);
        $this->assertTrue($attention->first()->overdue);
        $this->assertSame(route('admin.services.show', $old->id), $attention->first()->url);

        $this->actingAs($this->adminA)->get('/admin/dashboard')->assertOk()->assertSee('Needs Attention')->assertSee('Waiting 5 days');
    }

    public function test_queue_is_newest_first_and_mixes_transaction_types(): void
    {
        $this->service($this->rita)->forceFill(['created_at' => now()->subDays(2)])->save();
        $blotter = BlotterReport::factory()->status('pending')->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id]);

        $queue = BarangayAnalytics::queue($this->a->id, 8);

        $this->assertSame(['blotter', 'service'], $queue->pluck('kind')->all());
        $this->assertSame(route('admin.blotter.show', $blotter->id), $queue->first()->url);
    }

    public function test_monthly_trend_buckets_by_month_and_scopes_to_barangay(): void
    {
        $this->service($this->rita);                                                          // this month
        $this->service($this->rita)->forceFill(['created_at' => now()->subMonths(2)])->save(); // two months ago
        $this->service($this->rita)->forceFill(['created_at' => now()->subMonths(9)])->save(); // outside the window
        $this->service($this->beto);                                                          // other barangay

        $trend = BarangayAnalytics::monthlyTrend($this->a->id, 6);

        $this->assertCount(6, $trend);
        $this->assertSame(now()->format('M'), $trend[5]['label']);
        $this->assertSame(1, $trend[5]['total']);
        $this->assertSame(1, $trend[3]['total']);
        $this->assertSame(2, array_sum(array_column($trend, 'total')));
        $this->assertSame(1, $trend[5]['by_type']['service']);

        // Platform-wide (null) includes the other barangay too.
        $this->assertSame(3, array_sum(array_column(BarangayAnalytics::monthlyTrend(null, 6), 'total')));
    }

    public function test_status_breakdown_groups_every_status(): void
    {
        $this->service($this->rita, 'pending');
        $this->service($this->rita, 'approved');
        $this->service($this->rita, 'completed');
        $this->service($this->rita, 'rejected');
        BlotterReport::factory()->status('resolved')->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id]);
        CommunityReport::factory()->status('in_progress')->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id]);
        $this->service($this->beto, 'pending');

        $this->assertSame(
            ['Waiting' => 1, 'In process' => 2, 'Done' => 2, 'Closed' => 1],
            BarangayAnalytics::statusBreakdown($this->a->id),
        );
    }

    public function test_every_known_status_belongs_to_exactly_one_group(): void
    {
        $grouped = collect(BarangayAnalytics::STATUS_GROUPS)->flatten();
        $this->assertSame($grouped->count(), $grouped->unique()->count(), 'a status is listed in two groups');

        foreach (BarangayAnalytics::TYPES as [$model]) {
            foreach ($model::STATUSES as $status) {
                $this->assertContains($status, $grouped->all(), "{$model} status '{$status}' is not in any breakdown group");
            }
        }
    }

    public function test_average_response_time(): void
    {
        $this->assertNull(BarangayAnalytics::averageResponseHours($this->a->id));

        $one = $this->service($this->rita, 'approved');
        $one->forceFill(['created_at' => now()->subHours(10), 'handled_at' => now()->subHours(8)])->save();   // 2 h
        $two = $this->service($this->rita, 'approved');
        $two->forceFill(['created_at' => now()->subHours(10), 'handled_at' => now()->subHours(4)])->save();   // 6 h
        $far = $this->service($this->beto, 'approved');
        $far->forceFill(['created_at' => now()->subHours(100), 'handled_at' => now()->subHours(1)])->save();  // other barangay

        $this->assertEquals(4.0, BarangayAnalytics::averageResponseHours($this->a->id));
    }

    public function test_community_counters_and_flagged_posts(): void
    {
        Announcement::factory()->create(['barangay_id' => $this->a->id, 'author_id' => $this->adminA->id]);
        Announcement::factory()->draft()->create(['barangay_id' => $this->a->id, 'author_id' => $this->adminA->id]);
        Activity::factory()->create(['barangay_id' => $this->a->id, 'created_by' => $this->adminA->id]);
        Activity::factory()->cancelled()->create(['barangay_id' => $this->a->id, 'created_by' => $this->adminA->id]);
        Activity::factory()->past()->create(['barangay_id' => $this->a->id, 'created_by' => $this->adminA->id]);

        $post = FeedbackPost::factory()->concern()->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id]);
        FeedbackPost::factory()->concern()->create(['barangay_id' => $this->b->id, 'user_id' => $this->beto->id]);
        FeedbackReport::forceCreate(['feedback_post_id' => $post->id, 'user_id' => $this->adminA->id, 'reason' => 'Spam']);

        $counts = BarangayAnalytics::counts($this->a->id);

        $this->assertSame(1, $counts['announcements']);
        $this->assertSame(1, $counts['upcoming_activities']);   // drafts excluded: cancelled and past are not "upcoming"
        $this->assertSame(1, $counts['open_feedback']);
        $this->assertSame(1, $counts['flagged_posts']);
        $this->assertSame(0, BarangayAnalytics::counts($this->b->id)['flagged_posts']);
    }

    public function test_recent_activity_shows_only_own_barangay_logs(): void
    {
        ActivityLog::record('x.test', 'Posted the water notice', null, $this->a->id, $this->adminA->id);
        ActivityLog::record('x.test', 'OTHER-BARANGAY-LOG', null, $this->b->id, $this->adminB->id);

        $this->actingAs($this->adminA)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Posted the water notice')
            ->assertDontSee('OTHER-BARANGAY-LOG');
    }

    public function test_dashboard_stays_forbidden_for_other_roles_and_guests(): void
    {
        $this->get('/admin/dashboard')->assertRedirect();
        $this->actingAs($this->rita)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs(User::factory()->superAdmin()->create(['barangay_id' => null]))->get('/admin/dashboard')->assertForbidden();
    }

    // ---------- Resident ----------

    public function test_resident_dashboard_shows_own_numbers_only(): void
    {
        $this->service($this->rita, 'pending');
        $this->service($this->rita, 'under_review');
        $this->service($this->rita, 'approved');
        $this->service($this->rita, 'cancelled');
        $this->service($this->beto, 'pending');   // someone else's

        $activity = Activity::factory()->create(['barangay_id' => $this->a->id, 'created_by' => $this->adminA->id, 'title' => 'Zumba at the Hall']);
        ActivityRegistration::forceCreate([
            'reference_no' => 'EVT-26-ABCDEF', 'activity_id' => $activity->id, 'user_id' => $this->rita->id,
            'barangay_id' => $this->a->id, 'status' => 'registered',
        ]);

        $response = $this->actingAs($this->rita)->get('/resident/dashboard');

        $response->assertOk()->assertViewHas('stats', ['in_progress' => 2, 'ready' => 1, 'upcoming_events' => 1]);
    }

    public function test_resident_community_updates_are_real_and_scoped(): void
    {
        Announcement::factory()->create(['barangay_id' => $this->a->id, 'author_id' => $this->adminA->id, 'title' => 'Alpha water advisory']);
        Announcement::factory()->create(['barangay_id' => $this->a->id, 'author_id' => $this->adminA->id, 'title' => 'Alpha draft', 'status' => 'draft', 'published_at' => null]);
        Announcement::factory()->create(['barangay_id' => $this->b->id, 'author_id' => $this->adminB->id, 'title' => 'Bravo only notice']);
        Announcement::factory()->create(['barangay_id' => $this->a->id, 'author_id' => $this->adminA->id, 'title' => 'Purok 9 meeting', 'audience_purok' => 'Purok 9']);
        Activity::factory()->create(['barangay_id' => $this->a->id, 'created_by' => $this->adminA->id, 'title' => 'Alpha clean-up']);
        Activity::factory()->youthOnly()->create(['barangay_id' => $this->a->id, 'created_by' => $this->adminA->id, 'title' => 'Youth-only league']);

        $this->actingAs($this->rita)->get('/resident/dashboard')
            ->assertOk()
            ->assertSee('Alpha water advisory')
            ->assertSee('Alpha clean-up')
            ->assertDontSee('Alpha draft')
            ->assertDontSee('Bravo only notice')
            ->assertDontSee('Purok 9 meeting')       // addressed to another purok (rita is Purok 1)
            ->assertDontSee('Youth-only league')     // rita is not a youth member
            ->assertDontSee('Weekend Community Clean-up Drive')   // the old hard-coded mockup is gone
            ->assertDontSee('Free Vaccination Day');
    }

    public function test_resident_dashboard_empty_states(): void
    {
        $this->actingAs($this->rita)->get('/resident/dashboard')
            ->assertOk()
            ->assertSee('No announcements from your barangay yet.')
            ->assertSee('No upcoming events right now.');
    }

    public function test_header_shows_an_initial_not_a_photo_and_no_bell_or_dropdown_arrow(): void
    {
        $bell = 'M12 22c1.1 0 2-.9 2-2h-4';          // the decorative bell icon path
        $chevron = 'd="M19 9l-7 7-7-7"';             // the decorative dropdown arrow path

        foreach ([[$this->rita, '/resident/dashboard', 'R'], [$this->adminA, '/admin/dashboard', 'A']] as [$user, $url, $initial]) {
            $this->actingAs($user)->get($url)
                ->assertOk()
                ->assertDontSee('fbprof.jpg', false)
                ->assertDontSee($bell, false)
                ->assertDontSee($chevron, false)
                ->assertSeeInOrder(['rounded-full bg-brand-teal', $initial, $user->name], false);
        }
    }

    // ---------- Super Admin ----------

    public function test_super_admin_dashboard_has_platform_and_filtered_analytics(): void
    {
        $super = User::factory()->superAdmin()->create(['barangay_id' => null]);
        $this->service($this->rita);
        $this->service($this->beto);

        $all = $this->actingAs($super)->get('/superadmin/dashboard');
        $all->assertOk()->assertSee('Transactions per Month')->assertSee('All barangays');
        $this->assertSame(2, array_sum(array_column($all->viewData('trend'), 'total')));

        $one = $this->actingAs($super)->get('/superadmin/dashboard?barangay='.$this->a->id);
        $one->assertOk()->assertSee('Barangay Alpha');
        $this->assertSame(1, array_sum(array_column($one->viewData('trend'), 'total')));
        $this->assertSame(1, $one->viewData('breakdown')['Waiting']);
    }
}
