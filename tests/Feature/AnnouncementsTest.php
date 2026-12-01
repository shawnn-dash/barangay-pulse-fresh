<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnnouncementsTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private Barangay $a;

    private Barangay $b;

    private User $adminA;

    private User $adminB;

    private User $rita;    // Barangay A, Purok 1

    private User $oscar;   // Barangay A, Purok 2

    private User $beto;    // Barangay B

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
        $this->beto = User::factory()->create(['barangay_id' => $this->b->id, 'purok' => 'Purok 1']);
    }

    private function make(Barangay $barangay, array $attrs = []): Announcement
    {
        $admin = $barangay->is($this->a) ? $this->adminA : $this->adminB;

        return Announcement::factory()->create(array_merge(['barangay_id' => $barangay->id, 'author_id' => $admin->id], $attrs));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Water interruption', 'category' => 'Advisory',
            'body' => 'Water will be off on Saturday morning for repairs.', 'action' => 'draft',
        ], $overrides);
    }

    private function png(string $name = 'banner.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG));
    }

    // ================================================================ Admin: create / read / update

    public function test_admin_pages_open_and_list_only_the_own_barangay(): void
    {
        $own = $this->make($this->a, ['title' => 'Alpha notice']);
        $this->make($this->b, ['title' => 'Beta notice']);

        $this->actingAs($this->adminA);
        $this->get('/admin/announcements')->assertOk()->assertSee('Alpha notice')->assertDontSee('Beta notice');
        $this->get('/admin/announcements/create')->assertOk();
        $this->get("/admin/announcements/{$own->id}/edit")->assertOk()->assertSee('Alpha notice');
    }

    public function test_an_announcement_can_be_saved_as_a_draft_and_the_server_sets_the_owner(): void
    {
        $this->actingAs($this->adminA)->post('/admin/announcements', $this->payload([
            'is_urgent' => '1',
            // none of these may be accepted from the request:
            'barangay_id' => $this->b->id, 'author_id' => $this->adminB->id, 'status' => 'published', 'published_at' => now()->toDateTimeString(),
        ]))->assertRedirect('/admin/announcements')->assertSessionHas('status');

        $a = Announcement::firstOrFail();
        $this->assertSame($this->a->id, $a->barangay_id);
        $this->assertSame($this->adminA->id, $a->author_id);
        $this->assertSame('draft', $a->status);
        $this->assertNull($a->published_at);
        $this->assertTrue($a->is_urgent);
        $this->assertDatabaseHas('activity_logs', ['action' => 'announcement.created', 'barangay_id' => $this->a->id]);
    }

    public function test_an_announcement_can_be_published_straight_away(): void
    {
        $this->actingAs($this->adminA)->post('/admin/announcements', $this->payload(['action' => 'publish']))->assertSessionHas('status');

        $a = Announcement::firstOrFail();
        $this->assertSame('published', $a->status);
        $this->assertNotNull($a->published_at);
        $this->actingAs($this->rita)->get('/resident/announcements')->assertSee('Water interruption');
    }

    public function test_validation(): void
    {
        $this->actingAs($this->adminA);

        $this->post('/admin/announcements', [])->assertSessionHasErrors(['title', 'category', 'body']);
        $this->post('/admin/announcements', $this->payload(['category' => 'Made up']))->assertSessionHasErrors('category');
        $this->post('/admin/announcements', $this->payload(['body' => 'Short']))->assertSessionHasErrors('body');
        $this->post('/admin/announcements', $this->payload(['audience_purok' => 'Purok 99']))->assertSessionHasErrors('audience_purok');
        $this->assertSame(0, Announcement::count());

        // Purok 1 really has residents in this barangay, so it is allowed.
        $this->post('/admin/announcements', $this->payload(['audience_purok' => 'Purok 1']))->assertSessionHasNoErrors();
        $this->assertSame('Purok 1', Announcement::firstOrFail()->audience_purok);
    }

    public function test_an_announcement_can_be_edited(): void
    {
        $a = $this->make($this->a, ['title' => 'Old title']);

        $this->actingAs($this->adminA)->put("/admin/announcements/{$a->id}", $this->payload(['title' => 'New title', 'is_urgent' => '1']))
            ->assertRedirect('/admin/announcements');

        $a->refresh();
        $this->assertSame('New title', $a->title);
        $this->assertTrue($a->is_urgent);
        $this->assertSame('published', $a->status);   // saving changes does not change the status
        $this->assertSame($this->a->id, $a->barangay_id);
    }

    public function test_a_draft_can_be_published_from_the_edit_form(): void
    {
        $a = $this->make($this->a, ['status' => 'draft', 'published_at' => null]);

        $this->actingAs($this->adminA)->put("/admin/announcements/{$a->id}", $this->payload(['action' => 'publish']));

        $this->assertSame('published', $a->fresh()->status);
    }

    // ================================================================ Admin: lifecycle (no delete)

    public function test_publish_unpublish_archive_and_restore(): void
    {
        $a = $this->make($this->a, ['status' => 'draft', 'published_at' => null]);
        $this->actingAs($this->adminA);

        $this->patch("/admin/announcements/{$a->id}/publish")->assertSessionHas('status');
        $this->assertSame('published', $a->fresh()->status);

        $this->patch("/admin/announcements/{$a->id}/unpublish")->assertSessionHas('status');
        $this->assertSame('draft', $a->fresh()->status);

        $this->patch("/admin/announcements/{$a->id}/archive")->assertSessionHas('status');
        $this->assertSame('archived', $a->fresh()->status);

        $this->patch("/admin/announcements/{$a->id}/restore")->assertSessionHas('status');
        $this->assertSame('draft', $a->fresh()->status);

        $this->assertDatabaseHas('activity_logs', ['action' => 'announcement.archive']);
    }

    public function test_invalid_lifecycle_moves_are_refused(): void
    {
        $draft = $this->make($this->a, ['status' => 'draft', 'published_at' => null]);
        $published = $this->make($this->a);
        $archived = $this->make($this->a, ['status' => 'archived']);
        $this->actingAs($this->adminA);

        $this->patch("/admin/announcements/{$published->id}/publish")->assertSessionHas('warning');
        $this->patch("/admin/announcements/{$draft->id}/unpublish")->assertSessionHas('warning');
        $this->patch("/admin/announcements/{$draft->id}/restore")->assertSessionHas('warning');
        $this->patch("/admin/announcements/{$archived->id}/archive")->assertSessionHas('warning');
        $this->patch("/admin/announcements/{$archived->id}/publish")->assertSessionHas('warning');   // must be restored first

        $this->assertSame('archived', $archived->fresh()->status);
        $this->get("/admin/announcements/{$archived->id}/edit")->assertSessionHas('warning');
        $this->put("/admin/announcements/{$archived->id}", $this->payload(['title' => 'Changed']))->assertSessionHas('warning');
        $this->assertNotSame('Changed', $archived->fresh()->title);
    }

    public function test_announcements_cannot_be_deleted(): void
    {
        $a = $this->make($this->a);

        $this->actingAs($this->adminA)->delete("/admin/announcements/{$a->id}")->assertStatus(405);
        $this->assertDatabaseHas('announcements', ['id' => $a->id]);
    }

    public function test_the_list_can_be_filtered_and_searched(): void
    {
        $this->make($this->a, ['title' => 'Draft one', 'status' => 'draft', 'published_at' => null, 'category' => 'Health']);
        $this->make($this->a, ['title' => 'Live one', 'category' => 'Advisory']);
        $this->make($this->a, ['title' => 'Old one', 'status' => 'archived', 'category' => 'Advisory']);
        $this->actingAs($this->adminA);

        $titles = fn (string $q) => $this->get('/admin/announcements'.$q)->assertOk()->viewData('records')->getCollection()->pluck('title')->sort()->values()->all();

        $this->assertSame(['Draft one'], $titles('?status=draft'));
        $this->assertSame(['Live one'], $titles('?status=published'));
        $this->assertSame(['Old one'], $titles('?status=archived'));
        $this->assertSame(['Draft one'], $titles('?category=Health'));
        $this->assertSame(['Live one'], $titles('?q=Live'));
        $this->assertCount(3, $titles(''));
    }

    // ================================================================ Isolation and roles

    public function test_an_admin_cannot_touch_another_barangays_announcements(): void
    {
        $foreign = $this->make($this->b, ['title' => 'Beta notice']);
        $this->actingAs($this->adminA);

        $this->get("/admin/announcements/{$foreign->id}/edit")->assertNotFound();
        $this->put("/admin/announcements/{$foreign->id}", $this->payload(['title' => 'Hijacked']))->assertNotFound();
        foreach (['publish', 'unpublish', 'archive', 'restore'] as $verb) {
            $this->patch("/admin/announcements/{$foreign->id}/{$verb}")->assertNotFound();
        }

        $foreign->refresh();
        $this->assertSame('Beta notice', $foreign->title);
        $this->assertSame('published', $foreign->status);
    }

    public function test_roles_and_guests(): void
    {
        $a = $this->make($this->a);

        $this->get('/admin/announcements')->assertRedirect('/admin/login');
        $this->get('/resident/announcements')->assertRedirect('/');

        $this->actingAs($this->rita);
        $this->get('/admin/announcements')->assertForbidden();
        $this->post('/admin/announcements', $this->payload())->assertForbidden();
        $this->patch("/admin/announcements/{$a->id}/archive")->assertForbidden();

        $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/announcements')->assertForbidden();
        $this->actingAs($this->adminA)->get('/resident/announcements')->assertForbidden();
        $this->assertSame(1, Announcement::count());
    }

    // ================================================================ Residents

    public function test_residents_only_see_published_announcements_of_their_own_barangay(): void
    {
        $this->make($this->a, ['title' => 'Visible one']);
        $this->make($this->a, ['title' => 'Hidden draft', 'status' => 'draft', 'published_at' => null]);
        $this->make($this->a, ['title' => 'Hidden archived', 'status' => 'archived']);
        $this->make($this->b, ['title' => 'Other barangay']);

        $titles = $this->actingAs($this->rita)->get('/resident/announcements')->assertOk()
            ->viewData('announcements')->getCollection()->pluck('title')->all();

        $this->assertSame(['Visible one'], $titles);
    }

    public function test_an_announcement_can_be_aimed_at_one_purok(): void
    {
        $all = $this->make($this->a, ['title' => 'For everyone']);
        $p1 = $this->make($this->a, ['title' => 'Purok one only', 'audience_purok' => 'Purok 1']);

        $titles = fn (User $u) => $this->actingAs($u)->get('/resident/announcements')->viewData('announcements')->getCollection()->pluck('title')->sort()->values()->all();

        $this->assertSame(['For everyone', 'Purok one only'], $titles($this->rita));
        $this->assertSame(['For everyone'], $titles($this->oscar));

        $this->actingAs($this->rita)->get("/resident/announcements/{$p1->id}")->assertOk();
        $this->actingAs($this->oscar)->get("/resident/announcements/{$p1->id}")->assertNotFound();
        $this->get("/resident/announcements/{$all->id}")->assertOk();
    }

    public function test_residents_cannot_open_unpublished_or_foreign_announcements(): void
    {
        $draft = $this->make($this->a, ['status' => 'draft', 'published_at' => null]);
        $archived = $this->make($this->a, ['status' => 'archived']);
        $foreign = $this->make($this->b);
        $this->actingAs($this->rita);

        foreach ([$draft, $archived, $foreign] as $a) {
            $this->get("/resident/announcements/{$a->id}")->assertNotFound();
        }
    }

    public function test_urgent_announcements_come_first_and_the_list_is_searchable_and_paged(): void
    {
        $this->make($this->a, ['title' => 'Routine', 'published_at' => now()]);
        $this->make($this->a, ['title' => 'Urgent older', 'is_urgent' => true, 'published_at' => now()->subDays(3), 'category' => 'Public Safety']);
        $this->actingAs($this->rita);

        $first = fn (string $q) => $this->get('/resident/announcements'.$q)->viewData('announcements')->getCollection()->pluck('title')->all();

        $this->assertSame(['Urgent older', 'Routine'], $first(''));
        $this->assertSame(['Urgent older'], $first('?category=Public Safety'));
        $this->assertSame(['Routine'], $first('?q=Routine'));

        Announcement::factory()->count(10)->create(['barangay_id' => $this->a->id, 'author_id' => $this->adminA->id]);
        $this->get('/resident/announcements')->assertViewHas('announcements', fn ($p) => $p->total() === 12 && $p->count() === 9 && $p->lastPage() === 2);
    }

    public function test_unverified_residents_can_still_read_announcements(): void
    {
        $this->make($this->a, ['title' => 'Public notice']);
        $pending = User::factory()->pending()->create(['barangay_id' => $this->a->id]);

        $this->actingAs($pending)->get('/resident/announcements')->assertOk()->assertSee('Public notice');
    }

    public function test_user_text_is_escaped(): void
    {
        $script = "<script>alert('x')</script>";
        $a = $this->make($this->a, ['title' => $script, 'body' => "Hello {$script} world, please read this."]);

        $this->actingAs($this->rita)->get("/resident/announcements/{$a->id}")->assertOk()->assertDontSee($script, false)->assertSee(e($script), false);
        $this->get('/resident/announcements')->assertDontSee($script, false);
        $this->actingAs($this->adminA)->get('/admin/announcements')->assertDontSee($script, false);
    }

    // ================================================================ Banner images

    public function test_a_banner_is_private_and_served_only_to_people_who_may_see_the_announcement(): void
    {
        Storage::fake('local');
        $this->actingAs($this->adminA)->post('/admin/announcements', $this->payload(['action' => 'publish', 'banner' => $this->png()]))->assertSessionHasNoErrors();

        $a = Announcement::firstOrFail();
        Storage::disk('local')->assertExists($a->banner_path);
        $this->assertStringStartsWith('banners/', $a->banner_path);
        $url = route('media.show', ['announcements', $a->id]);

        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->rita)->get($url)->assertOk();
        $this->get('/resident/announcements')->assertSee($url, false)->assertDontSee('banners/', false);

        $this->actingAs($this->beto)->get($url)->assertNotFound();      // other barangay
        $this->actingAs($this->adminB)->get($url)->assertNotFound();
        auth()->logout();
        $this->get($url)->assertRedirect('/');                          // not signed in
    }

    public function test_the_banner_of_an_unpublished_announcement_is_hidden_from_residents(): void
    {
        Storage::fake('local');
        $this->actingAs($this->adminA)->post('/admin/announcements', $this->payload(['banner' => $this->png()]));
        $a = Announcement::firstOrFail();
        $url = route('media.show', ['announcements', $a->id]);

        $this->get($url)->assertOk();                                   // the admin who owns it
        $this->actingAs($this->rita)->get($url)->assertNotFound();      // still a draft
    }

    public function test_only_real_images_are_accepted_and_a_new_banner_replaces_the_old_one(): void
    {
        Storage::fake('local');
        $this->actingAs($this->adminA);

        foreach (['x.php' => '<?php echo 1;', 'x.svg' => '<svg xmlns="http://www.w3.org/2000/svg"></svg>', 'x.pdf' => '%PDF-1.4'] as $name => $content) {
            $this->post('/admin/announcements', $this->payload(['banner' => UploadedFile::fake()->createWithContent($name, $content)]))->assertSessionHasErrors('banner');
        }
        $this->post('/admin/announcements', $this->payload(['banner' => UploadedFile::fake()->create('big.png', 5000, 'image/png')]))->assertSessionHasErrors('banner');
        $this->assertSame(0, Announcement::count());
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->post('/admin/announcements', $this->payload(['banner' => $this->png('one.png')]));
        $a = Announcement::firstOrFail();
        $old = $a->banner_path;

        $this->put("/admin/announcements/{$a->id}", $this->payload(['banner' => $this->png('two.png')]))->assertSessionHasNoErrors();

        $a->refresh();
        $this->assertNotSame($old, $a->banner_path);
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($a->banner_path);

        // Saving again without a file keeps the banner.
        $kept = $a->banner_path;
        $this->put("/admin/announcements/{$a->id}", $this->payload(['title' => 'Retitled']));
        $this->assertSame($kept, $a->fresh()->banner_path);
    }
}
