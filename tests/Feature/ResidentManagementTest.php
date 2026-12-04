<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ResidentManagementTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Str0ngPassw0rd!';

    private Barangay $a;

    private Barangay $b;

    private User $adminA;

    private User $adminB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->a = Barangay::factory()->create(['name' => 'Barangay Alpha']);
        $this->b = Barangay::factory()->create(['name' => 'Barangay Beta']);
        $this->adminA = User::factory()->admin()->create(['barangay_id' => $this->a->id, 'name' => 'Admin Alpha']);
        $this->adminB = User::factory()->admin()->create(['barangay_id' => $this->b->id, 'name' => 'Admin Beta']);
    }

    private function inA(array $attrs = []): User
    {
        return User::factory()->create(array_merge(['barangay_id' => $this->a->id], $attrs));
    }

    private function inB(array $attrs = []): User
    {
        return User::factory()->create(array_merge(['barangay_id' => $this->b->id], $attrs));
    }

    private function residentData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Walk In Resident',
            'email' => 'walkin@example.test',
            'phone' => '09171234567',
            'address' => 'Zone 1',
            'purok' => 'Purok 3',
            'birthdate' => '1990-01-01',
            'role' => 'resident',
        ], $overrides);
    }

    // ---------------------------------------------------------------- Access control

    public function test_only_a_barangay_admin_can_open_the_resident_pages(): void
    {
        $resident = $this->inA();
        $target = $this->inA();

        foreach (['/admin/residents', '/admin/residents/create', "/admin/residents/{$target->id}", "/admin/residents/{$target->id}/edit"] as $url) {
            $this->actingAs($resident)->get($url)->assertForbidden();
            $this->actingAs(User::factory()->superAdmin()->create())->get($url)->assertForbidden();
        }

        $this->actingAs($resident)->post('/admin/residents', $this->residentData())->assertForbidden();
        $this->actingAs($resident)->post("/admin/residents/{$target->id}/verify")->assertForbidden();
        $this->get('/admin/residents')->assertForbidden();
        auth()->logout();
        $this->get('/admin/residents')->assertRedirect('/admin/login');
    }

    // ---------------------------------------------------------------- Barangay isolation

    public function test_directory_lists_only_the_admins_own_barangay(): void
    {
        $this->inA(['name' => 'Alice Alpha']);
        $this->inB(['name' => 'Bob Beta']);

        $this->actingAs($this->adminA)->get('/admin/residents')
            ->assertOk()->assertSee('Alice Alpha')->assertDontSee('Bob Beta');

        $this->actingAs($this->adminB)->get('/admin/residents')
            ->assertOk()->assertSee('Bob Beta')->assertDontSee('Alice Alpha');
    }

    public function test_admin_cannot_reach_another_barangays_resident_by_changing_the_id(): void
    {
        $foreign = $this->inB(['name' => 'Bob Beta', 'verification_status' => 'pending']);
        $this->actingAs($this->adminA);

        $this->get("/admin/residents/{$foreign->id}")->assertNotFound();
        $this->get("/admin/residents/{$foreign->id}/edit")->assertNotFound();
        $this->put("/admin/residents/{$foreign->id}", $this->residentData(['email' => $foreign->email]))->assertNotFound();
        $this->post("/admin/residents/{$foreign->id}/verify")->assertNotFound();
        $this->post("/admin/residents/{$foreign->id}/correction", ['note' => 'Nope'])->assertNotFound();
        $this->patch("/admin/residents/{$foreign->id}/status")->assertNotFound();

        $foreign->refresh();
        $this->assertSame('Bob Beta', $foreign->name);
        $this->assertSame('pending', $foreign->verification_status);
        $this->assertTrue($foreign->is_active);
    }

    public function test_admins_and_the_super_admin_are_not_reachable_as_residents(): void
    {
        $super = User::factory()->superAdmin()->create();
        $this->actingAs($this->adminA);

        foreach ([$this->adminA, $super] as $target) {
            $this->get("/admin/residents/{$target->id}")->assertNotFound();
            $this->patch("/admin/residents/{$target->id}/status")->assertNotFound();
        }
    }

    public function test_policy_allows_only_same_barangay_residents(): void
    {
        $own = $this->inA();
        $foreign = $this->inB();

        $this->assertTrue(Gate::forUser($this->adminA)->allows('manageResident', $own));
        $this->assertFalse(Gate::forUser($this->adminA)->allows('manageResident', $foreign));
        $this->assertFalse(Gate::forUser($this->adminA)->allows('manageResident', $this->adminB));
        $this->assertFalse(Gate::forUser($own)->allows('manageResident', $own));
    }

    // ---------------------------------------------------------------- Listing and filters

    public function test_search_and_filters(): void
    {
        $this->inA(['name' => 'Verified Vera', 'verification_status' => 'verified', 'purok' => 'Purok 1']);
        $this->inA(['name' => 'Pending Pedro', 'verification_status' => 'pending', 'purok' => 'Purok 2']);
        $this->inA(['name' => 'Fixing Fely', 'verification_status' => 'needs_correction', 'purok' => 'Purok 3']);
        $this->inA(['name' => 'Youthful Yuri', 'role' => 'youth', 'purok' => 'Purok 1']);
        $this->inA(['name' => 'Archived Arturo', 'is_active' => false, 'purok' => 'Purok 4']);
        $this->inB(['name' => 'Foreign Fred', 'purok' => 'Purok 2']);
        $this->actingAs($this->adminA);

        // Names in the directory table for a given query string (the side panel is ignored).
        $names = fn (string $query) => $this->get('/admin/residents'.$query)
            ->assertOk()->viewData('residents')->getCollection()->pluck('name')->sort()->values()->all();

        $this->assertSame(['Pending Pedro'], $names('?q=Pedro'));
        $this->assertSame(['Pending Pedro'], $names('?status=pending'));
        $this->assertSame(['Fixing Fely'], $names('?status=needs_correction'));
        $this->assertSame(['Archived Arturo'], $names('?status=inactive'));
        $this->assertSame(['Youthful Yuri'], $names('?type=youth'));
        $this->assertSame(['Pending Pedro'], $names('?purok=Purok 2')); // Foreign Fred is in another barangay
        $this->assertSame(['Archived Arturo', 'Fixing Fely', 'Pending Pedro', 'Verified Vera', 'Youthful Yuri'], $names(''));
    }

    public function test_directory_counts_are_real_and_scoped(): void
    {
        $this->inA(['verification_status' => 'verified']);
        $this->inA(['verification_status' => 'verified']);
        $this->inA(['verification_status' => 'pending']);
        $this->inA(['verification_status' => 'needs_correction']);
        $this->inB(['verification_status' => 'pending']);

        $this->actingAs($this->adminA)->get('/admin/residents')
            ->assertViewHas('counts', fn ($c) => $c['total'] === 4 && $c['verified'] === 2 && $c['pending'] === 1 && $c['needs_correction'] === 1);
    }

    public function test_new_registrations_show_up_for_the_right_admin(): void
    {
        $this->post('/register', [
            'name' => 'Newly Registered', 'email' => 'new@example.test', 'phone' => '09171234567',
            'barangay_id' => $this->a->id, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD, 'accept_terms' => '1',
        ])->assertRedirect('/');

        $this->actingAs($this->adminA)->get('/admin/residents?status=pending')->assertSee('Newly Registered');
        $this->actingAs($this->adminB)->get('/admin/residents')->assertDontSee('Newly Registered');
    }

    // ---------------------------------------------------------------- Create

    public function test_admin_can_create_a_resident_in_their_own_barangay(): void
    {
        $response = $this->actingAs($this->adminA)->post('/admin/residents', $this->residentData([
            'barangay_id' => $this->b->id, // injection attempt: must be ignored
            'verification_status' => 'pending',
        ]));

        $resident = User::where('email', 'walkin@example.test')->firstOrFail();
        $response->assertRedirect("/admin/residents/{$resident->id}")->assertSessionHas('temp_password');

        $this->assertSame($this->a->id, $resident->barangay_id);
        $this->assertSame('resident', $resident->role);
        $this->assertSame('verified', $resident->verification_status);
        $this->assertSame($this->adminA->id, $resident->verified_by);
        $this->assertTrue($resident->must_change_password);
        $this->assertTrue($resident->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'resident.created', 'barangay_id' => $this->a->id, 'user_id' => $this->adminA->id]);

        // The temporary password is shown once on the next page...
        $temporary = session('temp_password');
        $this->assertNotEmpty($temporary);
        $this->get("/admin/residents/{$resident->id}")->assertOk()->assertSee($temporary);
        $this->get("/admin/residents/{$resident->id}")->assertDontSee($temporary);

        // ...is stored hashed, and works for the first login only until it is changed.
        $this->assertNotSame($temporary, $resident->password);
        auth()->logout();
        $this->post('/login', ['email' => 'walkin@example.test', 'password' => $temporary])->assertRedirect('/resident/dashboard');
        $this->get('/resident/dashboard')->assertRedirect('/resident/profile/edit#password');
    }

    public function test_admin_can_create_a_youth_member_but_never_a_privileged_account(): void
    {
        $this->actingAs($this->adminA);

        $this->post('/admin/residents', $this->residentData(['role' => 'youth', 'email' => 'sk@example.test']))->assertSessionHasNoErrors();
        $this->assertSame('youth', User::where('email', 'sk@example.test')->firstOrFail()->role);

        foreach (['admin', 'super_admin', ''] as $bad) {
            $this->post('/admin/residents', $this->residentData(['role' => $bad, 'email' => "x{$bad}@example.test"]))->assertSessionHasErrors('role');
        }
        $this->assertSame(0, User::where('email', 'like', 'x%@example.test')->count());
    }

    public function test_create_validation(): void
    {
        $this->inA(['email' => 'taken@example.test']);
        $this->actingAs($this->adminA);

        $this->post('/admin/residents', [])->assertSessionHasErrors(['name', 'email', 'phone', 'role']);
        $this->post('/admin/residents', $this->residentData(['email' => 'TAKEN@example.test']))->assertSessionHasErrors('email');
        $this->post('/admin/residents', $this->residentData(['birthdate' => now()->addYear()->format('Y-m-d')]))->assertSessionHasErrors('birthdate');
        $this->post('/admin/residents', $this->residentData(['phone' => 'abc']))->assertSessionHasErrors('phone');

        $this->assertSame(0, User::where('email', 'walkin@example.test')->count());
    }

    // ---------------------------------------------------------------- Read / update

    public function test_admin_can_view_and_edit_a_resident(): void
    {
        $resident = $this->inA(['name' => 'Old Name', 'email' => 'old@example.test']);
        $this->actingAs($this->adminA);

        $this->get("/admin/residents/{$resident->id}")->assertOk()->assertSee('Old Name')->assertSee('old@example.test');
        $this->get("/admin/residents/{$resident->id}/edit")->assertOk()->assertSee('Old Name');

        $this->put("/admin/residents/{$resident->id}", $this->residentData(['name' => 'New Name', 'email' => 'old@example.test', 'role' => 'youth']))
            ->assertRedirect("/admin/residents/{$resident->id}");

        $resident->refresh();
        $this->assertSame('New Name', $resident->name);
        $this->assertSame('youth', $resident->role);
        $this->assertSame($this->a->id, $resident->barangay_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'resident.updated', 'barangay_id' => $this->a->id]);
    }

    public function test_update_cannot_promote_a_resident_or_move_them_to_another_barangay(): void
    {
        $resident = $this->inA(['email' => 'old@example.test']);
        $this->actingAs($this->adminA);

        $this->put("/admin/residents/{$resident->id}", $this->residentData(['email' => 'old@example.test', 'role' => 'admin']))->assertSessionHasErrors('role');
        $this->put("/admin/residents/{$resident->id}", $this->residentData(['email' => 'old@example.test', 'barangay_id' => $this->b->id]))->assertSessionHasNoErrors();

        $resident->refresh();
        $this->assertSame('resident', $resident->role);
        $this->assertSame($this->a->id, $resident->barangay_id);
    }

    // ---------------------------------------------------------------- Verification workflow

    public function test_admin_can_verify_a_pending_resident(): void
    {
        $resident = $this->inA(['verification_status' => 'pending']);

        $this->actingAs($this->adminA)->post("/admin/residents/{$resident->id}/verify")->assertRedirect();

        $resident->refresh();
        $this->assertSame('verified', $resident->verification_status);
        $this->assertSame($this->adminA->id, $resident->verified_by);
        $this->assertNotNull($resident->verified_at);
        $this->assertNull($resident->verification_note);
        $this->assertDatabaseHas('activity_logs', ['action' => 'resident.verified', 'barangay_id' => $this->a->id]);
    }

    public function test_admin_can_request_a_correction_and_the_resident_sees_it(): void
    {
        $resident = $this->inA(['verification_status' => 'pending']);
        $this->actingAs($this->adminA);

        $this->post("/admin/residents/{$resident->id}/correction", ['note' => ''])->assertSessionHasErrors('note');
        $this->post("/admin/residents/{$resident->id}/correction", ['note' => 'Please add your purok'])->assertRedirect();

        $resident->refresh();
        $this->assertSame('needs_correction', $resident->verification_status);
        $this->assertSame('Please add your purok', $resident->verification_note);
        $this->assertNull($resident->verified_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'resident.correction_requested']);

        $this->actingAs($resident)->get('/resident/dashboard')->assertOk()->assertSee('Please add your purok');
    }

    public function test_pending_residents_see_a_verification_notice(): void
    {
        $this->actingAs($this->inA(['verification_status' => 'pending']))
            ->get('/resident/dashboard')->assertOk()->assertSee('waiting for verification');

        $this->actingAs($this->inA(['verification_status' => 'verified']))
            ->get('/resident/dashboard')->assertOk()->assertDontSee('waiting for verification');
    }

    // ---------------------------------------------------------------- Archive (no delete)

    public function test_deactivating_blocks_the_resident_and_reactivating_restores_access(): void
    {
        $resident = $this->inA(['email' => 'res@example.test', 'password' => Hash::make(self::PASSWORD)]);
        $this->actingAs($this->adminA);

        $this->patch("/admin/residents/{$resident->id}/status")->assertRedirect();
        $this->assertFalse($resident->fresh()->is_active);

        auth()->logout();
        $this->post('/login', ['email' => 'res@example.test', 'password' => self::PASSWORD])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->adminA)->patch("/admin/residents/{$resident->id}/status");
        $this->assertTrue($resident->fresh()->is_active);
        auth()->logout();
        $this->post('/login', ['email' => 'res@example.test', 'password' => self::PASSWORD])->assertRedirect('/resident/dashboard');
        $this->assertDatabaseHas('activity_logs', ['action' => 'resident.status_changed']);
    }

    public function test_residents_cannot_be_deleted(): void
    {
        $resident = $this->inA();

        $this->actingAs($this->adminA)->delete("/admin/residents/{$resident->id}")->assertStatus(405);
        $this->assertDatabaseHas('users', ['id' => $resident->id]);
    }

    public function test_existing_admin_dashboard_still_renders(): void
    {
        $this->actingAs($this->adminA)->get('/admin/dashboard')->assertOk();
    }
}
