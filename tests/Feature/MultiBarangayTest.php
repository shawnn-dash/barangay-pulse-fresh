<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultiBarangayTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Str0ngPassw0rd!';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function superAdmin(array $attrs = []): User
    {
        return User::factory()->superAdmin()->create(array_merge(['password' => Hash::make(self::PASSWORD)], $attrs));
    }

    private function barangayData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Sukailang',
            'code' => 'suk-001',
            'municipality' => 'Surigao City',
            'province' => 'Surigao del Norte',
            'address' => 'Purok 1',
            'contact_number' => '09171234567',
            'contact_email' => 'suk@example.test',
        ], $overrides);
    }

    private function adminData(Barangay $barangay, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ana Official',
            'email' => 'ana@example.test',
            'phone' => '09171234567',
            'barangay_id' => $barangay->id,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ], $overrides);
    }

    // ---------------------------------------------------------------- Access control

    public function test_super_admin_can_open_every_superadmin_page(): void
    {
        $this->actingAs($this->superAdmin());

        foreach (['dashboard', 'barangays', 'barangays/create', 'admins', 'admins/create', 'residents', 'activity-logs'] as $path) {
            $this->get("/superadmin/{$path}")->assertOk();
        }
    }

    public function test_only_the_super_admin_can_reach_the_superadmin_area(): void
    {
        $barangay = Barangay::factory()->create();
        $admin = User::factory()->admin()->create(['barangay_id' => $barangay->id]);
        $resident = User::factory()->create(['barangay_id' => $barangay->id]);

        foreach ([$admin, $resident] as $user) {
            $this->actingAs($user)->get('/superadmin/dashboard')->assertForbidden();
            $this->actingAs($user)->post('/superadmin/barangays', $this->barangayData())->assertForbidden();
            $this->actingAs($user)->post('/superadmin/admins', $this->adminData($barangay))->assertForbidden();
        }

        $this->assertSame(1, Barangay::count());
        $this->assertSame(1, User::where('role', 'admin')->count());
    }

    public function test_super_admin_logs_in_through_the_admin_page_and_lands_on_the_superadmin_dashboard(): void
    {
        $this->superAdmin(['email' => 'owner@example.test']);

        $this->post('/admin/login', ['email' => 'owner@example.test', 'password' => self::PASSWORD])
            ->assertRedirect('/superadmin/dashboard');

        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login']);
    }

    public function test_super_admin_cannot_use_the_resident_login_page(): void
    {
        $this->superAdmin(['email' => 'owner@example.test']);

        $this->post('/login', ['email' => 'owner@example.test', 'password' => self::PASSWORD])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_super_admin_does_not_enter_the_barangay_admin_area(): void
    {
        $this->actingAs($this->superAdmin())->get('/admin/dashboard')->assertForbidden();
    }

    // ---------------------------------------------------------------- Barangays CRUD

    public function test_super_admin_can_create_a_barangay(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super)->post('/superadmin/barangays', $this->barangayData())
            ->assertRedirect('/superadmin/barangays')
            ->assertSessionHas('status');

        $barangay = Barangay::firstOrFail();
        $this->assertSame('SUK-001', $barangay->code); // normalised to upper case
        $this->assertSame('active', $barangay->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'barangay.created', 'user_id' => $super->id, 'barangay_id' => $barangay->id]);

        $this->get('/superadmin/barangays')->assertOk()->assertSee('Sukailang');
    }

    public function test_barangay_validation_and_uniqueness(): void
    {
        $this->actingAs($this->superAdmin());
        Barangay::factory()->create(['code' => 'SUK-001', 'name' => 'Sukailang', 'municipality' => 'Surigao City', 'province' => 'Surigao del Norte']);

        $this->post('/superadmin/barangays', [])->assertSessionHasErrors(['name', 'code', 'municipality', 'province']);
        $this->post('/superadmin/barangays', $this->barangayData())->assertSessionHasErrors(['name', 'code']);
        $this->post('/superadmin/barangays', $this->barangayData(['name' => 'Other', 'code' => 'OTH-1', 'contact_email' => 'nope']))
            ->assertSessionHasErrors('contact_email');

        $this->assertSame(1, Barangay::count());
    }

    public function test_same_barangay_name_is_allowed_in_another_municipality(): void
    {
        $this->actingAs($this->superAdmin());
        Barangay::factory()->create(['code' => 'A-1', 'name' => 'Poblacion', 'municipality' => 'Surigao City', 'province' => 'Surigao del Norte']);

        $this->post('/superadmin/barangays', $this->barangayData(['name' => 'Poblacion', 'code' => 'B-1', 'municipality' => 'Tandag', 'province' => 'Surigao del Sur']))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Barangay::count());
    }

    public function test_super_admin_can_update_a_barangay(): void
    {
        $this->actingAs($this->superAdmin());
        $barangay = Barangay::factory()->create(['code' => 'OLD-1']);

        $this->get("/superadmin/barangays/{$barangay->id}/edit")->assertOk();

        $this->put("/superadmin/barangays/{$barangay->id}", $this->barangayData(['name' => 'Renamed', 'code' => 'OLD-1']))
            ->assertRedirect('/superadmin/barangays');

        $this->assertSame('Renamed', $barangay->fresh()->name);
        $this->assertDatabaseHas('activity_logs', ['action' => 'barangay.updated', 'barangay_id' => $barangay->id]);
    }

    public function test_barangays_can_be_deactivated_but_never_deleted(): void
    {
        $this->actingAs($this->superAdmin());
        $barangay = Barangay::factory()->create();

        $this->delete("/superadmin/barangays/{$barangay->id}")->assertStatus(405);
        $this->assertDatabaseHas('barangays', ['id' => $barangay->id]);

        $this->patch("/superadmin/barangays/{$barangay->id}/status")->assertRedirect();
        $this->assertSame('inactive', $barangay->fresh()->status);

        $this->patch("/superadmin/barangays/{$barangay->id}/status");
        $this->assertSame('active', $barangay->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'barangay.status_changed']);
    }

    public function test_barangay_search_and_status_filter(): void
    {
        $this->actingAs($this->superAdmin());
        Barangay::factory()->create(['name' => 'Alpha Place', 'code' => 'ALP-1']);
        Barangay::factory()->inactive()->create(['name' => 'Beta Place', 'code' => 'BET-1']);

        $this->get('/superadmin/barangays?q=Alpha')->assertSee('Alpha Place')->assertDontSee('Beta Place');
        $this->get('/superadmin/barangays?status=inactive')->assertSee('Beta Place')->assertDontSee('Alpha Place');
    }

    // ---------------------------------------------------------------- Barangay admins

    public function test_super_admin_can_create_a_barangay_admin(): void
    {
        $super = $this->superAdmin();
        $barangay = Barangay::factory()->create();

        $this->actingAs($super)->post('/superadmin/admins', $this->adminData($barangay))
            ->assertRedirect('/superadmin/admins');

        $admin = User::where('email', 'ana@example.test')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertSame($barangay->id, $admin->barangay_id);
        $this->assertTrue($admin->is_approved);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check(self::PASSWORD, $admin->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'admin.created', 'user_id' => $super->id]);

        // The new admin can sign in and lands in their own barangay.
        auth()->logout();
        $this->post('/admin/login', ['email' => 'ana@example.test', 'password' => self::PASSWORD])
            ->assertRedirect('/admin/dashboard');
    }

    public function test_barangay_admin_validation(): void
    {
        $this->actingAs($this->superAdmin());
        $active = Barangay::factory()->create();
        $inactive = Barangay::factory()->inactive()->create();
        User::factory()->create(['email' => 'taken@example.test']);

        $this->post('/superadmin/admins', [])->assertSessionHasErrors(['name', 'email', 'barangay_id', 'password']);
        $this->post('/superadmin/admins', $this->adminData($inactive))->assertSessionHasErrors('barangay_id');
        $this->post('/superadmin/admins', $this->adminData($active, ['barangay_id' => 99999]))->assertSessionHasErrors('barangay_id');
        $this->post('/superadmin/admins', $this->adminData($active, ['email' => 'taken@example.test']))->assertSessionHasErrors('email');
        $this->post('/superadmin/admins', $this->adminData($active, ['password' => 'short', 'password_confirmation' => 'short']))->assertSessionHasErrors('password');
        $this->post('/superadmin/admins', $this->adminData($active, ['password_confirmation' => 'Mismatch12345!']))->assertSessionHasErrors('password');

        $this->assertSame(0, User::where('role', 'admin')->count());
    }

    public function test_super_admin_can_reassign_and_reset_a_barangay_admin(): void
    {
        $this->actingAs($this->superAdmin());
        $a = Barangay::factory()->create();
        $b = Barangay::factory()->create();
        $admin = User::factory()->admin()->create(['barangay_id' => $a->id, 'email' => 'x@example.test']);
        $oldHash = $admin->password;

        $this->get("/superadmin/admins/{$admin->id}/edit")->assertOk();

        // No password supplied: password stays the same.
        $this->put("/superadmin/admins/{$admin->id}", $this->adminData($b, ['email' => 'x@example.test', 'password' => '', 'password_confirmation' => '']))
            ->assertRedirect('/superadmin/admins');
        $admin->refresh();
        $this->assertSame($b->id, $admin->barangay_id);
        $this->assertSame($oldHash, $admin->password);

        // Password supplied: it is reset.
        $this->put("/superadmin/admins/{$admin->id}", $this->adminData($b, ['email' => 'x@example.test', 'password' => 'An0therLongPass!', 'password_confirmation' => 'An0therLongPass!']));
        $this->assertTrue(Hash::check('An0therLongPass!', $admin->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'admin.updated']);
    }

    public function test_super_admin_and_residents_cannot_be_managed_as_barangay_admins(): void
    {
        $super = $this->superAdmin();
        $barangay = Barangay::factory()->create();
        $resident = User::factory()->create(['barangay_id' => $barangay->id]);
        $this->actingAs($super);

        foreach ([$super, $resident] as $target) {
            $this->get("/superadmin/admins/{$target->id}/edit")->assertNotFound();
            $this->put("/superadmin/admins/{$target->id}", $this->adminData($barangay))->assertNotFound();
            $this->patch("/superadmin/admins/{$target->id}/status")->assertNotFound();
        }

        $this->assertSame('super_admin', $super->fresh()->role);
        $this->assertTrue($super->fresh()->is_active);
    }

    public function test_deactivated_admin_cannot_log_in_and_loses_access_immediately(): void
    {
        $barangay = Barangay::factory()->create();
        $admin = User::factory()->admin()->create(['barangay_id' => $barangay->id, 'email' => 'ana@example.test', 'password' => Hash::make(self::PASSWORD)]);

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();

        $this->actingAs($this->superAdmin())->patch("/superadmin/admins/{$admin->id}/status")->assertRedirect();
        $this->assertFalse($admin->fresh()->is_active);

        // A session that already exists is refused...
        $this->actingAs($admin->fresh())->get('/admin/dashboard')->assertForbidden();

        // ...and a new login is refused with the generic message.
        auth()->logout();
        $this->post('/admin/login', ['email' => 'ana@example.test', 'password' => self::PASSWORD])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Re-activating restores access.
        $this->actingAs($this->superAdmin())->patch("/superadmin/admins/{$admin->id}/status");
        auth()->logout();
        $this->post('/admin/login', ['email' => 'ana@example.test', 'password' => self::PASSWORD])
            ->assertRedirect('/admin/dashboard');
    }

    // ---------------------------------------------------------------- Barangay on/off and registration

    public function test_deactivating_a_barangay_blocks_its_users(): void
    {
        $barangay = Barangay::factory()->create();
        $resident = User::factory()->create(['barangay_id' => $barangay->id, 'email' => 'res@example.test', 'password' => Hash::make(self::PASSWORD)]);

        $this->actingAs($resident)->get('/resident/dashboard')->assertOk();

        $this->actingAs($this->superAdmin())->patch("/superadmin/barangays/{$barangay->id}/status");

        // Existing session is refused.
        $this->actingAs($resident->fresh())->get('/resident/dashboard')->assertForbidden();

        // New login is refused with a clear message.
        auth()->logout();
        $this->post('/login', ['email' => 'res@example.test', 'password' => self::PASSWORD])
            ->assertSessionHasErrors(['email' => 'Your account is not linked to an active barangay. Please contact the platform administrator.']);
        $this->assertGuest();
    }

    public function test_registration_only_offers_and_accepts_active_barangays(): void
    {
        $active = Barangay::factory()->create(['name' => 'Barangay Open']);
        $inactive = Barangay::factory()->inactive()->create(['name' => 'Barangay Closed']);

        $this->get('/register')->assertSee('Barangay Open')->assertDontSee('Barangay Closed');

        $payload = [
            'name' => 'Juan', 'email' => 'juan@example.test', 'phone' => '09171234567',
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD, 'accept_terms' => '1',
        ];

        $this->post('/register', $payload + ['barangay_id' => $inactive->id])->assertSessionHasErrors('barangay_id');
        $this->post('/register', $payload + ['barangay_id' => 99999])->assertSessionHasErrors('barangay_id');
        $this->post('/register', $payload)->assertSessionHasErrors('barangay_id');
        $this->assertSame(0, User::count());

        $this->post('/register', $payload + ['barangay_id' => $active->id])->assertRedirect('/');
        $this->assertSame($active->id, User::firstOrFail()->barangay_id);
    }

    public function test_registration_cannot_self_assign_youth_role(): void
    {
        $barangay = Barangay::factory()->create();

        $this->post('/register', [
            'name' => 'Juan', 'email' => 'juan@example.test', 'phone' => '09171234567', 'role' => 'youth',
            'barangay_id' => $barangay->id, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD, 'accept_terms' => '1',
        ]);

        $this->assertSame('resident', User::firstOrFail()->role);
    }

    // ---------------------------------------------------------------- Residents (super admin)

    public function test_super_admin_can_assign_a_barangay_and_youth_role_to_a_resident(): void
    {
        $this->actingAs($this->superAdmin());
        $barangay = Barangay::factory()->create();
        $orphan = User::factory()->create(['barangay_id' => null]);

        $this->get('/superadmin/residents?barangay=none')->assertOk()->assertSee($orphan->email);

        $this->patch("/superadmin/residents/{$orphan->id}", ['barangay_id' => $barangay->id, 'role' => 'youth'])
            ->assertSessionHasNoErrors();

        $orphan->refresh();
        $this->assertSame($barangay->id, $orphan->barangay_id);
        $this->assertSame('youth', $orphan->role);
        $this->assertDatabaseHas('activity_logs', ['action' => 'resident.updated']);
    }

    public function test_resident_update_rejects_privileged_roles_and_inactive_barangays(): void
    {
        $this->actingAs($this->superAdmin());
        $active = Barangay::factory()->create();
        $inactive = Barangay::factory()->inactive()->create();
        $resident = User::factory()->create(['barangay_id' => $active->id]);

        $this->patch("/superadmin/residents/{$resident->id}", ['barangay_id' => $active->id, 'role' => 'super_admin'])->assertSessionHasErrors('role');
        $this->patch("/superadmin/residents/{$resident->id}", ['barangay_id' => $active->id, 'role' => 'admin'])->assertSessionHasErrors('role');
        $this->patch("/superadmin/residents/{$resident->id}", ['barangay_id' => $inactive->id, 'role' => 'resident'])->assertSessionHasErrors('barangay_id');

        $this->assertSame('resident', $resident->fresh()->role);
        $this->assertSame($active->id, $resident->fresh()->barangay_id);
    }

    public function test_resident_routes_cannot_touch_admins_or_the_super_admin(): void
    {
        $super = $this->superAdmin();
        $barangay = Barangay::factory()->create();
        $admin = User::factory()->admin()->create(['barangay_id' => $barangay->id]);
        $this->actingAs($super);

        foreach ([$admin, $super] as $target) {
            $this->patch("/superadmin/residents/{$target->id}", ['barangay_id' => $barangay->id, 'role' => 'resident'])->assertNotFound();
            $this->patch("/superadmin/residents/{$target->id}/status")->assertNotFound();
        }

        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertSame('super_admin', $super->fresh()->role);
    }

    public function test_super_admin_can_deactivate_a_resident(): void
    {
        $this->actingAs($this->superAdmin());
        $resident = User::factory()->create();

        $this->patch("/superadmin/residents/{$resident->id}/status")->assertRedirect();
        $this->assertFalse($resident->fresh()->is_active);
        $this->actingAs($resident->fresh())->get('/resident/dashboard')->assertForbidden();
    }

    // ---------------------------------------------------------------- Dashboard and logs

    public function test_dashboard_statistics_come_from_the_database(): void
    {
        $a = Barangay::factory()->create();
        $b = Barangay::factory()->inactive()->create();
        User::factory()->count(3)->create(['barangay_id' => $a->id]);
        User::factory()->youth()->create(['barangay_id' => $b->id]);
        User::factory()->admin()->create(['barangay_id' => $a->id]);
        User::factory()->pending()->create(['barangay_id' => $a->id]);
        User::factory()->create(['barangay_id' => null]);

        $this->actingAs($this->superAdmin())->get('/superadmin/dashboard')
            ->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['barangays_total'] === 2
                && $s['barangays_active'] === 1
                && $s['residents'] === 6
                && $s['admins'] === 1
                && $s['pending_verifications'] === 1
                && $s['unassigned_users'] === 1);
    }

    public function test_dashboard_can_be_filtered_by_barangay(): void
    {
        $a = Barangay::factory()->create();
        $b = Barangay::factory()->create();
        User::factory()->count(3)->create(['barangay_id' => $a->id]);
        User::factory()->count(2)->create(['barangay_id' => $b->id]);

        $this->actingAs($this->superAdmin())->get("/superadmin/dashboard?barangay={$a->id}")
            ->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['residents'] === 3);

        $this->get("/superadmin/dashboard?barangay={$b->id}")
            ->assertViewHas('stats', fn ($s) => $s['residents'] === 2);
    }

    public function test_activity_log_page_lists_and_filters_entries(): void
    {
        $super = $this->superAdmin();
        $a = Barangay::factory()->create(['name' => 'Alpha Place']);
        $b = Barangay::factory()->create(['name' => 'Beta Place']);
        $this->actingAs($super);
        ActivityLog::record('barangay.created', 'Created Alpha thing', $a, $a->id);
        ActivityLog::record('barangay.created', 'Created Beta thing', $b, $b->id);

        $this->get('/superadmin/activity-logs')->assertOk()->assertSee('Created Alpha thing')->assertSee('Created Beta thing');
        $this->get("/superadmin/activity-logs?barangay={$a->id}")->assertSee('Created Alpha thing')->assertDontSee('Created Beta thing');
    }

    // ---------------------------------------------------------------- Super admin console command

    public function test_superadmin_create_command_creates_a_super_admin(): void
    {
        $this->artisan('superadmin:create', ['email' => 'Owner@Example.test', '--name' => 'Owner'])
            ->expectsQuestion('Password (min 12 characters)', 'Sup3rSecretPass!')
            ->expectsQuestion('Confirm password', 'Sup3rSecretPass!')
            ->assertExitCode(0);

        $user = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertSame('super_admin', $user->role);
        $this->assertNull($user->barangay_id);
        $this->assertTrue(Hash::check('Sup3rSecretPass!', $user->password));
    }

    public function test_superadmin_create_command_rejects_weak_passwords(): void
    {
        $this->artisan('superadmin:create', ['email' => 'owner@example.test', '--name' => 'Owner'])
            ->expectsQuestion('Password (min 12 characters)', 'short1')
            ->expectsQuestion('Confirm password', 'short1')
            ->assertExitCode(1);

        $this->assertSame(0, User::count());
    }

    public function test_existing_admin_can_be_promoted_to_super_admin_keeping_the_password(): void
    {
        $barangay = Barangay::factory()->create();
        $user = User::factory()->admin()->create(['barangay_id' => $barangay->id, 'email' => 'me@example.test']);
        $hash = $user->password;

        $this->artisan('superadmin:create', ['email' => 'me@example.test', '--promote' => true])->assertExitCode(0);

        $user->refresh();
        $this->assertSame('super_admin', $user->role);
        $this->assertNull($user->barangay_id);
        $this->assertSame($hash, $user->password);
    }

    public function test_superadmin_create_refuses_unknown_user_when_promoting(): void
    {
        $this->artisan('superadmin:create', ['email' => 'ghost@example.test', '--promote' => true])->assertExitCode(1);
    }
}
