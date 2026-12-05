<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\FeedbackPost;
use App\Models\FeedbackReply;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Profile photos show up wherever a person appears, for the people who are allowed to see them. */
class AvatarVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private Barangay $a;
    private Barangay $b;
    private User $rita;
    private User $oscar;
    private User $beto;
    private User $adminA;
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');

        $this->a = Barangay::factory()->create();
        $this->b = Barangay::factory()->create();
        $this->rita = User::factory()->create(['barangay_id' => $this->a->id, 'name' => 'Rita Alpha']);
        $this->oscar = User::factory()->create(['barangay_id' => $this->a->id, 'name' => 'Oscar Alpha']);
        $this->beto = User::factory()->create(['barangay_id' => $this->b->id, 'name' => 'Beto Beta']);
        $this->adminA = User::factory()->admin()->create(['barangay_id' => $this->a->id, 'name' => 'Ana Admin']);
        $this->superAdmin = User::factory()->superAdmin()->create(['name' => 'Sam Super']);
    }

    /** Gives the user a stored photo (the file itself is a tiny stub: these tests check who is shown what). */
    private function withPhoto(User $user): string
    {
        $path = 'avatars/'.$user->id.'.jpg';
        Storage::disk('local')->put($path, 'x');
        $user->avatar_path = $path;
        $user->save();

        return $user->fresh()->avatarUrl();
    }

    public function test_freedom_wall_shows_neighbours_and_official_photos_to_residents(): void
    {
        $ritaUrl = $this->withPhoto($this->rita);
        $adminUrl = $this->withPhoto($this->adminA);
        $post = FeedbackPost::factory()->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id, 'message' => 'Street light is fixed, thank you']);
        (new FeedbackReply(['body' => 'Glad to help']))->forceFill(['feedback_post_id' => $post->id, 'user_id' => $this->adminA->id, 'is_official' => true])->save();

        $this->actingAs($this->oscar)->get('/resident/feedback')->assertOk()
            ->assertSee($ritaUrl, false)    // the author's photo
            ->assertSee($adminUrl, false);  // the official reply's photo
    }

    public function test_anonymous_posts_never_reveal_the_authors_photo_to_other_residents(): void
    {
        $ritaUrl = $this->withPhoto($this->rita);
        FeedbackPost::factory()->anonymous()->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id, 'message' => 'Please fix the road']);

        $this->actingAs($this->oscar)->get('/resident/feedback')->assertOk()->assertSee('Please fix the road')->assertDontSee($ritaUrl, false);
        // The author still sees their own photo next to their own post.
        $this->actingAs($this->rita)->get('/resident/feedback')->assertOk()->assertSee($ritaUrl, false);
    }

    public function test_residents_of_another_barangay_never_see_the_wall_of_this_one(): void
    {
        $ritaUrl = $this->withPhoto($this->rita);
        FeedbackPost::factory()->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id]);

        $this->actingAs($this->beto)->get('/resident/feedback')->assertOk()->assertDontSee($ritaUrl, false);
        $this->actingAs($this->beto)->get($ritaUrl)->assertNotFound();
    }

    public function test_admin_pages_show_resident_photos(): void
    {
        $ritaUrl = $this->withPhoto($this->rita);
        $record = ServiceRequest::factory()->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id]);
        $post = FeedbackPost::factory()->create(['barangay_id' => $this->a->id, 'user_id' => $this->rita->id]);

        $this->actingAs($this->adminA);
        $this->get('/admin/residents')->assertOk()->assertSee($ritaUrl, false);
        $this->get('/admin/residents/'.$this->rita->id)->assertOk()->assertSee($ritaUrl, false);
        $this->get('/admin/services')->assertOk()->assertSee($ritaUrl, false);
        $this->get('/admin/services/'.$record->id)->assertOk()->assertSee($ritaUrl, false);
        $this->get('/admin/feedback')->assertOk()->assertSee($ritaUrl, false);
        $this->get('/admin/feedback/'.$post->id)->assertOk()->assertSee($ritaUrl, false);
        $this->get('/admin/dashboard')->assertOk()->assertSee($ritaUrl, false);   // "needs your attention" queue
    }

    public function test_super_admin_lists_show_photos(): void
    {
        $ritaUrl = $this->withPhoto($this->rita);
        $adminUrl = $this->withPhoto($this->adminA);

        $this->actingAs($this->superAdmin)->get('/superadmin/residents')->assertOk()->assertSee($ritaUrl, false);
        $this->get('/superadmin/admins')->assertOk()->assertSee($adminUrl, false);
        $this->get($ritaUrl)->assertOk();
    }

    public function test_people_without_a_photo_still_get_their_initial(): void
    {
        $this->actingAs($this->adminA)->get('/admin/residents')->assertOk()->assertSee('>R</div>', false);
    }

    public function test_the_photo_url_changes_when_the_photo_changes(): void
    {
        $first = $this->withPhoto($this->rita);
        $this->rita->avatar_path = 'avatars/other.jpg';
        $this->rita->save();

        $this->assertNotSame($first, $this->rita->fresh()->avatarUrl(), 'browsers must not keep showing the old picture');
    }
}
