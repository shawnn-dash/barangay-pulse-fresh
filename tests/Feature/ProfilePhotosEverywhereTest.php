<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\CommunityReport;
use App\Models\FeedbackPost;
use App\Models\FeedbackReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** A profile photo shows wherever that person appears, to the people allowed to see it. */
class ProfilePhotosEverywhereTest extends TestCase
{
    use RefreshDatabase;

    private Barangay $a;
    private Barangay $b;
    private User $rita;
    private User $oscar;
    private User $adminA;
    private User $adminB;
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');

        $this->a = Barangay::factory()->create(['name' => 'Barangay Alpha']);
        $this->b = Barangay::factory()->create(['name' => 'Barangay Beta']);
        $this->rita = $this->withPhoto(User::factory()->create(['barangay_id' => $this->a->id, 'name' => 'Rita Alpha']));
        $this->oscar = User::factory()->create(['barangay_id' => $this->a->id, 'name' => 'Oscar Alpha']);
        $this->adminA = $this->withPhoto(User::factory()->admin()->create(['barangay_id' => $this->a->id, 'name' => 'Ana Admin']));
        $this->adminB = $this->withPhoto(User::factory()->admin()->create(['barangay_id' => $this->b->id, 'name' => 'Ben Admin']));
        $this->superAdmin = User::factory()->superAdmin()->create();
    }

    private function reply(FeedbackPost $post, User $by, bool $official): void
    {
        $reply = new FeedbackReply(['body' => 'A reply']);
        $reply->forceFill(['feedback_post_id' => $post->id, 'user_id' => $by->id, 'is_official' => $official])->save();
    }

    private function withPhoto(User $user): User
    {
        $path = 'avatars/'.$user->id.'-test.jpg';
        Storage::disk('local')->put($path, 'not-a-real-image-but-served-as-is');
        $user->avatar_path = $path;
        $user->save();

        return $user;
    }

    public function test_the_freedom_wall_shows_photos_of_authors_and_repliers_but_never_of_anonymous_posters(): void
    {
        $this->withPhoto($this->oscar);
        $open = FeedbackPost::factory()->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id, 'message' => 'Open post by Rita']);
        $this->reply($open, $this->adminA, true);
        FeedbackPost::factory()->anonymous()->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id, 'message' => 'Secret post']);

        $page = $this->actingAs($this->oscar)->get('/resident/feedback')->assertOk()->assertSee('Open post by Rita');
        $page->assertSee($this->rita->avatarUrl(), false)->assertSee($this->adminA->avatarUrl(), false)->assertSee($this->oscar->avatarUrl(), false);

        // Rita's only other post is anonymous: her photo must not be tied to it. Take the anonymous post alone.
        $open->delete();
        $anon = $this->actingAs($this->oscar)->get('/resident/feedback')->assertOk()->assertSee('Secret post');
        $anon->assertDontSee($this->rita->avatarUrl(), false);
    }

    public function test_the_authors_own_anonymous_post_still_shows_their_photo_to_them(): void
    {
        FeedbackPost::factory()->anonymous()->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id, 'message' => 'Mine, anonymous']);

        $this->actingAs($this->rita)->get('/resident/feedback')->assertOk()->assertSee($this->rita->avatarUrl(), false);
    }

    public function test_a_resident_without_a_photo_still_gets_the_initial_letter(): void
    {
        FeedbackPost::factory()->create(['barangay_id' => $this->a->id, 'user_id' => $this->oscar->id, 'message' => 'Post by Oscar']);

        $page = $this->actingAs($this->rita)->get('/resident/feedback')->assertOk()->assertSee('Post by Oscar');
        $page->assertSee('aria-hidden="true">O</div>', false);
    }

    public function test_admin_pages_show_resident_photos(): void
    {
        $report = CommunityReport::factory()->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id]);
        $post = FeedbackPost::factory()->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id]);
        $this->reply($post, $this->adminA, true);
        $this->actingAs($this->adminA);
        $url = $this->rita->avatarUrl();

        $this->get('/admin/residents')->assertOk()->assertSee($url, false);
        $this->get("/admin/residents/{$this->rita->id}")->assertOk()->assertSee($url, false);
        $this->get('/admin/reports')->assertOk()->assertSee($url, false);
        $this->get("/admin/reports/{$report->id}")->assertOk()->assertSee($url, false);
        $this->get('/admin/dashboard')->assertOk()->assertSee($url, false);
        $this->get('/admin/feedback')->assertOk()->assertSee($url, false);
        $this->get("/admin/feedback/{$post->id}")->assertOk()->assertSee($url, false)->assertSee($this->adminA->avatarUrl(), false);
    }

    public function test_the_super_admin_sees_photos_in_the_resident_and_admin_lists(): void
    {
        $this->actingAs($this->superAdmin);

        $this->get('/superadmin/residents')->assertOk()->assertSee($this->rita->avatarUrl(), false);
        $this->get('/superadmin/admins')->assertOk()->assertSee($this->adminA->avatarUrl(), false)->assertSee($this->adminB->avatarUrl(), false);
        $this->get($this->rita->avatarUrl())->assertOk();
    }

    public function test_inter_barangay_conversations_show_the_other_admins_photo(): void
    {
        $this->actingAs($this->adminA)->post('/admin/inter-barangay', [
            'to_barangay_id' => $this->b->id, 'type' => 'resource', 'priority' => 'normal',
            'subject' => 'Borrow the water truck', 'body' => 'We need it on Saturday morning.',
        ])->assertSessionHasNoErrors();
        $id = \App\Models\CoordinationRequest::value('id');

        $this->actingAs($this->adminB)->get("/admin/inter-barangay/{$id}")->assertOk()->assertSee($this->adminA->avatarUrl(), false);
        $this->get($this->adminA->avatarUrl())->assertOk();
    }

    public function test_photo_urls_only_work_for_people_who_may_see_them(): void
    {
        $outsider = User::factory()->create(['barangay_id' => $this->b->id]);

        $this->actingAs($outsider)->get($this->rita->avatarUrl())->assertNotFound();
        $this->actingAs($this->oscar)->get($this->rita->avatarUrl())->assertOk();
    }
}
