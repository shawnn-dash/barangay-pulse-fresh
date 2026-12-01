<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityRegistration;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActivitiesTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private Barangay $a;

    private Barangay $b;

    private User $adminA;

    private User $adminB;

    private User $rita;      // Barangay A, verified resident

    private User $yuri;      // Barangay A, verified youth member

    private User $beto;      // Barangay B

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->a = Barangay::factory()->create();
        $this->b = Barangay::factory()->create();
        $this->adminA = User::factory()->admin()->create(['barangay_id' => $this->a->id]);
        $this->adminB = User::factory()->admin()->create(['barangay_id' => $this->b->id]);
        $this->rita = User::factory()->create(['barangay_id' => $this->a->id]);
        $this->yuri = User::factory()->youth()->create(['barangay_id' => $this->a->id]);
        $this->beto = User::factory()->create(['barangay_id' => $this->b->id]);
    }

    private function make(Barangay $barangay, array $attrs = []): Activity
    {
        $admin = $barangay->is($this->a) ? $this->adminA : $this->adminB;

        return Activity::factory()->create(array_merge(['barangay_id' => $barangay->id, 'created_by' => $admin->id], $attrs));
    }

    private function enroll(Activity $activity, User $user, string $status = 'registered'): ActivityRegistration
    {
        $row = new ActivityRegistration;
        $row->forceFill([
            'reference_no' => ActivityRegistration::newReference(), 'activity_id' => $activity->id,
            'user_id' => $user->id, 'barangay_id' => $activity->barangay_id, 'status' => $status,
        ])->save();

        return $row;
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Basketball tournament', 'category' => 'Sports', 'participation' => 'open',
            'start_date' => now()->addDays(3)->format('Y-m-d'), 'start_time' => '09:00',
            'end_date' => now()->addDays(3)->format('Y-m-d'), 'end_time' => '12:00',
            'venue' => 'Covered court', 'description' => 'Inter-purok basketball games for everyone.', 'capacity' => 20, 'action' => 'draft',
        ], $overrides);
    }

    /** A valid edit form for an existing activity. */
    private function payloadFor(Activity $a, array $overrides = []): array
    {
        // array_merge so that $overrides WIN over the record's current values (the `+` operator keeps the left side).
        return $this->payload(array_merge([
            'title' => $a->title, 'category' => $a->category, 'participation' => $a->participation, 'venue' => $a->venue, 'description' => $a->description,
            'start_date' => $a->starts_at->format('Y-m-d'), 'start_time' => $a->starts_at->format('H:i'),
            'end_date' => $a->ends_at?->format('Y-m-d'), 'end_time' => $a->ends_at?->format('H:i'), 'capacity' => $a->capacity,
        ], $overrides));
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('banner.png', base64_decode(self::PNG));
    }

    // ================================================================ Admin: create / read / update

    public function test_admin_pages_open_and_list_only_the_own_barangay(): void
    {
        $own = $this->make($this->a, ['title' => 'Alpha fiesta']);
        $this->make($this->b, ['title' => 'Beta fiesta']);

        $this->actingAs($this->adminA);
        $this->get('/admin/activities')->assertOk()->assertSee('Alpha fiesta')->assertDontSee('Beta fiesta');
        $this->get('/admin/activities/create')->assertOk();
        $this->get("/admin/activities/{$own->id}/edit")->assertOk()->assertSee('Alpha fiesta');
    }

    public function test_an_event_can_be_created_as_a_draft_and_the_server_sets_the_owner(): void
    {
        $this->actingAs($this->adminA)->post('/admin/activities', $this->payload([
            'barangay_id' => $this->b->id, 'created_by' => $this->adminB->id, 'status' => 'published', 'cancelled_at' => now()->toDateTimeString(),
        ]))->assertRedirect('/admin/activities')->assertSessionHas('status');

        $a = Activity::firstOrFail();
        $this->assertSame($this->a->id, $a->barangay_id);
        $this->assertSame($this->adminA->id, $a->created_by);
        $this->assertSame('draft', $a->status);
        $this->assertNull($a->cancelled_at);
        $this->assertSame(20, $a->capacity);
        $this->assertSame('09:00', $a->starts_at->format('H:i'));
        $this->assertSame('12:00', $a->ends_at->format('H:i'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'activity.created', 'barangay_id' => $this->a->id]);
    }

    public function test_an_event_can_be_published_straight_away_and_is_then_visible_to_residents(): void
    {
        $this->actingAs($this->adminA)->post('/admin/activities', $this->payload(['action' => 'publish']));

        $this->assertSame('published', Activity::firstOrFail()->status);
        $this->actingAs($this->rita)->get('/resident/activities')->assertSee('Basketball tournament');
    }

    public function test_validation(): void
    {
        $this->actingAs($this->adminA);

        $this->post('/admin/activities', [])->assertSessionHasErrors(['title', 'category', 'participation', 'start_date', 'start_time', 'venue', 'description']);
        $this->post('/admin/activities', $this->payload(['category' => 'Made up']))->assertSessionHasErrors('category');
        $this->post('/admin/activities', $this->payload(['participation' => 'vip']))->assertSessionHasErrors('participation');
        $this->post('/admin/activities', $this->payload(['capacity' => 0]))->assertSessionHasErrors('capacity');
        $this->post('/admin/activities', $this->payload(['start_time' => '9am']))->assertSessionHasErrors('start_time');
        $this->post('/admin/activities', $this->payload(['start_date' => now()->subDay()->format('Y-m-d')]))->assertSessionHasErrors('start_date');
        $this->post('/admin/activities', $this->payload(['end_time' => '08:00']))->assertSessionHasErrors('end_time');
        $this->post('/admin/activities', $this->payload(['end_date' => now()->addDay()->format('Y-m-d')]))->assertSessionHasErrors('end_date');
        $this->assertSame(0, Activity::count());

        // Capacity and an end time are optional.
        $this->post('/admin/activities', $this->payload(['capacity' => null, 'end_date' => null, 'end_time' => null]))->assertSessionHasNoErrors();
        $this->assertNull(Activity::firstOrFail()->capacity);
        $this->assertNull(Activity::firstOrFail()->ends_at);
    }

    public function test_an_event_can_be_edited_even_after_it_has_taken_place(): void
    {
        $past = $this->make($this->a, ['title' => 'Old title'])->forceFill(['starts_at' => now()->subDays(4)->setTime(8, 0), 'ends_at' => now()->subDays(4)->setTime(11, 0)]);
        $past->save();

        $this->actingAs($this->adminA)->put("/admin/activities/{$past->id}", $this->payloadFor($past, ['title' => 'New title']))
            ->assertSessionHasNoErrors()->assertRedirect('/admin/activities');

        $this->assertSame('New title', $past->fresh()->title);
        $this->assertSame('published', $past->fresh()->status);
    }

    public function test_capacity_cannot_drop_below_the_places_already_taken(): void
    {
        $a = $this->make($this->a, ['capacity' => 10]);
        foreach (User::factory()->count(3)->create(['barangay_id' => $this->a->id]) as $u) {
            $this->enroll($a, $u);
        }
        $this->enroll($a, $this->rita, 'cancelled');   // a cancelled sign-up does not occupy a place
        $this->actingAs($this->adminA);

        $this->put("/admin/activities/{$a->id}", $this->payloadFor($a, ['capacity' => 2]))->assertSessionHasErrors('capacity');
        $this->assertSame(10, $a->fresh()->capacity);

        $this->put("/admin/activities/{$a->id}", $this->payloadFor($a, ['capacity' => 3]))->assertSessionHasNoErrors();
        $this->assertSame(3, $a->fresh()->capacity);
    }

    public function test_the_lifecycle_and_the_absence_of_delete(): void
    {
        $a = $this->make($this->a, ['status' => 'draft', 'published_at' => null]);
        $this->actingAs($this->adminA);

        $this->patch("/admin/activities/{$a->id}/publish");
        $this->assertSame('published', $a->fresh()->status);
        $this->patch("/admin/activities/{$a->id}/unpublish");
        $this->assertSame('draft', $a->fresh()->status);
        $this->patch("/admin/activities/{$a->id}/archive");
        $this->assertSame('archived', $a->fresh()->status);
        $this->patch("/admin/activities/{$a->id}/publish")->assertSessionHas('warning');
        $this->patch("/admin/activities/{$a->id}/restore");
        $this->assertSame('draft', $a->fresh()->status);

        $this->delete("/admin/activities/{$a->id}")->assertStatus(405);
        $this->assertDatabaseHas('activities', ['id' => $a->id]);
    }

    public function test_the_admin_list_can_be_filtered_and_searched(): void
    {
        $this->make($this->a, ['title' => 'Future fun', 'category' => 'Sports']);
        $this->make($this->a, ['title' => 'Past picnic', 'category' => 'Cultural', 'venue' => 'Riverside park'])->forceFill(['starts_at' => now()->subWeek(), 'ends_at' => now()->subWeek()->addHours(3)])->save();
        $this->make($this->a, ['title' => 'Hidden draft', 'status' => 'draft', 'published_at' => null]);
        $this->actingAs($this->adminA);

        $titles = fn (string $q) => $this->get('/admin/activities'.$q)->assertOk()->viewData('records')->getCollection()->pluck('title')->sort()->values()->all();

        $this->assertSame(['Future fun'], $titles('?when=upcoming&status=published'));
        $this->assertSame(['Past picnic'], $titles('?when=past'));
        $this->assertSame(['Past picnic'], $titles('?category=Cultural'));
        $this->assertSame(['Past picnic'], $titles('?q=Riverside'));
        $this->assertSame(['Hidden draft'], $titles('?status=draft'));
        $this->assertCount(3, $titles(''));
    }

    // ================================================================ Isolation and roles

    public function test_an_admin_cannot_touch_another_barangays_events(): void
    {
        $foreign = $this->make($this->b, ['title' => 'Beta fiesta', 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]);
        $row = $this->enroll($foreign, $this->beto);
        $this->actingAs($this->adminA);

        $this->get("/admin/activities/{$foreign->id}/edit")->assertNotFound();
        $this->put("/admin/activities/{$foreign->id}", $this->payload(['title' => 'Hijacked']))->assertNotFound();
        $this->get("/admin/activities/{$foreign->id}/participants")->assertNotFound();
        $this->patch("/admin/activities/{$foreign->id}/participants/{$row->id}", ['status' => 'attended'])->assertNotFound();
        $this->post("/admin/activities/{$foreign->id}/cancel", ['reason' => 'x'])->assertNotFound();
        foreach (['publish', 'unpublish', 'archive', 'restore'] as $verb) {
            $this->patch("/admin/activities/{$foreign->id}/{$verb}")->assertNotFound();
        }

        $foreign->refresh();
        $this->assertSame('Beta fiesta', $foreign->title);
        $this->assertNull($foreign->cancelled_at);
        $this->assertSame('registered', $row->fresh()->status);
    }

    public function test_roles_and_guests(): void
    {
        $a = $this->make($this->a);

        $this->get('/admin/activities')->assertRedirect('/admin/login');
        $this->get('/resident/activities')->assertRedirect('/');
        $this->post("/resident/activities/{$a->id}/register")->assertRedirect('/');

        $this->actingAs($this->rita);
        $this->get('/admin/activities')->assertForbidden();
        $this->get("/admin/activities/{$a->id}/participants")->assertForbidden();
        $this->post('/admin/activities', $this->payload())->assertForbidden();

        $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/activities')->assertForbidden();
        $this->actingAs($this->adminA)->get('/resident/activities')->assertForbidden();
        $this->post("/resident/activities/{$a->id}/register")->assertForbidden();
    }

    // ================================================================ Cancelling an event

    public function test_cancelling_an_event_needs_a_reason_and_stops_registration(): void
    {
        $a = $this->make($this->a);
        $this->actingAs($this->adminA);

        $this->post("/admin/activities/{$a->id}/cancel", [])->assertSessionHasErrors('reason');
        $this->assertNull($a->fresh()->cancelled_at);

        $this->post("/admin/activities/{$a->id}/cancel", ['reason' => 'Typhoon warning'])->assertSessionHas('status');
        $a->refresh();
        $this->assertNotNull($a->cancelled_at);
        $this->assertSame('Typhoon warning', $a->cancellation_reason);
        $this->assertDatabaseHas('activity_logs', ['action' => 'activity.cancelled']);

        $this->post("/admin/activities/{$a->id}/cancel", ['reason' => 'Again'])->assertSessionHas('warning');
        $this->assertSame('Typhoon warning', $a->fresh()->cancellation_reason);

        $this->actingAs($this->rita)->get("/resident/activities/{$a->id}")->assertOk()->assertSee('Typhoon warning')->assertSee('CANCELLED');
        $this->post("/resident/activities/{$a->id}/register")->assertSessionHas('warning');
        $this->assertSame(0, ActivityRegistration::count());
    }

    // ================================================================ Participants and attendance

    public function test_the_participants_page_lists_registrations_and_filters_them(): void
    {
        $a = $this->make($this->a);
        $this->enroll($a, $this->rita);
        $this->enroll($a, $this->yuri, 'cancelled');
        $this->actingAs($this->adminA);

        $page = $this->get("/admin/activities/{$a->id}/participants")->assertOk()->assertSee($this->rita->name)->assertSee($this->yuri->name);
        $page->assertViewHas('counts', fn ($c) => $c['registered'] === 1 && $c['cancelled'] === 1);

        $names = $this->get("/admin/activities/{$a->id}/participants?status=registered")->viewData('registrations')->getCollection()->pluck('user.name')->all();
        $this->assertSame([$this->rita->name], $names);
    }

    public function test_attendance_can_only_be_recorded_after_the_event_has_started(): void
    {
        $future = $this->make($this->a);
        $row = $this->enroll($future, $this->rita);
        $this->actingAs($this->adminA);

        $this->patch("/admin/activities/{$future->id}/participants/{$row->id}", ['status' => 'attended'])->assertSessionHas('warning');
        $this->assertSame('registered', $row->fresh()->status);

        $started = $this->make($this->a, ['starts_at' => now()->subHour(), 'ends_at' => now()->addHours(2)]);
        $row2 = $this->enroll($started, $this->rita);

        $this->patch("/admin/activities/{$started->id}/participants/{$row2->id}", ['status' => 'attended'])->assertSessionHas('status');
        $this->assertSame('attended', $row2->fresh()->status);
        $this->patch("/admin/activities/{$started->id}/participants/{$row2->id}", ['status' => 'absent']);
        $this->assertSame('absent', $row2->fresh()->status);
        $this->patch("/admin/activities/{$started->id}/participants/{$row2->id}", ['status' => 'registered']);
        $this->assertSame('registered', $row2->fresh()->status);
        $this->patch("/admin/activities/{$started->id}/participants/{$row2->id}", ['status' => 'bogus'])->assertSessionHasErrors('status');
        $this->patch("/admin/activities/{$started->id}/participants/{$row2->id}", ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('activity_logs', ['action' => 'activity.attendance']);
    }

    public function test_attendance_rules_for_cancelled_registrations_events_and_foreign_rows(): void
    {
        $started = $this->make($this->a, ['starts_at' => now()->subHour(), 'ends_at' => now()->addHours(2)]);
        $gone = $this->enroll($started, $this->rita, 'cancelled');
        $elsewhere = $this->enroll($this->make($this->a, ['starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]), $this->yuri);
        $this->actingAs($this->adminA);

        $this->patch("/admin/activities/{$started->id}/participants/{$gone->id}", ['status' => 'attended'])->assertSessionHas('warning');
        $this->assertSame('cancelled', $gone->fresh()->status);

        // A registration of a different event cannot be edited through this event's URL.
        $this->patch("/admin/activities/{$started->id}/participants/{$elsewhere->id}", ['status' => 'attended'])->assertNotFound();

        $cancelledEvent = $this->make($this->a, ['starts_at' => now()->subHour(), 'ends_at' => now()->addHour(), 'cancelled_at' => now(), 'cancellation_reason' => 'Rain']);
        $row = $this->enroll($cancelledEvent, $this->rita);
        $this->patch("/admin/activities/{$cancelledEvent->id}/participants/{$row->id}", ['status' => 'attended'])->assertSessionHas('warning');
        $this->assertSame('registered', $row->fresh()->status);
    }

    // ================================================================ Residents: browsing

    public function test_residents_only_see_published_events_of_their_own_barangay(): void
    {
        $this->make($this->a, ['title' => 'Visible event']);
        $this->make($this->a, ['title' => 'Draft event', 'status' => 'draft', 'published_at' => null]);
        $this->make($this->a, ['title' => 'Archived event', 'status' => 'archived']);
        $this->make($this->b, ['title' => 'Other barangay event']);

        $titles = $this->actingAs($this->rita)->get('/resident/activities')->assertOk()->viewData('activities')->getCollection()->pluck('title')->all();

        $this->assertSame(['Visible event'], $titles);
    }

    public function test_youth_only_events_are_visible_to_youth_members_only(): void
    {
        $open = $this->make($this->a, ['title' => 'For everyone']);
        $youth = $this->make($this->a, ['title' => 'SK assembly', 'participation' => 'youth']);

        $titles = fn (User $u) => $this->actingAs($u)->get('/resident/activities')->viewData('activities')->getCollection()->pluck('title')->sort()->values()->all();

        $this->assertSame(['For everyone'], $titles($this->rita));
        $this->assertSame(['For everyone', 'SK assembly'], $titles($this->yuri));

        $this->actingAs($this->rita)->get("/resident/activities/{$youth->id}")->assertNotFound();
        $this->post("/resident/activities/{$youth->id}/register")->assertNotFound();
        $this->actingAs($this->yuri)->get("/resident/activities/{$youth->id}")->assertOk();
        $this->post("/resident/activities/{$youth->id}/register")->assertSessionHas('status');
        $this->assertSame(1, $youth->registrations()->count());
        $this->assertSame(0, $open->registrations()->count());
    }

    public function test_residents_cannot_open_unpublished_or_foreign_events(): void
    {
        $this->actingAs($this->rita);

        foreach ([$this->make($this->a, ['status' => 'draft', 'published_at' => null]), $this->make($this->a, ['status' => 'archived']), $this->make($this->b)] as $a) {
            $this->get("/resident/activities/{$a->id}")->assertNotFound();
            $this->post("/resident/activities/{$a->id}/register")->assertNotFound();
        }
        $this->assertSame(0, ActivityRegistration::count());
    }

    public function test_the_resident_list_can_be_filtered_searched_and_is_paged(): void
    {
        $this->make($this->a, ['title' => 'Upcoming sports', 'category' => 'Sports']);
        $this->make($this->a, ['title' => 'Past workshop', 'category' => 'Workshop', 'venue' => 'Library'])->forceFill(['starts_at' => now()->subWeek(), 'ends_at' => now()->subWeek()->addHours(2)])->save();
        $this->actingAs($this->rita);

        $titles = fn (string $q) => $this->get('/resident/activities'.$q)->viewData('activities')->getCollection()->pluck('title')->all();

        $this->assertSame(['Upcoming sports', 'Past workshop'], $titles(''));    // upcoming first
        $this->assertSame(['Upcoming sports'], $titles('?when=upcoming'));
        $this->assertSame(['Past workshop'], $titles('?when=past'));
        $this->assertSame(['Past workshop'], $titles('?category=Workshop'));
        $this->assertSame(['Past workshop'], $titles('?q=Library'));

        Activity::factory()->count(10)->create(['barangay_id' => $this->a->id, 'created_by' => $this->adminA->id]);
        $this->get('/resident/activities')->assertViewHas('activities', fn ($p) => $p->total() === 12 && $p->count() === 9 && $p->lastPage() === 2);
    }

    // ================================================================ Residents: registering

    public function test_a_verified_resident_can_register_and_the_record_is_server_controlled(): void
    {
        $a = $this->make($this->a, ['capacity' => 5]);

        $this->actingAs($this->rita)->get("/resident/activities/{$a->id}")->assertOk()->assertSee('Register for this event');
        $this->post("/resident/activities/{$a->id}/register", ['status' => 'attended', 'user_id' => $this->yuri->id, 'barangay_id' => $this->b->id])
            ->assertRedirect("/resident/activities/{$a->id}")->assertSessionHas('status');

        $row = ActivityRegistration::firstOrFail();
        $this->assertMatchesRegularExpression('/^EVT-\d{2}-[A-HJ-NP-Z2-9]{6}$/', $row->reference_no);
        $this->assertSame($this->rita->id, $row->user_id);
        $this->assertSame($this->a->id, $row->barangay_id);
        $this->assertSame('registered', $row->status);

        $this->get("/resident/activities/{$a->id}")->assertSee('You are registered')->assertSee($row->reference_no)->assertSee('1 of 5');
    }

    public function test_registration_is_refused_in_every_closed_situation(): void
    {
        $this->actingAs($this->rita);

        $started = $this->make($this->a, ['starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]);
        $this->post("/resident/activities/{$started->id}/register")->assertSessionHas('warning');

        $cancelled = $this->make($this->a, ['cancelled_at' => now(), 'cancellation_reason' => 'Rain']);
        $this->post("/resident/activities/{$cancelled->id}/register")->assertSessionHas('warning');

        $full = $this->make($this->a, ['capacity' => 2]);
        foreach (User::factory()->count(2)->create(['barangay_id' => $this->a->id]) as $u) {
            $this->enroll($full, $u);
        }
        $this->post("/resident/activities/{$full->id}/register")->assertSessionHas('warning');

        $this->assertSame(0, ActivityRegistration::where('user_id', $this->rita->id)->count());
    }

    public function test_a_resident_cannot_register_twice(): void
    {
        $a = $this->make($this->a);
        $this->actingAs($this->rita)->post("/resident/activities/{$a->id}/register")->assertSessionHas('status');
        $this->post("/resident/activities/{$a->id}/register")->assertSessionHas('warning');

        $this->assertSame(1, ActivityRegistration::count());
    }

    public function test_residents_who_are_not_verified_cannot_register(): void
    {
        $a = $this->make($this->a);

        foreach ([User::factory()->pending(), User::factory()->needsCorrection()] as $factory) {
            $resident = $factory->create(['barangay_id' => $this->a->id]);
            $this->actingAs($resident)->get("/resident/activities/{$a->id}")->assertOk()->assertSee('once your barangay has verified');
            $this->post("/resident/activities/{$a->id}/register")->assertRedirect('/resident/dashboard')->assertSessionHas('warning');
        }
        $this->assertSame(0, ActivityRegistration::count());
    }

    public function test_the_last_place_is_taken_and_cancelling_frees_it_for_someone_else(): void
    {
        $a = $this->make($this->a, ['capacity' => 1]);

        $this->actingAs($this->rita)->post("/resident/activities/{$a->id}/register")->assertSessionHas('status');
        $this->actingAs($this->yuri)->post("/resident/activities/{$a->id}/register")->assertSessionHas('warning');
        $this->actingAs($this->yuri)->get("/resident/activities/{$a->id}")->assertSee('this event is full');

        $this->actingAs($this->rita)->post("/resident/activities/{$a->id}/unregister")->assertSessionHas('status');
        $this->actingAs($this->yuri)->post("/resident/activities/{$a->id}/register")->assertSessionHas('status');

        $this->assertSame(1, $a->activeRegistrations()->count());
    }

    public function test_registering_again_after_cancelling_reuses_the_same_registration(): void
    {
        $a = $this->make($this->a);
        $this->actingAs($this->rita)->post("/resident/activities/{$a->id}/register");
        $reference = ActivityRegistration::firstOrFail()->reference_no;

        $this->post("/resident/activities/{$a->id}/unregister")->assertSessionHas('status');
        $this->assertSame('cancelled', ActivityRegistration::firstOrFail()->status);

        $this->post("/resident/activities/{$a->id}/register")->assertSessionHas('status');
        $this->assertSame(1, ActivityRegistration::count());
        $this->assertSame('registered', ActivityRegistration::firstOrFail()->status);
        $this->assertSame($reference, ActivityRegistration::firstOrFail()->reference_no);
    }

    public function test_a_registration_cannot_be_cancelled_after_the_start_or_by_someone_else(): void
    {
        $started = $this->make($this->a, ['starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]);
        $row = $this->enroll($started, $this->rita);

        $this->actingAs($this->rita)->post("/resident/activities/{$started->id}/unregister")->assertSessionHas('warning');
        $this->assertSame('registered', $row->fresh()->status);

        // Yuri has no registration of her own, so there is nothing for her to cancel.
        $this->actingAs($this->yuri)->post("/resident/activities/{$started->id}/unregister")->assertNotFound();
        $this->assertSame('registered', $row->fresh()->status);
    }

    // ================================================================ My Transactions + safety

    public function test_event_registrations_appear_in_my_transactions(): void
    {
        $a = $this->make($this->a, ['title' => 'Clean-up Saturday']);
        $mine = $this->enroll($a, $this->rita);
        $this->enroll($a, $this->yuri);   // someone else's
        $this->actingAs($this->rita);

        $page = $this->get('/resident/transactions')->assertOk()->assertSee($mine->reference_no)->assertSee('Event Registration')->assertSee('Clean-up Saturday');
        $this->assertSame(1, $page->viewData('transactions')->total());
        $page->assertSee(route('resident.activities.show', $a->id), false);

        $this->assertSame(1, $this->get('/resident/transactions?type=event')->viewData('transactions')->total());
        $this->assertSame(0, $this->get('/resident/transactions?type=service')->viewData('transactions')->total());
        $this->assertSame(1, $this->get('/resident/transactions?status=registered')->viewData('transactions')->total());
        $this->get('/resident/dashboard')->assertOk()->assertSee($mine->reference_no);
    }

    public function test_user_text_is_escaped(): void
    {
        $script = "<script>alert('x')</script>";
        $a = $this->make($this->a, ['title' => $script, 'venue' => $script, 'description' => "Join {$script} us for fun."]);

        $this->actingAs($this->rita)->get("/resident/activities/{$a->id}")->assertOk()->assertDontSee($script, false)->assertSee(e($script), false);
        $this->get('/resident/activities')->assertDontSee($script, false);
        $this->actingAs($this->adminA)->get('/admin/activities')->assertDontSee($script, false);
    }

    public function test_banners_follow_the_visibility_of_their_event(): void
    {
        Storage::fake('local');
        $this->actingAs($this->adminA)->post('/admin/activities', $this->payload(['action' => 'publish', 'participation' => 'youth', 'banner' => $this->png()]))->assertSessionHasNoErrors();
        $a = Activity::firstOrFail();
        Storage::disk('local')->assertExists($a->banner_path);
        $url = route('media.show', ['activities', $a->id]);

        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');   // the admin
        $this->actingAs($this->yuri)->get($url)->assertOk();                        // a youth member
        $this->actingAs($this->rita)->get($url)->assertNotFound();                  // not allowed to see the event
        $this->actingAs($this->beto)->get($url)->assertNotFound();                  // other barangay
        $this->actingAs($this->adminB)->get($url)->assertNotFound();
    }
}
