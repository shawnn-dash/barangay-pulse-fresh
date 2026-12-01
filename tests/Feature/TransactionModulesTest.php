<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Barangay;
use App\Models\BlotterReport;
use App\Models\CommunityReport;
use App\Models\HealthAppointment;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The same behaviour is verified for all four transaction modules
 * (service requests, blotter, health appointments, community reports).
 */
class TransactionModulesTest extends TestCase
{
    use RefreshDatabase;

    private Barangay $a;

    private Barangay $b;

    private User $residentA;

    private User $otherResidentA;

    private User $residentB;

    private User $adminA;

    private User $adminB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->a = Barangay::factory()->create(['name' => 'Barangay Alpha']);
        $this->b = Barangay::factory()->create(['name' => 'Barangay Beta']);
        $this->residentA = User::factory()->create(['barangay_id' => $this->a->id, 'name' => 'Rita Alpha']);
        $this->otherResidentA = User::factory()->create(['barangay_id' => $this->a->id, 'name' => 'Oscar Alpha']);
        $this->residentB = User::factory()->create(['barangay_id' => $this->b->id, 'name' => 'Beto Beta']);
        $this->adminA = User::factory()->admin()->create(['barangay_id' => $this->a->id]);
        $this->adminB = User::factory()->admin()->create(['barangay_id' => $this->b->id]);
    }

    public static function modules(): array
    {
        return ['service request' => ['service'], 'blotter' => ['blotter'], 'health appointment' => ['health'], 'community report' => ['report']];
    }

    /** Everything that differs between the modules, in one place. */
    private function cfg(string $key): array
    {
        return match ($key) {
            'service' => [
                'model' => ServiceRequest::class, 'name' => 'service-requests', 'uri' => '/resident/services/requests',
                'create' => '/resident/services/requests/create?type=indigency', 'admin' => 'services',
                'payload' => ['service_type' => 'indigency', 'purpose' => 'Medical assistance', 'details' => 'For my mother', 'copies' => 2, 'household_members' => 5, 'monthly_income' => 8000],
                'change' => ['purpose' => 'Educational assistance'], 'changed_column' => 'purpose',
                'required' => ['purpose', 'service_type'],
                'locked' => 'approved', 'not_cancellable' => 'approved',
                'review' => ['status' => 'under_review'], 'negative' => 'rejected',
            ],
            'blotter' => [
                'model' => BlotterReport::class, 'name' => 'blotter', 'uri' => '/resident/blotter',
                'create' => '/resident/blotter/create', 'admin' => 'blotter',
                'payload' => ['incident_type' => 'Noise complaint', 'incident_date' => now()->subDay()->format('Y-m-d'), 'incident_time' => '21:30', 'location' => 'Purok 3', 'description' => 'Loud music played every night past midnight.', 'respondent_name' => 'Neighbour'],
                'change' => ['location' => 'Purok 4'], 'changed_column' => 'location',
                'required' => ['incident_type', 'incident_date', 'location', 'description'],
                'locked' => 'under_review', 'not_cancellable' => 'under_review',
                'review' => ['status' => 'under_review'], 'negative' => 'dismissed',
            ],
            'health' => [
                'model' => HealthAppointment::class, 'name' => 'health', 'uri' => '/resident/health',
                'create' => '/resident/health/create', 'admin' => 'appointments',
                'payload' => ['service_type' => 'General check-up', 'preferred_date' => now()->addDays(3)->format('Y-m-d'), 'preferred_time' => 'morning', 'concern' => 'Routine check-up'],
                'change' => ['preferred_time' => 'afternoon'], 'changed_column' => 'preferred_time',
                'required' => ['service_type', 'preferred_date', 'preferred_time'],
                'locked' => 'approved', 'not_cancellable' => 'completed',
                'review' => ['status' => 'approved', 'scheduled_date' => now()->addDays(4)->format('Y-m-d'), 'scheduled_time' => '09:30'], 'negative' => 'rejected',
            ],
            'report' => [
                'model' => CommunityReport::class, 'name' => 'reports', 'uri' => '/resident/reports',
                'create' => '/resident/reports/create', 'admin' => 'reports',
                'payload' => ['category' => 'Streetlight or electricity', 'title' => 'Broken streetlight', 'description' => 'The streetlight has been out for two weeks.', 'location' => 'Beside the chapel'],
                'change' => ['title' => 'Streetlight still broken'], 'changed_column' => 'title',
                'required' => ['category', 'title', 'description', 'location'],
                'locked' => 'under_review', 'not_cancellable' => 'in_progress',
                'review' => ['status' => 'under_review'], 'negative' => 'rejected',
            ],
        };
    }

    private function record(string $key, User $owner, array $attrs = [])
    {
        $class = $this->cfg($key)['model'];

        return $class::factory()->create(array_merge(['user_id' => $owner->id, 'barangay_id' => $owner->barangay_id], $attrs));
    }

    // ---------------------------------------------------------------- Submitting

    #[DataProvider('modules')]
    public function test_a_verified_resident_can_submit(string $key): void
    {
        $c = $this->cfg($key);
        $this->actingAs($this->residentA)->get($c['create'])->assertOk();

        $response = $this->post($c['uri'], $c['payload'] + [
            // None of these may be accepted from the request.
            'barangay_id' => $this->b->id, 'user_id' => $this->residentB->id, 'status' => 'approved',
            'reference_no' => 'HACK-00-AAAAAA', 'admin_remarks' => 'forged', 'handled_by' => $this->adminA->id,
        ]);

        $record = $c['model']::firstOrFail();
        $response->assertRedirect(route("resident.{$c['name']}.show", $record->reference_no))->assertSessionHas('status');

        $this->assertMatchesRegularExpression('/^[A-Z]{3}-\d{2}-[A-HJ-NP-Z2-9]{6}$/', $record->reference_no);
        $this->assertSame($this->a->id, $record->barangay_id);
        $this->assertSame($this->residentA->id, $record->user_id);
        $this->assertSame('pending', $record->status);
        $this->assertNull($record->admin_remarks);
        $this->assertNull($record->handled_by);

        $this->assertSame(1, $record->statusHistory()->count());
        $this->assertSame('pending', $record->statusHistory()->first()->to_status);
        $this->assertSame($this->residentA->id, $record->statusHistory()->first()->actor_id);

        $this->get("{$c['uri']}/{$record->reference_no}")->assertOk()->assertSee($record->reference_no);
    }

    #[DataProvider('modules')]
    public function test_residents_who_are_not_verified_cannot_submit(string $key): void
    {
        $c = $this->cfg($key);

        foreach ([User::factory()->pending(), User::factory()->needsCorrection()] as $factory) {
            $resident = $factory->create(['barangay_id' => $this->a->id]);

            $this->actingAs($resident)->get($c['create'])->assertRedirect('/resident/dashboard')->assertSessionHas('warning');
            $this->post($c['uri'], $c['payload'])->assertRedirect('/resident/dashboard')->assertSessionHas('warning');
        }

        $this->assertSame(0, $c['model']::count());
    }

    #[DataProvider('modules')]
    public function test_submitting_validates_the_required_fields(string $key): void
    {
        $c = $this->cfg($key);

        $this->actingAs($this->residentA)->post($c['uri'], [])->assertSessionHasErrors($c['required']);
        $this->assertSame(0, $c['model']::count());
    }

    #[DataProvider('modules')]
    public function test_guests_and_other_roles_are_kept_out(string $key): void
    {
        $c = $this->cfg($key);
        $record = $this->record($key, $this->residentA);

        $this->get($c['create'])->assertRedirect('/');
        $this->post($c['uri'], $c['payload'])->assertRedirect('/');
        $this->get("/admin/{$c['admin']}")->assertRedirect('/admin/login');

        // Admins have no resident pages, residents have no admin pages.
        $this->actingAs($this->adminA)->get("{$c['uri']}/{$record->reference_no}")->assertForbidden();
        $this->actingAs($this->residentA)->get("/admin/{$c['admin']}")->assertForbidden();
        $this->get("/admin/{$c['admin']}/{$record->id}")->assertForbidden();
        $this->patch("/admin/{$c['admin']}/{$record->id}/status", ['status' => 'under_review'])->assertForbidden();
        $this->actingAs(User::factory()->superAdmin()->create())->get("/admin/{$c['admin']}")->assertForbidden();
    }

    // ---------------------------------------------------------------- Ownership

    #[DataProvider('modules')]
    public function test_a_resident_cannot_reach_someone_elses_record(string $key): void
    {
        $c = $this->cfg($key);
        $record = $this->record($key, $this->otherResidentA);
        $url = "{$c['uri']}/{$record->reference_no}";

        foreach ([$this->residentA, $this->residentB] as $intruder) {
            $this->actingAs($intruder);
            $this->get($url)->assertNotFound();
            $this->get("{$url}/edit")->assertNotFound();
            $this->put($url, $c['payload'] + $c['change'])->assertNotFound();
            $this->post("{$url}/cancel")->assertNotFound();
        }

        $fresh = $record->fresh();
        $this->assertSame('pending', $fresh->status);
        $this->assertEquals($record->updated_at, $fresh->updated_at);          // untouched
        $this->assertSame(0, $fresh->statusHistory()->count());                // no history written by intruders
    }

    // ---------------------------------------------------------------- Edit and cancel

    #[DataProvider('modules')]
    public function test_a_resident_can_edit_while_the_record_is_pending(string $key): void
    {
        $c = $this->cfg($key);
        $record = $this->record($key, $this->residentA);
        $url = "{$c['uri']}/{$record->reference_no}";

        $this->actingAs($this->residentA)->get("{$url}/edit")->assertOk();

        $this->put($url, $c['change'] + $c['payload'])->assertRedirect($url)->assertSessionHas('status');

        $record->refresh();
        $this->assertSame($c['change'][$c['changed_column']], (string) $record->{$c['changed_column']});
        $this->assertSame('pending', $record->status);
        $this->assertSame('Details updated by resident.', $record->statusHistory()->first()->remarks);
    }

    #[DataProvider('modules')]
    public function test_a_resident_cannot_edit_once_processing_has_started(string $key): void
    {
        $c = $this->cfg($key);
        $record = $this->record($key, $this->residentA, ['status' => $c['locked']]);
        $url = "{$c['uri']}/{$record->reference_no}";
        $before = (string) $record->{$c['changed_column']};

        $this->actingAs($this->residentA)->get("{$url}/edit")->assertRedirect($url)->assertSessionHas('warning');
        $this->put($url, $c['change'] + $c['payload'])->assertRedirect($url)->assertSessionHas('warning');

        $this->assertSame($before, (string) $record->fresh()->{$c['changed_column']});
    }

    #[DataProvider('modules')]
    public function test_a_resident_can_cancel_but_the_record_is_kept(string $key): void
    {
        $c = $this->cfg($key);
        $record = $this->record($key, $this->residentA);
        $url = "{$c['uri']}/{$record->reference_no}";

        $this->actingAs($this->residentA)->post("{$url}/cancel")->assertRedirect($url)->assertSessionHas('status');

        $record->refresh();
        $this->assertSame('cancelled', $record->status);
        $this->assertDatabaseHas($record->getTable(), ['id' => $record->id]);
        $this->assertSame('cancelled', $record->statusHistory()->first()->to_status);

        // A cancelled record cannot be cancelled or edited again.
        $this->post("{$url}/cancel")->assertSessionHas('warning');
        $this->get("{$url}/edit")->assertSessionHas('warning');
    }

    #[DataProvider('modules')]
    public function test_a_record_that_is_being_processed_cannot_be_cancelled(string $key): void
    {
        $c = $this->cfg($key);
        $record = $this->record($key, $this->residentA, ['status' => $c['not_cancellable']]);

        $this->actingAs($this->residentA)->post("{$c['uri']}/{$record->reference_no}/cancel")->assertSessionHas('warning');

        $this->assertSame($c['not_cancellable'], $record->fresh()->status);
    }

    // ---------------------------------------------------------------- Barangay isolation (admin)

    #[DataProvider('modules')]
    public function test_an_admin_only_sees_their_own_barangay(string $key): void
    {
        $c = $this->cfg($key);
        $own = $this->record($key, $this->residentA);
        $foreign = $this->record($key, $this->residentB);

        $this->actingAs($this->adminA)->get("/admin/{$c['admin']}")
            ->assertOk()->assertSee($own->reference_no)->assertDontSee($foreign->reference_no);
        $this->get("/admin/{$c['admin']}/{$own->id}")->assertOk()->assertSee($own->reference_no);

        // Changing the id in the URL never reaches another barangay's record.
        $this->get("/admin/{$c['admin']}/{$foreign->id}")->assertNotFound();
        $this->patch("/admin/{$c['admin']}/{$foreign->id}/status", $c['review'])->assertNotFound();
        $this->assertSame('pending', $foreign->fresh()->status);

        $this->actingAs($this->adminB)->get("/admin/{$c['admin']}")->assertSee($foreign->reference_no)->assertDontSee($own->reference_no);
    }

    #[DataProvider('modules')]
    public function test_the_admin_list_can_be_filtered_and_searched(string $key): void
    {
        $c = $this->cfg($key);
        $pending = $this->record($key, $this->residentA);
        $done = $this->record($key, $this->otherResidentA, ['status' => $c['negative']]);
        $this->actingAs($this->adminA);

        $refs = fn (string $query) => $this->get("/admin/{$c['admin']}{$query}")->assertOk()
            ->viewData('records')->getCollection()->pluck('reference_no')->sort()->values()->all();

        $this->assertSame([$pending->reference_no], $refs('?status=pending'));
        $this->assertSame([$done->reference_no], $refs('?status='.$c['negative']));
        $this->assertSame([$done->reference_no], $refs('?q='.urlencode('Oscar')));
        $this->assertSame([$pending->reference_no], $refs('?q='.$pending->reference_no));
        $this->assertCount(2, $refs(''));
    }

    // ---------------------------------------------------------------- Processing

    #[DataProvider('modules')]
    public function test_an_admin_can_process_a_record_and_the_resident_sees_it(string $key): void
    {
        $c = $this->cfg($key);
        $record = $this->record($key, $this->residentA);

        $this->actingAs($this->adminA)
            ->patch("/admin/{$c['admin']}/{$record->id}/status", $c['review'] + ['remarks' => 'We are processing this now.'])
            ->assertRedirect("/admin/{$c['admin']}/{$record->id}")->assertSessionHas('status');

        $record->refresh();
        $this->assertSame($c['review']['status'], $record->status);
        $this->assertSame($this->adminA->id, $record->handled_by);
        $this->assertNotNull($record->handled_at);
        $this->assertSame('We are processing this now.', $record->admin_remarks);

        $entry = $record->statusHistory()->first();
        $this->assertSame('pending', $entry->from_status);
        $this->assertSame($c['review']['status'], $entry->to_status);
        $this->assertSame($this->adminA->id, $entry->actor_id);
        $this->assertDatabaseHas('activity_logs', ['barangay_id' => $this->a->id, 'user_id' => $this->adminA->id]);
        $this->assertTrue(ActivityLog::where('description', 'like', "{$record->reference_no} set to%")->exists());

        // The resident sees the new status and the message, and the admin's name stays private.
        $this->actingAs($this->residentA)->get("{$c['uri']}/{$record->reference_no}")
            ->assertOk()->assertSee('We are processing this now.')->assertSee(ucwords(str_replace('_', ' ', $c['review']['status'])))
            ->assertSee('Barangay staff')->assertDontSee($this->adminA->name);
    }

    #[DataProvider('modules')]
    public function test_status_changes_must_follow_the_allowed_transitions(string $key): void
    {
        $c = $this->cfg($key);
        $record = $this->record($key, $this->residentA);
        $url = "/admin/{$c['admin']}/{$record->id}/status";
        $this->actingAs($this->adminA);

        $this->patch($url, ['status' => 'cancelled'])->assertSessionHasErrors('status');   // only residents cancel
        $this->patch($url, ['status' => 'bogus'])->assertSessionHasErrors('status');
        $this->patch($url, [])->assertSessionHasErrors('status');
        $this->assertSame('pending', $record->fresh()->status);

        // Rejecting / dismissing needs remarks, and the outcome is final.
        $this->patch($url, ['status' => $c['negative']])->assertSessionHasErrors('remarks');
        $this->assertSame('pending', $record->fresh()->status);

        $this->patch($url, ['status' => $c['negative'], 'remarks' => 'Not eligible.'])->assertSessionHasNoErrors();
        $this->assertSame($c['negative'], $record->fresh()->status);

        $this->patch($url, $c['review'])->assertSessionHasErrors('status');
        $this->assertSame($c['negative'], $record->fresh()->status);
        $this->get("/admin/{$c['admin']}/{$record->id}")->assertOk()->assertSee('final status');
    }

    #[DataProvider('modules')]
    public function test_nothing_can_be_deleted(string $key): void
    {
        $c = $this->cfg($key);
        $record = $this->record($key, $this->residentA);

        $this->actingAs($this->residentA)->delete("{$c['uri']}/{$record->reference_no}")->assertStatus(405);
        $this->actingAs($this->adminA)->delete("/admin/{$c['admin']}/{$record->id}")->assertStatus(405);
        $this->assertDatabaseHas($record->getTable(), ['id' => $record->id]);
    }

    // ---------------------------------------------------------------- My Transactions + dashboard

    public function test_my_transactions_lists_only_the_residents_own_items_across_modules(): void
    {
        $own = [];
        foreach (['service', 'blotter', 'health', 'report'] as $key) {
            $own[$key] = $this->record($key, $this->residentA);
            $this->record($key, $this->otherResidentA);   // same barangay, other resident
            $this->record($key, $this->residentB);        // other barangay
        }
        $this->actingAs($this->residentA);

        $page = $this->get('/resident/transactions')->assertOk();
        $this->assertSame(4, $page->viewData('transactions')->total());
        foreach ($own as $record) {
            $page->assertSee($record->reference_no);
        }
        $page->assertViewHas('counts', fn ($counts) => $counts->sum() === 4 && $counts['pending'] === 4);

        $refs = fn (string $query) => $this->get('/resident/transactions'.$query)->assertOk()
            ->viewData('transactions')->getCollection()->pluck('reference_no')->all();

        $this->assertSame([$own['blotter']->reference_no], $refs('?type=blotter'));
        $this->assertSame([$own['report']->reference_no], $refs('?q='.$own['report']->reference_no));

        $own['health']->forceFill(['status' => 'approved'])->save();
        $this->assertSame([$own['health']->reference_no], $refs('?status=approved'));
        $this->assertSame([], $refs('?status=completed'));
    }

    public function test_my_transactions_is_paginated(): void
    {
        ServiceRequest::factory()->count(12)->create(['user_id' => $this->residentA->id, 'barangay_id' => $this->a->id]);

        $this->actingAs($this->residentA)->get('/resident/transactions')
            ->assertViewHas('transactions', fn ($p) => $p->total() === 12 && $p->count() === 10 && $p->lastPage() === 2);
        $this->get('/resident/transactions?page=2')->assertViewHas('transactions', fn ($p) => $p->count() === 2);
    }

    public function test_the_dashboard_shows_real_recent_transactions_and_working_links(): void
    {
        $record = $this->record('service', $this->residentA);

        $this->actingAs($this->residentA)->get('/resident/dashboard')
            ->assertOk()
            ->assertSee($record->reference_no)
            ->assertDontSee('#BC-2024-0891')
            ->assertSee(route('resident.health.create'), false)
            ->assertSee(route('resident.blotter.create'), false)
            ->assertSee(route('resident.reports.create'), false);

        $other = $this->record('service', $this->residentB);
        $this->get('/resident/dashboard')->assertDontSee($other->reference_no);
    }

    public function test_old_static_page_links_still_work(): void
    {
        $this->actingAs($this->residentA);

        $this->get('/resident/request-indigency')->assertRedirect('/resident/services/requests/create?type=indigency');
        $this->get('/resident/blotter-submit')->assertRedirect('/resident/blotter/create');
        $this->get('/resident/health-appointment')->assertRedirect('/resident/health/create');
        $this->get('/resident/submit-report')->assertRedirect('/resident/reports/create');
        $this->get('/resident/indigency-confirmation')->assertRedirect('/resident/transactions');
    }

    public function test_the_super_admin_dashboard_counts_pending_transactions(): void
    {
        $this->record('service', $this->residentA);
        $this->record('blotter', $this->residentA);
        $this->record('health', $this->residentB);
        $this->record('report', $this->residentB, ['status' => 'resolved']);

        $this->actingAs(User::factory()->superAdmin()->create());
        $this->get('/superadmin/dashboard')->assertViewHas('stats', fn ($s) => $s['pending_transactions'] === 3);
        $this->get("/superadmin/dashboard?barangay={$this->a->id}")->assertViewHas('stats', fn ($s) => $s['pending_transactions'] === 2);
    }
}
