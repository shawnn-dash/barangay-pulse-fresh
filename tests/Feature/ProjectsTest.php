<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\CommunityReport;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectsTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private Barangay $a;

    private Barangay $b;

    private User $adminA;

    private User $adminB;

    private User $rita;

    private User $beto;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->a = Barangay::factory()->create();
        $this->b = Barangay::factory()->create();
        $this->adminA = User::factory()->admin()->create(['barangay_id' => $this->a->id]);
        $this->adminB = User::factory()->admin()->create(['barangay_id' => $this->b->id]);
        $this->rita = User::factory()->create(['barangay_id' => $this->a->id]);
        $this->beto = User::factory()->create(['barangay_id' => $this->b->id]);
    }

    private function make(Barangay $barangay, array $attrs = []): Project
    {
        $admin = $barangay->is($this->a) ? $this->adminA : $this->adminB;

        return Project::factory()->create(array_merge(['barangay_id' => $barangay->id, 'created_by' => $admin->id], $attrs));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Drainage rehabilitation', 'description' => 'Desilting of the main drainage canal.', 'location' => 'Purok 4',
            'category' => 'Drainage', 'budget' => 150000, 'fund_source' => 'Barangay development fund',
            'start_date' => now()->addDay()->format('Y-m-d'), 'target_date' => now()->addDays(60)->format('Y-m-d'),
            'phase' => 'planned', 'progress' => 0, 'action' => 'draft',
        ], $overrides);
    }

    private function editPayload(Project $p, array $overrides = []): array
    {
        return array_merge([
            'title' => $p->title, 'description' => $p->description, 'location' => $p->location, 'category' => $p->category,
            'budget' => $p->budget, 'start_date' => $p->start_date?->format('Y-m-d'), 'target_date' => $p->target_date?->format('Y-m-d'), 'action' => 'draft',
        ], $overrides);
    }

    private function update(array $overrides = []): array
    {
        return array_merge(['phase' => 'ongoing', 'progress' => 60, 'note' => 'First section of the work is finished.'], $overrides);
    }

    // ================================================================ Admin: create / read / update

    public function test_admin_pages_open_and_list_only_the_own_barangay(): void
    {
        $own = $this->make($this->a, ['title' => 'Alpha road']);
        $this->make($this->b, ['title' => 'Beta road']);

        $this->actingAs($this->adminA);
        $this->get('/admin/infrastructure')->assertOk()->assertSee('Alpha road')->assertDontSee('Beta road');
        $this->get('/admin/infrastructure/create')->assertOk();
        $this->get("/admin/infrastructure/{$own->id}")->assertOk()->assertSee('Alpha road');
        $this->get("/admin/infrastructure/{$own->id}/edit")->assertOk();
    }

    public function test_the_summary_cards_are_real_and_exclude_archived_projects(): void
    {
        $this->make($this->a, ['phase' => 'ongoing', 'budget' => 100000]);
        $this->make($this->a, ['phase' => 'ongoing', 'budget' => 50000, 'status' => 'draft', 'published_at' => null]);
        $this->make($this->a, ['phase' => 'completed', 'progress' => 100, 'budget' => 25000]);
        $this->make($this->a, ['phase' => 'cancelled', 'budget' => 999999]);
        $this->make($this->a, ['phase' => 'ongoing', 'budget' => 777777, 'status' => 'archived']);
        $this->make($this->b, ['phase' => 'ongoing', 'budget' => 555555]);

        $this->actingAs($this->adminA)->get('/admin/infrastructure')->assertViewHas('metrics', fn ($m) => $m['total'] === 4 && $m['ongoing'] === 2 && $m['completed'] === 1 && (float) $m['budget'] === 175000.0);
    }

    public function test_the_infrastructure_reports_panel_shows_real_open_reports_of_this_barangay_only(): void
    {
        $mk = fn (Barangay $b, User $u, array $attrs) => CommunityReport::factory()->create(array_merge(['barangay_id' => $b->id, 'user_id' => $u->id], $attrs));
        $mk($this->a, $this->rita, ['title' => 'Pothole by the school', 'category' => 'Road and infrastructure']);
        $mk($this->a, $this->rita, ['title' => 'Noisy karaoke', 'category' => 'Noise']);
        $mk($this->a, $this->rita, ['title' => 'Fixed drain', 'category' => 'Flooding and drainage', 'status' => 'resolved']);
        $mk($this->b, $this->beto, ['title' => 'Beta pothole', 'category' => 'Road and infrastructure']);

        $this->actingAs($this->adminA)->get('/admin/infrastructure')->assertOk()
            ->assertSee('Pothole by the school')->assertDontSee('Noisy karaoke')->assertDontSee('Fixed drain')->assertDontSee('Beta pothole');
    }

    public function test_a_project_can_be_created_and_the_server_sets_the_owner(): void
    {
        $this->actingAs($this->adminA)->post('/admin/infrastructure', $this->payload([
            'barangay_id' => $this->b->id, 'created_by' => $this->adminB->id, 'status' => 'published', 'completed_on' => now()->format('Y-m-d'),
        ]))->assertRedirect('/admin/infrastructure')->assertSessionHas('status');

        $p = Project::firstOrFail();
        $this->assertSame($this->a->id, $p->barangay_id);
        $this->assertSame($this->adminA->id, $p->created_by);
        $this->assertSame('draft', $p->status);
        $this->assertSame('planned', $p->phase);
        $this->assertSame(0, $p->progress);
        $this->assertNull($p->completed_on);
        $this->assertEquals(150000, $p->budget);
        $this->assertDatabaseHas('activity_logs', ['action' => 'project.created', 'barangay_id' => $this->a->id]);
    }

    public function test_a_project_can_be_published_straight_away(): void
    {
        $this->actingAs($this->adminA)->post('/admin/infrastructure', $this->payload(['action' => 'publish', 'phase' => 'ongoing', 'progress' => 25]));

        $this->assertSame('published', Project::firstOrFail()->status);
        $this->actingAs($this->rita)->get('/resident/infrastructure')->assertSee('Drainage rehabilitation');
    }

    public function test_validation(): void
    {
        $this->actingAs($this->adminA);

        $this->post('/admin/infrastructure', [])->assertSessionHasErrors(['title', 'description', 'location', 'category', 'phase']);
        $this->post('/admin/infrastructure', $this->payload(['category' => 'Made up']))->assertSessionHasErrors('category');
        $this->post('/admin/infrastructure', $this->payload(['phase' => 'completed']))->assertSessionHasErrors('phase');   // cannot start finished
        $this->post('/admin/infrastructure', $this->payload(['progress' => 100]))->assertSessionHasErrors('progress');
        $this->post('/admin/infrastructure', $this->payload(['budget' => -5]))->assertSessionHasErrors('budget');
        $this->post('/admin/infrastructure', $this->payload(['target_date' => now()->format('Y-m-d'), 'start_date' => now()->addDays(5)->format('Y-m-d')]))->assertSessionHasErrors('target_date');
        $this->assertSame(0, Project::count());

        $this->post('/admin/infrastructure', $this->payload(['budget' => null, 'fund_source' => null, 'start_date' => null, 'target_date' => null]))->assertSessionHasNoErrors();
        $this->assertSame(1, Project::count());
    }

    public function test_editing_changes_the_details_but_never_the_phase_or_progress(): void
    {
        $p = $this->make($this->a, ['title' => 'Old name', 'phase' => 'ongoing', 'progress' => 40]);

        $this->actingAs($this->adminA)->put("/admin/infrastructure/{$p->id}", $this->editPayload($p, ['title' => 'New name', 'phase' => 'completed', 'progress' => 100]))
            ->assertSessionHasNoErrors()->assertRedirect('/admin/infrastructure');

        $p->refresh();
        $this->assertSame('New name', $p->title);
        $this->assertSame('ongoing', $p->phase);
        $this->assertSame(40, $p->progress);
        $this->assertSame('published', $p->status);
    }

    // ================================================================ Progress updates

    public function test_a_progress_update_changes_the_project_and_leaves_a_history(): void
    {
        $p = $this->make($this->a, ['phase' => 'ongoing', 'progress' => 40]);

        $this->actingAs($this->adminA)->post("/admin/infrastructure/{$p->id}/updates", $this->update())
            ->assertRedirect()->assertSessionHas('status');

        $p->refresh();
        $this->assertSame(60, $p->progress);
        $this->assertSame('ongoing', $p->phase);
        $this->assertSame(1, $p->updates()->count());
        $u = $p->updates()->first();
        $this->assertSame(60, $u->progress);
        $this->assertSame('First section of the work is finished.', $u->note);
        $this->assertSame($this->adminA->id, $u->user_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'project.updated_progress', 'barangay_id' => $this->a->id]);

        $this->get("/admin/infrastructure/{$p->id}")->assertSee('First section of the work is finished.')->assertSee('60%');
    }

    public function test_progress_update_rules(): void
    {
        $p = $this->make($this->a, ['phase' => 'ongoing', 'progress' => 40]);
        $url = "/admin/infrastructure/{$p->id}/updates";
        $this->actingAs($this->adminA);

        $this->post($url, $this->update(['progress' => 30]))->assertSessionHasErrors('progress');              // cannot go backwards
        $this->post($url, $this->update(['progress' => 100]))->assertSessionHasErrors('phase');                // 100% needs "completed"
        $this->post($url, $this->update(['phase' => 'planned']))->assertSessionHasErrors('phase');             // cannot un-start
        $this->post($url, $this->update(['phase' => 'bogus']))->assertSessionHasErrors('phase');
        $this->post($url, $this->update(['note' => '']))->assertSessionHasErrors('note');
        $this->post($url, $this->update(['progress' => 101]))->assertSessionHasErrors('progress');
        $this->assertSame(0, $p->updates()->count());
        $this->assertSame(40, $p->fresh()->progress);

        $this->post($url, $this->update(['phase' => 'on_hold', 'progress' => 40, 'note' => 'Waiting for materials.']))->assertSessionHasNoErrors();
        $this->assertSame('on_hold', $p->fresh()->phase);
        $this->post($url, $this->update(['phase' => 'ongoing', 'progress' => 55, 'note' => 'Work resumed.']))->assertSessionHasNoErrors();
        $this->assertSame(2, $p->updates()->count());
    }

    public function test_a_planned_project_can_be_started(): void
    {
        $p = $this->make($this->a, ['phase' => 'planned', 'progress' => 0]);

        $this->actingAs($this->adminA)->post("/admin/infrastructure/{$p->id}/updates", $this->update(['phase' => 'ongoing', 'progress' => 5, 'note' => 'Site cleared.']))->assertSessionHasNoErrors();

        $this->assertSame('ongoing', $p->fresh()->phase);
    }

    public function test_completing_a_project_forces_100_percent_and_closes_it(): void
    {
        $p = $this->make($this->a, ['phase' => 'ongoing', 'progress' => 40]);
        $url = "/admin/infrastructure/{$p->id}/updates";
        $this->actingAs($this->adminA);

        $this->post($url, $this->update(['phase' => 'completed', 'progress' => 10, 'note' => 'Turned over to the barangay.']))->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertSame('completed', $p->phase);
        $this->assertSame(100, $p->progress);
        $this->assertSame(today()->format('Y-m-d'), $p->completed_on->format('Y-m-d'));

        // A finished project accepts no more updates.
        $this->post($url, $this->update(['progress' => 100]))->assertSessionHas('warning');
        $this->assertSame(1, $p->updates()->count());
        $this->get("/admin/infrastructure/{$p->id}")->assertSee('closed to further updates');
    }

    public function test_a_cancelled_project_accepts_no_more_updates(): void
    {
        $p = $this->make($this->a, ['phase' => 'ongoing', 'progress' => 20]);
        $url = "/admin/infrastructure/{$p->id}/updates";
        $this->actingAs($this->adminA);

        $this->post($url, $this->update(['phase' => 'cancelled', 'progress' => 20, 'note' => 'Funding was withdrawn.']))->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $p->fresh()->phase);

        $this->post($url, $this->update())->assertSessionHas('warning');
        $this->assertSame(1, $p->updates()->count());
    }

    public function test_updates_can_be_posted_while_a_project_is_still_a_draft_but_stay_hidden(): void
    {
        $p = $this->make($this->a, ['status' => 'draft', 'published_at' => null, 'phase' => 'planned', 'progress' => 0]);

        $this->actingAs($this->adminA)->post("/admin/infrastructure/{$p->id}/updates", $this->update(['phase' => 'ongoing', 'progress' => 10, 'note' => 'Prep work.']))->assertSessionHasNoErrors();
        $this->actingAs($this->rita)->get("/resident/infrastructure/{$p->id}")->assertNotFound();
    }

    // ================================================================ Lifecycle (no delete)

    public function test_publish_unpublish_archive_restore_and_no_delete(): void
    {
        $p = $this->make($this->a, ['status' => 'draft', 'published_at' => null]);
        $this->actingAs($this->adminA);

        $this->patch("/admin/infrastructure/{$p->id}/publish");
        $this->assertSame('published', $p->fresh()->status);
        $this->patch("/admin/infrastructure/{$p->id}/unpublish");
        $this->assertSame('draft', $p->fresh()->status);
        $this->patch("/admin/infrastructure/{$p->id}/archive");
        $this->assertSame('archived', $p->fresh()->status);
        $this->get("/admin/infrastructure/{$p->id}/edit")->assertSessionHas('warning');
        $this->patch("/admin/infrastructure/{$p->id}/restore");
        $this->assertSame('draft', $p->fresh()->status);

        $this->delete("/admin/infrastructure/{$p->id}")->assertStatus(405);
        $this->assertDatabaseHas('projects', ['id' => $p->id]);
    }

    public function test_the_list_can_be_filtered_and_searched(): void
    {
        $this->make($this->a, ['title' => 'River wall', 'phase' => 'ongoing', 'category' => 'Drainage', 'location' => 'Riverside']);
        $this->make($this->a, ['title' => 'Health post', 'phase' => 'completed', 'progress' => 100, 'category' => 'Health Facility']);
        $this->make($this->a, ['title' => 'Draft school', 'status' => 'draft', 'published_at' => null, 'phase' => 'planned', 'category' => 'School']);
        $this->actingAs($this->adminA);

        $titles = fn (string $q) => $this->get('/admin/infrastructure'.$q)->assertOk()->viewData('records')->getCollection()->pluck('title')->sort()->values()->all();

        $this->assertSame(['River wall'], $titles('?phase=ongoing'));
        $this->assertSame(['Health post'], $titles('?phase=completed'));
        $this->assertSame(['Health post'], $titles('?category=Health Facility'));
        $this->assertSame(['River wall'], $titles('?q=Riverside'));
        $this->assertSame(['Draft school'], $titles('?status=draft'));
        $this->assertCount(3, $titles(''));
    }

    // ================================================================ Isolation and roles

    public function test_an_admin_cannot_touch_another_barangays_projects(): void
    {
        $foreign = $this->make($this->b, ['title' => 'Beta bridge', 'phase' => 'ongoing', 'progress' => 30]);
        $this->actingAs($this->adminA);

        $this->get("/admin/infrastructure/{$foreign->id}")->assertNotFound();
        $this->get("/admin/infrastructure/{$foreign->id}/edit")->assertNotFound();
        $this->put("/admin/infrastructure/{$foreign->id}", $this->payload(['title' => 'Hijacked']))->assertNotFound();
        $this->post("/admin/infrastructure/{$foreign->id}/updates", $this->update())->assertNotFound();
        foreach (['publish', 'unpublish', 'archive', 'restore'] as $verb) {
            $this->patch("/admin/infrastructure/{$foreign->id}/{$verb}")->assertNotFound();
        }

        $foreign->refresh();
        $this->assertSame('Beta bridge', $foreign->title);
        $this->assertSame(30, $foreign->progress);
        $this->assertSame(0, $foreign->updates()->count());
    }

    public function test_roles_and_guests(): void
    {
        $p = $this->make($this->a);

        $this->get('/admin/infrastructure')->assertRedirect('/admin/login');
        $this->get('/resident/infrastructure')->assertRedirect('/');

        $this->actingAs($this->rita);
        $this->get('/admin/infrastructure')->assertForbidden();
        $this->post('/admin/infrastructure', $this->payload())->assertForbidden();
        $this->post("/admin/infrastructure/{$p->id}/updates", $this->update())->assertForbidden();

        $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/infrastructure')->assertForbidden();
        $this->actingAs($this->adminA)->get('/resident/infrastructure')->assertForbidden();
        $this->assertSame(0, $p->updates()->count());
    }

    // ================================================================ Residents

    public function test_residents_only_see_published_projects_of_their_own_barangay(): void
    {
        $this->make($this->a, ['title' => 'Visible project']);
        $this->make($this->a, ['title' => 'Draft project', 'status' => 'draft', 'published_at' => null]);
        $this->make($this->a, ['title' => 'Archived project', 'status' => 'archived']);
        $this->make($this->b, ['title' => 'Other barangay project']);

        $titles = $this->actingAs($this->rita)->get('/resident/infrastructure')->assertOk()->viewData('projects')->getCollection()->pluck('title')->all();

        $this->assertSame(['Visible project'], $titles);
    }

    public function test_the_resident_summary_counts_only_visible_projects_and_ongoing_come_first(): void
    {
        $this->make($this->a, ['title' => 'Finished', 'phase' => 'completed', 'progress' => 100]);
        $this->make($this->a, ['title' => 'Upcoming', 'phase' => 'planned', 'progress' => 0]);
        $this->make($this->a, ['title' => 'Underway', 'phase' => 'ongoing']);
        $this->make($this->a, ['title' => 'Hidden', 'phase' => 'ongoing', 'status' => 'draft', 'published_at' => null]);
        $this->make($this->b, ['title' => 'Foreign', 'phase' => 'ongoing']);

        $page = $this->actingAs($this->rita)->get('/resident/infrastructure')->assertOk();
        $page->assertViewHas('metrics', fn ($m) => $m['total'] === 3 && $m['ongoing'] === 1 && $m['completed'] === 1);
        $this->assertSame(['Underway', 'Upcoming', 'Finished'], $page->viewData('projects')->getCollection()->pluck('title')->all());
    }

    public function test_the_resident_list_is_filterable_searchable_and_paged(): void
    {
        $this->make($this->a, ['title' => 'River wall', 'phase' => 'ongoing', 'category' => 'Drainage', 'location' => 'Riverside']);
        $this->make($this->a, ['title' => 'Health post', 'phase' => 'completed', 'progress' => 100, 'category' => 'Health Facility']);
        $this->actingAs($this->rita);

        $titles = fn (string $q) => $this->get('/resident/infrastructure'.$q)->viewData('projects')->getCollection()->pluck('title')->all();

        $this->assertSame(['River wall'], $titles('?phase=ongoing'));
        $this->assertSame(['Health post'], $titles('?category=Health Facility'));
        $this->assertSame(['River wall'], $titles('?q=Riverside'));

        Project::factory()->count(10)->create(['barangay_id' => $this->a->id, 'created_by' => $this->adminA->id]);
        $this->get('/resident/infrastructure')->assertViewHas('projects', fn ($p) => $p->total() === 12 && $p->count() === 9 && $p->lastPage() === 2);
    }

    public function test_a_resident_sees_the_project_details_and_progress_history(): void
    {
        $p = $this->make($this->a, ['title' => 'Court roofing', 'budget' => 250000, 'fund_source' => 'Barangay fund', 'phase' => 'ongoing', 'progress' => 40]);
        $this->actingAs($this->adminA)->post("/admin/infrastructure/{$p->id}/updates", $this->update(['note' => 'Roof trusses installed.']));

        $this->actingAs($this->rita)->get("/resident/infrastructure/{$p->id}")->assertOk()
            ->assertSee('Court roofing')->assertSee('₱250,000.00')->assertSee('Barangay fund')->assertSee('Roof trusses installed.')->assertSee('60%');
    }

    public function test_residents_cannot_open_unpublished_or_foreign_projects_and_unverified_ones_can_read(): void
    {
        $this->actingAs($this->rita);
        foreach ([$this->make($this->a, ['status' => 'draft', 'published_at' => null]), $this->make($this->a, ['status' => 'archived']), $this->make($this->b)] as $p) {
            $this->get("/resident/infrastructure/{$p->id}")->assertNotFound();
        }

        $visible = $this->make($this->a, ['title' => 'Open to all']);
        $pending = User::factory()->pending()->create(['barangay_id' => $this->a->id]);
        $this->actingAs($pending)->get("/resident/infrastructure/{$visible->id}")->assertOk()->assertSee('Open to all');
    }

    public function test_user_text_is_escaped(): void
    {
        $script = "<script>alert('x')</script>";
        $p = $this->make($this->a, ['title' => $script, 'location' => $script, 'description' => "Details {$script} here, please read.", 'fund_source' => $script]);
        $this->actingAs($this->adminA)->post("/admin/infrastructure/{$p->id}/updates", $this->update(['note' => "Note {$script} done"]));

        $this->actingAs($this->rita);
        $this->get("/resident/infrastructure/{$p->id}")->assertOk()->assertDontSee($script, false)->assertSee(e($script), false);
        $this->get('/resident/infrastructure')->assertDontSee($script, false);
        $this->actingAs($this->adminA)->get("/admin/infrastructure/{$p->id}")->assertDontSee($script, false);
        $this->get('/admin/infrastructure')->assertDontSee($script, false);
    }

    public function test_the_project_photo_follows_the_visibility_of_the_project(): void
    {
        Storage::fake('local');
        $photo = UploadedFile::fake()->createWithContent('site.png', base64_decode(self::PNG));
        $this->actingAs($this->adminA)->post('/admin/infrastructure', $this->payload(['banner' => $photo]))->assertSessionHasNoErrors();
        $p = Project::firstOrFail();
        Storage::disk('local')->assertExists($p->banner_path);
        $url = route('media.show', ['projects', $p->id]);

        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');        // the admin
        $this->actingAs($this->rita)->get($url)->assertNotFound();                      // still a draft
        $this->actingAs($this->adminA)->patch("/admin/infrastructure/{$p->id}/publish");
        $this->actingAs($this->rita)->get($url)->assertOk();                            // published
        $this->actingAs($this->beto)->get($url)->assertNotFound();                      // other barangay
        $this->actingAs($this->adminB)->get($url)->assertNotFound();
    }
}
