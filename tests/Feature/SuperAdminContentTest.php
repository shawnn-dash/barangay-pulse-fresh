<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\CommunityReport;
use App\Models\FeedbackPost;
use App\Models\FeedbackReport;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminContentTest extends TestCase
{
    use RefreshDatabase;

    private Barangay $a;

    private Barangay $b;

    private User $super;

    private User $adminA;

    private User $rita;

    private User $beto;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->a = Barangay::factory()->create(['name' => 'Barangay Alpha']);
        $this->b = Barangay::factory()->create(['name' => 'Barangay Beta']);
        $this->super = User::factory()->superAdmin()->create();
        $this->adminA = User::factory()->admin()->create(['barangay_id' => $this->a->id]);
        $adminB = User::factory()->admin()->create(['barangay_id' => $this->b->id]);
        $this->rita = User::factory()->create(['barangay_id' => $this->a->id]);
        $this->beto = User::factory()->create(['barangay_id' => $adminB->barangay_id]);
    }

    private function inBarangay(string $class, Barangay $barangay, array $attrs = [])
    {
        $admin = $barangay->is($this->a) ? $this->adminA : User::where('barangay_id', $barangay->id)->where('role', 'admin')->firstOrFail();
        $owner = ['announcements' => 'author_id'];
        $creator = $class === Announcement::class ? 'author_id' : 'created_by';
        $base = ['barangay_id' => $barangay->id];

        if (in_array($class, [Announcement::class, Activity::class, Project::class], true)) {
            $base[$creator] = $admin->id;
        } elseif ($class === FeedbackPost::class) {
            $base['user_id'] = $barangay->is($this->a) ? $this->rita->id : $this->beto->id;
        } elseif ($class === CommunityReport::class) {
            $base['user_id'] = $barangay->is($this->a) ? $this->rita->id : $this->beto->id;
        }

        return $class::factory()->create(array_merge($base, $attrs));
    }

    // ================================================================ Content overview

    public function test_only_the_super_admin_can_open_the_overview_and_moderate(): void
    {
        $a = $this->inBarangay(Announcement::class, $this->a);
        $post = $this->inBarangay(FeedbackPost::class, $this->a);

        $this->get('/superadmin/content')->assertRedirect('/admin/login');

        foreach ([$this->adminA, $this->rita] as $user) {
            $this->actingAs($user);
            $this->get('/superadmin/content')->assertForbidden();
            $this->post("/superadmin/content/announcements/{$a->id}/archive")->assertForbidden();
            $this->post("/superadmin/content/feedback/{$post->id}/hide", ['reason' => 'x'])->assertForbidden();
        }

        $this->assertSame('published', $a->fresh()->status);
        $this->assertFalse($post->fresh()->is_hidden);
    }

    public function test_every_content_type_lists_records_from_all_barangays_and_can_be_filtered(): void
    {
        $this->inBarangay(Announcement::class, $this->a, ['title' => 'Alpha notice']);
        $this->inBarangay(Announcement::class, $this->b, ['title' => 'Beta notice', 'status' => 'draft', 'published_at' => null]);
        $this->inBarangay(Activity::class, $this->a, ['title' => 'Alpha event']);
        $this->inBarangay(Project::class, $this->b, ['title' => 'Beta project']);
        $this->inBarangay(FeedbackPost::class, $this->a, ['message' => 'Alpha wall post']);
        $this->inBarangay(FeedbackPost::class, $this->b, ['message' => 'Beta hidden post', 'is_hidden' => true]);
        $this->actingAs($this->super);

        $this->get('/superadmin/content')->assertOk()->assertSee('Alpha notice')->assertSee('Beta notice');
        $this->get('/superadmin/content?type=activities')->assertOk()->assertSee('Alpha event');
        $this->get('/superadmin/content?type=projects')->assertOk()->assertSee('Beta project')->assertSee('Barangay Beta');
        $this->get('/superadmin/content?type=feedback')->assertOk()->assertSee('Alpha wall post')->assertSee('Beta hidden post');
        $this->get('/superadmin/content?type=nonsense')->assertOk()->assertSee('Alpha notice');   // falls back to announcements

        $titles = fn (string $q) => $this->get('/superadmin/content'.$q)->viewData('records')->getCollection()->pluck('title')->all();
        $this->assertSame(['Alpha notice'], $titles("?barangay={$this->a->id}"));
        $this->assertSame(['Beta notice'], $titles('?status=draft'));
        $this->assertSame(['Alpha notice'], $titles('?q=Alpha'));

        $msgs = fn (string $q) => $this->get('/superadmin/content?type=feedback'.$q)->viewData('records')->getCollection()->pluck('message')->all();
        $this->assertSame(['Beta hidden post'], $msgs('&status=hidden'));
        $this->assertSame(['Alpha wall post'], $msgs('&status=visible'));
        $this->assertSame(['Alpha wall post'], $msgs("&barangay={$this->a->id}"));
    }

    public function test_the_overview_is_paginated(): void
    {
        Announcement::factory()->count(17)->create(['barangay_id' => $this->a->id, 'author_id' => $this->adminA->id]);

        $this->actingAs($this->super)->get('/superadmin/content')->assertViewHas('records', fn ($p) => $p->total() === 17 && $p->count() === 15 && $p->lastPage() === 2);
    }

    // ================================================================ Moderation

    public function test_the_super_admin_can_archive_content_of_any_barangay_and_it_is_audited(): void
    {
        $this->actingAs($this->super);

        foreach ([['announcements', Announcement::class], ['activities', Activity::class], ['projects', Project::class]] as [$type, $class]) {
            $record = $this->inBarangay($class, $this->b);

            $this->post("/superadmin/content/{$type}/{$record->id}/archive")->assertSessionHas('status');
            $this->assertSame('archived', $record->fresh()->status);
            $this->assertDatabaseHas('activity_logs', ['action' => 'content.archived_by_superadmin', 'user_id' => $this->super->id, 'barangay_id' => $this->b->id]);

            $this->post("/superadmin/content/{$type}/{$record->id}/archive")->assertSessionHas('warning');
        }
    }

    public function test_archived_content_disappears_for_residents_but_is_kept(): void
    {
        $a = $this->inBarangay(Announcement::class, $this->a, ['title' => 'Inappropriate notice']);
        $this->actingAs($this->rita)->get('/resident/announcements')->assertSee('Inappropriate notice');

        $this->actingAs($this->super)->post("/superadmin/content/announcements/{$a->id}/archive");

        $this->actingAs($this->rita)->get('/resident/announcements')->assertDontSee('Inappropriate notice');
        $this->assertDatabaseHas('announcements', ['id' => $a->id]);
    }

    public function test_only_announcements_activities_and_projects_can_be_archived_this_way(): void
    {
        $post = $this->inBarangay(FeedbackPost::class, $this->a);
        $this->actingAs($this->super);

        $this->post("/superadmin/content/feedback/{$post->id}/archive")->assertNotFound();
        $this->post('/superadmin/content/widgets/1/archive')->assertNotFound();
        $this->post('/superadmin/content/announcements/99999/archive')->assertNotFound();
    }

    public function test_a_freedom_wall_post_can_be_hidden_with_a_reason(): void
    {
        $post = $this->inBarangay(FeedbackPost::class, $this->b);
        $report = new FeedbackReport(['reason' => 'Abusive']);
        $report->forceFill(['feedback_post_id' => $post->id, 'user_id' => $this->beto->id])->save();
        $this->actingAs($this->super);

        $this->post("/superadmin/content/feedback/{$post->id}/hide", [])->assertSessionHasErrors('reason');
        $this->assertFalse($post->fresh()->is_hidden);

        $this->post("/superadmin/content/feedback/{$post->id}/hide", ['reason' => 'Hate speech'])->assertSessionHas('status');
        $post->refresh();
        $this->assertTrue($post->is_hidden);
        $this->assertSame('Hate speech', $post->hidden_reason);
        $this->assertSame($this->super->id, $post->hidden_by);
        $this->assertNotNull($report->fresh()->resolved_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'content.feedback_hidden_by_superadmin', 'barangay_id' => $this->b->id]);

        $this->post("/superadmin/content/feedback/{$post->id}/hide", ['reason' => 'Again'])->assertSessionHas('warning');
        $this->actingAs($this->beto)->get('/resident/feedback')->assertDontSee($post->message);
    }

    // ================================================================ Dashboard numbers

    public function test_dashboard_counts_are_real_and_can_be_filtered_by_barangay(): void
    {
        Announcement::factory()->count(2)->create(['barangay_id' => $this->a->id, 'author_id' => $this->adminA->id]);
        $this->inBarangay(Announcement::class, $this->a, ['status' => 'draft', 'published_at' => null]);
        $this->inBarangay(Announcement::class, $this->b);

        $this->inBarangay(Activity::class, $this->a);
        $this->inBarangay(Activity::class, $this->a);
        $this->inBarangay(Activity::class, $this->a, ['status' => 'archived']);
        $this->inBarangay(Activity::class, $this->b);

        $this->inBarangay(Project::class, $this->a);
        $this->inBarangay(Project::class, $this->a, ['status' => 'draft', 'published_at' => null]);
        $this->inBarangay(Project::class, $this->b);
        $this->inBarangay(Project::class, $this->b);

        $this->inBarangay(CommunityReport::class, $this->a);
        $this->inBarangay(CommunityReport::class, $this->a);
        $this->inBarangay(CommunityReport::class, $this->b);

        foreach (range(1, 3) as $i) {
            $this->inBarangay(FeedbackPost::class, $this->a);
        }
        $this->inBarangay(FeedbackPost::class, $this->b);

        $this->actingAs($this->super);

        $this->get('/superadmin/dashboard')->assertOk()->assertViewHas('stats', fn ($s) => $s['announcements_published'] === 3
            && $s['activities_total'] === 3 && $s['projects_published'] === 3 && $s['reports_total'] === 3 && $s['feedback_posts'] === 4);

        $this->get("/superadmin/dashboard?barangay={$this->a->id}")->assertViewHas('stats', fn ($s) => $s['announcements_published'] === 2
            && $s['activities_total'] === 2 && $s['projects_published'] === 1 && $s['reports_total'] === 2 && $s['feedback_posts'] === 3);

        $this->get("/superadmin/dashboard?barangay={$this->b->id}")->assertViewHas('stats', fn ($s) => $s['announcements_published'] === 1
            && $s['activities_total'] === 1 && $s['projects_published'] === 2 && $s['reports_total'] === 1 && $s['feedback_posts'] === 1);
    }
}
