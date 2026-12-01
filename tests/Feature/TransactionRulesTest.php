<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\BlotterReport;
use App\Models\CommunityReport;
use App\Models\HealthAppointment;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\ServiceCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Rules that belong to one module only: validation, schedules, privacy and uploads. */
class TransactionRulesTest extends TestCase
{
    use RefreshDatabase;

    /** A valid 1x1 PNG. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private Barangay $a;

    private Barangay $b;

    private User $resident;

    private User $otherResident;

    private User $adminA;

    private User $adminB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->a = Barangay::factory()->create();
        $this->b = Barangay::factory()->create();
        $this->resident = User::factory()->create(['barangay_id' => $this->a->id]);
        $this->otherResident = User::factory()->create(['barangay_id' => $this->a->id]);
        $this->adminA = User::factory()->admin()->create(['barangay_id' => $this->a->id]);
        $this->adminB = User::factory()->admin()->create(['barangay_id' => $this->b->id]);
    }

    private function png(string $name = 'photo.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG));
    }

    // ================================================================ Service requests

    public function test_every_catalog_service_has_a_working_form_and_hub_card(): void
    {
        $this->actingAs($this->resident);
        $hub = $this->get('/resident/services')->assertOk();

        foreach (ServiceCatalog::TYPES as $key => $service) {
            $this->get("/resident/services/requests/create?type={$key}")->assertOk()->assertSee($service['label']);
            $hub->assertSee($service['label'])->assertSee(route('resident.service-requests.create', ['type' => $key]), false);
        }
        $hub->assertSee(route('resident.health.create'), false)->assertSee(route('resident.blotter.create'), false)->assertSee(route('resident.reports.create'), false);
    }

    public function test_an_unknown_service_type_is_not_found(): void
    {
        $this->actingAs($this->resident);

        $this->get('/resident/services/requests/create?type=nonsense')->assertNotFound();
        $this->get('/resident/services/requests/create')->assertNotFound();
        $this->post('/resident/services/requests', ['service_type' => 'nonsense', 'purpose' => 'x'])->assertSessionHasErrors('service_type');
        $this->assertSame(0, ServiceRequest::count());
    }

    public function test_programs_need_details_but_certificates_do_not(): void
    {
        $this->actingAs($this->resident);

        $this->post('/resident/services/requests', ['service_type' => 'business_permit', 'purpose' => 'New permit'])->assertSessionHasErrors('details');
        $this->post('/resident/services/requests', ['service_type' => 'clearance', 'purpose' => 'Employment', 'copies' => 1])->assertSessionHasNoErrors();
        $this->post('/resident/services/requests', ['service_type' => 'indigency', 'purpose' => 'Medical assistance'])->assertSessionHasErrors('copies');
        $this->post('/resident/services/requests', ['service_type' => 'indigency', 'purpose' => 'x', 'copies' => 9])->assertSessionHasErrors('copies');

        $this->assertSame(1, ServiceRequest::count());
    }

    public function test_programs_do_not_ask_for_copies_and_default_to_one(): void
    {
        $this->actingAs($this->resident)->post('/resident/services/requests', [
            'service_type' => 'scholarship', 'purpose' => 'New application', 'details' => 'State University, BS Nursing, 2nd year', 'copies' => 4,
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, ServiceRequest::firstOrFail()->copies);
    }

    public function test_income_details_are_kept_only_for_the_indigency_certificate(): void
    {
        $this->actingAs($this->resident);
        $extra = ['household_members' => 6, 'monthly_income' => 7500, 'copies' => 1];

        $this->post('/resident/services/requests', ['service_type' => 'clearance', 'purpose' => 'Travel'] + $extra);
        $this->post('/resident/services/requests', ['service_type' => 'indigency', 'purpose' => 'Medical'] + $extra);

        $clearance = ServiceRequest::where('service_type', 'clearance')->firstOrFail();
        $indigency = ServiceRequest::where('service_type', 'indigency')->firstOrFail();
        $this->assertNull($clearance->household_members);
        $this->assertNull($clearance->monthly_income);
        $this->assertSame(6, $indigency->household_members);
        $this->assertEquals(7500, $indigency->monthly_income);
    }

    public function test_the_reference_prefix_follows_the_service(): void
    {
        $this->actingAs($this->resident);
        $expected = ['indigency' => 'IND', 'clearance' => 'CLR', 'business_permit' => 'BPR', 'scholarship' => 'SCH', 'senior_id' => 'SID'];

        foreach ($expected as $type => $prefix) {
            $this->post('/resident/services/requests', ['service_type' => $type, 'purpose' => 'Purpose', 'details' => 'Some details', 'copies' => 1]);
            $this->assertStringStartsWith($prefix.'-', ServiceRequest::where('service_type', $type)->firstOrFail()->reference_no);
        }
    }

    public function test_the_service_type_cannot_be_changed_when_editing(): void
    {
        $record = ServiceRequest::factory()->create(['user_id' => $this->resident->id, 'barangay_id' => $this->a->id]);

        $this->actingAs($this->resident)->put("/resident/services/requests/{$record->reference_no}", [
            'service_type' => 'clearance', 'purpose' => 'Changed', 'copies' => 1,
        ])->assertSessionHasNoErrors();

        $record->refresh();
        $this->assertSame('indigency', $record->service_type);
        $this->assertSame('Changed', $record->purpose);
    }

    // ================================================================ Blotter

    public function test_blotter_validation(): void
    {
        $valid = [
            'incident_type' => 'Theft', 'incident_date' => now()->subDay()->format('Y-m-d'), 'location' => 'Purok 1',
            'description' => 'My bicycle was stolen from the front yard last night.',
        ];
        $this->actingAs($this->resident);

        $this->post('/resident/blotter', array_merge($valid, ['incident_date' => now()->addDay()->format('Y-m-d')]))->assertSessionHasErrors('incident_date');
        $this->post('/resident/blotter', array_merge($valid, ['description' => 'Too short']))->assertSessionHasErrors('description');
        $this->post('/resident/blotter', array_merge($valid, ['incident_type' => 'Made up']))->assertSessionHasErrors('incident_type');
        $this->post('/resident/blotter', array_merge($valid, ['incident_time' => '25:99']))->assertSessionHasErrors('incident_time');
        $this->assertSame(0, BlotterReport::count());

        $this->post('/resident/blotter', $valid)->assertSessionHasNoErrors();
        $this->assertSame(1, BlotterReport::count());
    }

    public function test_user_text_is_escaped_everywhere_it_is_shown(): void
    {
        $script = "<script>alert('x')</script>";
        $this->actingAs($this->resident)->post('/resident/blotter', [
            'incident_type' => 'Vandalism', 'incident_date' => now()->format('Y-m-d'), 'location' => $script,
            'description' => "Someone wrote on the wall {$script} and ran away.",
        ])->assertSessionHasNoErrors();

        $record = BlotterReport::firstOrFail();
        $this->get("/resident/blotter/{$record->reference_no}")->assertOk()->assertDontSee($script, false)->assertSee(e($script), false);
        $this->actingAs($this->adminA)->get("/admin/blotter/{$record->id}")->assertOk()->assertDontSee($script, false);
        $this->get('/admin/blotter')->assertOk()->assertDontSee($script, false);
    }

    public function test_internal_notes_stay_private_to_the_admin(): void
    {
        $record = BlotterReport::factory()->create(['user_id' => $this->resident->id, 'barangay_id' => $this->a->id]);

        $this->actingAs($this->adminA)->patch("/admin/blotter/{$record->id}/status", [
            'status' => 'under_review', 'remarks' => 'We will invite both parties.', 'internal_notes' => 'Second complaint against this person.',
        ])->assertSessionHasNoErrors();

        $this->get("/admin/blotter/{$record->id}")->assertOk()->assertSee('Second complaint against this person.');

        $this->actingAs($this->resident)->get("/resident/blotter/{$record->reference_no}")
            ->assertOk()->assertSee('We will invite both parties.')->assertDontSee('Second complaint against this person.')->assertDontSee('Private notes');
    }

    public function test_a_hearing_needs_a_future_date_and_is_shown_to_the_resident(): void
    {
        $record = BlotterReport::factory()->create(['user_id' => $this->resident->id, 'barangay_id' => $this->a->id, 'status' => 'under_review']);
        $url = "/admin/blotter/{$record->id}/status";
        $this->actingAs($this->adminA);

        $this->patch($url, ['status' => 'scheduled'])->assertSessionHasErrors('hearing_at');
        $this->patch($url, ['status' => 'scheduled', 'hearing_at' => now()->subDay()->format('Y-m-d\TH:i')])->assertSessionHasErrors('hearing_at');
        $this->assertSame('under_review', $record->fresh()->status);

        $when = now()->addDays(5)->setTime(14, 0);
        $this->patch($url, ['status' => 'scheduled', 'hearing_at' => $when->format('Y-m-d\TH:i')])->assertSessionHasNoErrors();

        $this->assertSame('scheduled', $record->fresh()->status);
        $this->actingAs($this->resident)->get("/resident/blotter/{$record->reference_no}")->assertSee('Hearing / Mediation Scheduled')->assertSee($when->format('F j, Y'));
    }

    public function test_blotter_can_be_resolved_only_with_remarks(): void
    {
        $record = BlotterReport::factory()->create(['user_id' => $this->resident->id, 'barangay_id' => $this->a->id, 'status' => 'under_review']);
        $url = "/admin/blotter/{$record->id}/status";
        $this->actingAs($this->adminA);

        $this->patch($url, ['status' => 'resolved'])->assertSessionHasErrors('remarks');
        $this->patch($url, ['status' => 'resolved', 'remarks' => 'Both parties settled.'])->assertSessionHasNoErrors();
        $this->assertSame('resolved', $record->fresh()->status);
    }

    // ================================================================ Health appointments

    public function test_health_appointment_validation(): void
    {
        $valid = ['service_type' => 'General check-up', 'preferred_date' => now()->addDays(2)->format('Y-m-d'), 'preferred_time' => 'morning'];
        $this->actingAs($this->resident);

        $this->post('/resident/health', array_merge($valid, ['preferred_date' => now()->subDay()->format('Y-m-d')]))->assertSessionHasErrors('preferred_date');
        $this->post('/resident/health', array_merge($valid, ['preferred_date' => now()->addDays(90)->format('Y-m-d')]))->assertSessionHasErrors('preferred_date');
        $this->post('/resident/health', array_merge($valid, ['preferred_time' => 'midnight']))->assertSessionHasErrors('preferred_time');
        $this->post('/resident/health', array_merge($valid, ['service_type' => 'Cosmetic surgery']))->assertSessionHasErrors('service_type');
        $this->assertSame(0, HealthAppointment::count());

        $this->post('/resident/health', array_merge($valid, ['preferred_date' => now()->format('Y-m-d')]))->assertSessionHasNoErrors();
        $this->assertSame(1, HealthAppointment::count());
    }

    public function test_approving_an_appointment_needs_a_schedule(): void
    {
        $record = HealthAppointment::factory()->create(['user_id' => $this->resident->id, 'barangay_id' => $this->a->id]);
        $url = "/admin/appointments/{$record->id}/status";
        $this->actingAs($this->adminA);

        $this->patch($url, ['status' => 'approved'])->assertSessionHasErrors(['scheduled_date', 'scheduled_time']);
        $this->patch($url, ['status' => 'approved', 'scheduled_date' => now()->subDay()->format('Y-m-d'), 'scheduled_time' => '09:00'])->assertSessionHasErrors('scheduled_date');
        $this->patch($url, ['status' => 'approved', 'scheduled_date' => now()->addDay()->format('Y-m-d'), 'scheduled_time' => 'late'])->assertSessionHasErrors('scheduled_time');
        $this->assertSame('pending', $record->fresh()->status);

        // Rejecting needs remarks but no schedule.
        $this->patch($url, ['status' => 'rejected', 'remarks' => 'No doctor available that week.'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $record->fresh()->status);
    }

    public function test_an_appointment_can_be_approved_rescheduled_and_completed(): void
    {
        $record = HealthAppointment::factory()->create(['user_id' => $this->resident->id, 'barangay_id' => $this->a->id]);
        $url = "/admin/appointments/{$record->id}/status";
        $first = now()->addDays(3);
        $second = now()->addDays(6);
        $this->actingAs($this->adminA);

        $this->patch($url, ['status' => 'approved', 'scheduled_date' => $first->format('Y-m-d'), 'scheduled_time' => '09:30'])->assertSessionHasNoErrors();
        $this->actingAs($this->resident)->get("/resident/health/{$record->reference_no}")
            ->assertSee('Confirmed Appointment')->assertSee($first->format('l, F j, Y'))->assertSee('9:30 AM');

        $this->actingAs($this->adminA)->patch($url, ['status' => 'rescheduled', 'remarks' => 'Doctor is away.', 'scheduled_date' => $second->format('Y-m-d'), 'scheduled_time' => '14:00'])->assertSessionHasNoErrors();
        $record->refresh();
        $this->assertSame('rescheduled', $record->status);
        $this->assertSame($second->format('Y-m-d'), $record->scheduled_date->format('Y-m-d'));
        $this->assertSame('14:00', $record->scheduled_time);

        $this->patch($url, ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertSame('completed', $record->fresh()->status);
        $this->assertSame(3, $record->statusHistory()->count());
    }

    public function test_a_confirmed_appointment_can_still_be_cancelled_and_then_not_processed(): void
    {
        $record = HealthAppointment::factory()->create(['user_id' => $this->resident->id, 'barangay_id' => $this->a->id, 'status' => 'approved', 'scheduled_date' => now()->addDays(2)->format('Y-m-d'), 'scheduled_time' => '09:00']);

        $this->actingAs($this->resident)->post("/resident/health/{$record->reference_no}/cancel")->assertSessionHas('status');
        $this->assertSame('cancelled', $record->fresh()->status);

        $this->actingAs($this->adminA)->patch("/admin/appointments/{$record->id}/status", ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->assertSame('cancelled', $record->fresh()->status);
    }

    // ================================================================ Community reports + uploads

    private function reportPayload(array $overrides = []): array
    {
        return array_merge([
            'category' => 'Road and infrastructure', 'title' => 'Big pothole', 'description' => 'A deep pothole near the school gate.', 'location' => 'School gate',
        ], $overrides);
    }

    public function test_a_photo_is_stored_privately_and_served_only_to_authorised_users(): void
    {
        Storage::fake('local');
        $this->actingAs($this->resident)->post('/resident/reports', $this->reportPayload(['attachment' => $this->png()]))->assertSessionHasNoErrors();

        $record = CommunityReport::firstOrFail();
        Storage::disk('local')->assertExists($record->attachment_path);
        $this->assertStringStartsWith('community-reports/', $record->attachment_path);
        $this->assertStringNotContainsString('photo', $record->attachment_path); // original file name is not kept

        // The page shows the photo through the protected route and never reveals the storage path.
        $page = $this->get("/resident/reports/{$record->reference_no}")->assertOk();
        $page->assertSee(route('resident.reports.attachment', $record->reference_no), false)->assertDontSee('community-reports/', false);

        // Owner and an admin of the same barangay can load it.
        $this->get("/resident/reports/{$record->reference_no}/attachment")->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->adminA)->get("/admin/reports/{$record->id}/attachment")->assertOk()->assertHeader('Content-Type', 'image/png');

        // Nobody else can.
        $this->actingAs($this->otherResident)->get("/resident/reports/{$record->reference_no}/attachment")->assertNotFound();
        $this->actingAs($this->adminB)->get("/admin/reports/{$record->id}/attachment")->assertNotFound();
        auth()->logout();
        $this->get("/resident/reports/{$record->reference_no}/attachment")->assertRedirect('/');
        $this->get("/admin/reports/{$record->id}/attachment")->assertRedirect('/admin/login');
    }

    public function test_only_real_photos_are_accepted(): void
    {
        Storage::fake('local');
        $this->actingAs($this->resident);

        // Note: Laravel's fake uploads report their type from the file NAME. In a real browser upload the
        // type is detected from the file CONTENT, which is stricter (a text file renamed to .png is refused).
        $bad = [
            'script.php' => UploadedFile::fake()->createWithContent('script.php', '<?php echo "hacked";'),
            'image.svg' => UploadedFile::fake()->createWithContent('image.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            'notes.pdf' => UploadedFile::fake()->createWithContent('notes.pdf', '%PDF-1.4 fake'),
            'archive.zip' => UploadedFile::fake()->createWithContent('archive.zip', 'PK fake'),
        ];

        foreach ($bad as $name => $file) {
            $this->post('/resident/reports', $this->reportPayload(['attachment' => $file]))->assertSessionHasErrors('attachment');
        }

        $this->post('/resident/reports', $this->reportPayload(['attachment' => UploadedFile::fake()->create('huge.png', 5000, 'image/png')]))->assertSessionHasErrors('attachment');

        $this->assertSame(0, CommunityReport::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_replacing_the_photo_removes_the_old_file(): void
    {
        Storage::fake('local');
        $this->actingAs($this->resident)->post('/resident/reports', $this->reportPayload(['attachment' => $this->png('one.png')]));
        $record = CommunityReport::firstOrFail();
        $old = $record->attachment_path;

        $this->put("/resident/reports/{$record->reference_no}", $this->reportPayload(['attachment' => $this->png('two.png')]))->assertSessionHasNoErrors();

        $record->refresh();
        $this->assertNotSame($old, $record->attachment_path);
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($record->attachment_path);
    }

    public function test_editing_without_a_new_photo_keeps_the_existing_one(): void
    {
        Storage::fake('local');
        $this->actingAs($this->resident)->post('/resident/reports', $this->reportPayload(['attachment' => $this->png()]));
        $record = CommunityReport::firstOrFail();
        $path = $record->attachment_path;

        $this->put("/resident/reports/{$record->reference_no}", $this->reportPayload(['title' => 'New title']))->assertSessionHasNoErrors();

        $this->assertSame($path, $record->fresh()->attachment_path);
        $this->assertSame('New title', $record->fresh()->title);
    }

    public function test_a_report_without_a_photo_has_no_attachment_page(): void
    {
        $record = CommunityReport::factory()->create(['user_id' => $this->resident->id, 'barangay_id' => $this->a->id]);

        $this->actingAs($this->resident)->get("/resident/reports/{$record->reference_no}/attachment")->assertNotFound();
        $this->actingAs($this->adminA)->get("/admin/reports/{$record->id}/attachment")->assertNotFound();
    }

    public function test_a_report_is_resolved_with_notes_visible_to_the_resident(): void
    {
        $record = CommunityReport::factory()->create(['user_id' => $this->resident->id, 'barangay_id' => $this->a->id]);
        $url = "/admin/reports/{$record->id}/status";
        $this->actingAs($this->adminA);

        $this->patch($url, ['status' => 'resolved'])->assertSessionHasErrors('remarks');
        $this->patch($url, ['status' => 'in_progress', 'remarks' => 'Crew assigned.'])->assertSessionHasNoErrors();
        $this->patch($url, ['status' => 'resolved', 'remarks' => 'Streetlight replaced on Monday.'])->assertSessionHasNoErrors();

        $this->actingAs($this->resident)->get("/resident/reports/{$record->reference_no}")
            ->assertOk()->assertSee('Streetlight replaced on Monday.')->assertSee('Resolved');
    }
}
