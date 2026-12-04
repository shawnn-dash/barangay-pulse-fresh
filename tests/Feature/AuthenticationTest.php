<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Str0ngPassw0rd!';

    private Barangay $barangay;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->barangay = Barangay::factory()->create(['code' => 'BRG1']);
    }

    private function registrationData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Juan Dela Cruz',
            'email' => 'juan@example.test',
            'phone' => '09171234567',
            'barangay_id' => $this->barangay->id,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'accept_terms' => '1',
        ], $overrides);
    }

    private function resident(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'password' => Hash::make(self::PASSWORD),
            'barangay_id' => $this->barangay->id,
        ], $attrs));
    }

    private function admin(array $attrs = []): User
    {
        return User::factory()->admin()->create(array_merge([
            'password' => Hash::make(self::PASSWORD),
            'barangay_id' => $this->barangay->id,
        ], $attrs));
    }

    // ---------------------------------------------------------------- Registration

    public function test_guest_pages_render(): void
    {
        $this->get('/')->assertOk();
        $this->get('/register')->assertOk()->assertSee($this->barangay->name);
        $this->get('/admin/login')->assertOk();
    }

    public function test_resident_can_register_and_is_sent_to_the_login_page(): void
    {
        $this->post('/register', $this->registrationData())
            ->assertRedirect('/')
            ->assertSessionHas('status');

        // Not signed in automatically.
        $this->assertGuest();

        $user = User::where('email', 'juan@example.test')->firstOrFail();
        $this->assertSame('resident', $user->role);
        $this->assertSame($this->barangay->id, $user->barangay_id);
        $this->assertTrue($user->is_approved);
        $this->assertTrue($user->is_active);
        $this->assertSame('pending', $user->verification_status);
        $this->assertNotSame(self::PASSWORD, $user->password);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));

        // ...and can log in right after.
        $this->post('/login', ['email' => 'juan@example.test', 'password' => self::PASSWORD])
            ->assertRedirect('/resident/dashboard');
    }

    public function test_duplicate_email_is_rejected_case_insensitively(): void
    {
        $this->resident(['email' => 'juan@example.test']);

        $this->post('/register', $this->registrationData(['email' => 'JUAN@Example.test']))
            ->assertSessionHasErrors('email');

        $this->assertSame(1, User::count());
        $this->assertGuest();
    }

    public function test_incomplete_registration_is_rejected(): void
    {
        $this->post('/register', [])
            ->assertSessionHasErrors(['name', 'email', 'phone', 'barangay_id', 'password']);

        $this->assertSame(0, User::count());
    }

    public function test_mismatched_passwords_are_rejected(): void
    {
        $this->post('/register', $this->registrationData(['password_confirmation' => 'Different123']))
            ->assertSessionHasErrors('password');

        $this->assertSame(0, User::count());
    }

    public function test_weak_password_is_rejected(): void
    {
        $this->post('/register', $this->registrationData(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors('password');
    }

    public function test_registration_cannot_assign_privileged_fields(): void
    {
        $this->post('/register', $this->registrationData([
            'role' => 'super_admin',
            'is_approved' => 0,
            'is_active' => 0,
            'status' => 'inactive',
        ]))->assertRedirect('/');

        $user = User::where('email', 'juan@example.test')->firstOrFail();
        $this->assertSame('resident', $user->role);
        $this->assertTrue($user->is_approved);
        $this->assertTrue($user->is_active);

        $this->post('/login', ['email' => 'juan@example.test', 'password' => self::PASSWORD]);
        $this->get('/admin/dashboard')->assertForbidden();
        $this->get('/superadmin/dashboard')->assertForbidden();
    }

    public function test_public_admin_registration_does_not_exist(): void
    {
        $this->get('/admin/register')->assertNotFound();
        $this->post('/admin/register', $this->registrationData())->assertNotFound();

        $this->assertSame(0, User::whereIn('role', ['admin', 'super_admin'])->count());
    }

    public function test_privileged_columns_are_not_mass_assignable(): void
    {
        $user = User::create([
            'name' => 'Mallory',
            'email' => 'mallory@example.test',
            'password' => self::PASSWORD,
            'role' => 'super_admin',
            'is_approved' => true,
            'is_active' => true,
            'barangay_id' => $this->barangay->id,
            'verification_status' => 'verified',
            'must_change_password' => true,
        ])->fresh();

        $this->assertSame('resident', $user->role);
        $this->assertFalse($user->is_approved);
        $this->assertNull($user->barangay_id);
        $this->assertSame('pending', $user->verification_status);
        $this->assertFalse($user->must_change_password);
    }

    public function test_user_loaded_from_the_database_resolves_its_barangay_relation(): void
    {
        // Regression: the legacy `users.barangay` text column must never shadow the relationship.
        $user = $this->resident();
        $loaded = User::findOrFail($user->id);

        $this->assertInstanceOf(Barangay::class, $loaded->barangay);
        $this->assertSame($this->barangay->id, $loaded->barangay->id);
        $this->assertTrue($loaded->hasActiveBarangay());
    }

    // ---------------------------------------------------------------- Resident login / RBAC

    public function test_resident_can_log_in_and_reach_dashboard(): void
    {
        $this->resident(['email' => 'res@example.test']);

        $this->post('/login', ['email' => 'res@example.test', 'password' => self::PASSWORD])
            ->assertRedirect('/resident/dashboard');

        $this->assertAuthenticated();
        $this->get('/resident/dashboard')->assertOk()->assertSee($this->barangay->name);
    }

    public function test_youth_member_uses_the_resident_area(): void
    {
        $this->resident(['email' => 'sk@example.test', 'role' => 'youth']);

        $this->post('/login', ['email' => 'sk@example.test', 'password' => self::PASSWORD])
            ->assertRedirect('/resident/dashboard');

        $this->get('/resident/dashboard')->assertOk();
        $this->get('/admin/dashboard')->assertForbidden();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->resident(['email' => 'res@example.test']);

        $this->from('/')->post('/login', ['email' => 'res@example.test', 'password' => 'WrongPassword1'])
            ->assertRedirect('/')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_unknown_email_and_wrong_password_give_identical_errors(): void
    {
        $this->resident(['email' => 'res@example.test']);

        $this->post('/login', ['email' => 'res@example.test', 'password' => 'WrongPassword1'])
            ->assertSessionHasErrors('email');
        $wrongPassword = session('errors')->first('email');

        $this->post('/login', ['email' => 'nobody@example.test', 'password' => 'WrongPassword1'])
            ->assertSessionHasErrors('email');
        $unknownEmail = session('errors')->first('email');

        $this->assertNotEmpty($wrongPassword);
        $this->assertSame($wrongPassword, $unknownEmail);
    }

    public function test_login_regenerates_session_id(): void
    {
        $this->resident(['email' => 'res@example.test']);

        $this->startSession();
        $before = session()->getId();

        $this->post('/login', ['email' => 'res@example.test', 'password' => self::PASSWORD]);

        $this->assertNotSame($before, session()->getId());
    }

    public function test_resident_cannot_open_admin_or_superadmin_area(): void
    {
        $resident = $this->resident();

        foreach (['/admin/dashboard', '/admin/residents', '/admin/reports', '/admin/profile', '/superadmin/dashboard', '/superadmin/barangays'] as $url) {
            $this->actingAs($resident)->get($url)->assertForbidden();
        }
    }

    public function test_resident_cannot_log_in_through_admin_portal(): void
    {
        $this->resident(['email' => 'res@example.test']);

        $this->post('/admin/login', ['email' => 'res@example.test', 'password' => self::PASSWORD])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_resident_without_a_barangay_cannot_use_the_system(): void
    {
        $orphan = $this->resident(['barangay_id' => null]);

        $this->actingAs($orphan)->get('/resident/dashboard')->assertForbidden();
    }

    // ---------------------------------------------------------------- Barangay admin login / RBAC

    public function test_admin_can_log_in_and_reach_admin_dashboard(): void
    {
        $this->admin(['email' => 'boss@example.test']);

        $this->post('/admin/login', ['email' => 'boss@example.test', 'password' => self::PASSWORD])
            ->assertRedirect('/admin/dashboard');

        $this->assertAuthenticated();
        $this->get('/admin/dashboard')->assertOk()->assertSee($this->barangay->name);
    }

    public function test_admin_cannot_log_in_through_resident_portal(): void
    {
        $this->admin(['email' => 'boss@example.test']);

        $this->post('/login', ['email' => 'boss@example.test', 'password' => self::PASSWORD])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_unapproved_admin_cannot_log_in_or_access_routes(): void
    {
        $pending = $this->admin(['email' => 'new@example.test', 'is_approved' => false]);

        $this->post('/admin/login', ['email' => 'new@example.test', 'password' => self::PASSWORD])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($pending)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_admin_cannot_open_resident_or_superadmin_area(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/resident/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/superadmin/dashboard')->assertForbidden();
    }

    public function test_old_admin_approval_pages_are_gone(): void
    {
        $this->actingAs($this->admin())->get('/admin/approvals')->assertNotFound();
    }

    // ---------------------------------------------------------------- Guests, redirects, sessions

    public function test_guests_are_redirected_to_the_matching_login_page(): void
    {
        $this->get('/resident/dashboard')->assertRedirect('/');
        $this->get('/resident/profile')->assertRedirect('/');
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get('/admin/residents')->assertRedirect('/admin/login');
        $this->get('/superadmin/dashboard')->assertRedirect('/admin/login');
    }

    public function test_authenticated_users_are_kept_off_guest_pages(): void
    {
        foreach (['/', '/register', '/admin/login'] as $url) {
            $this->actingAs($this->resident())->get($url)->assertRedirect('/resident/dashboard');
            $this->actingAs($this->admin())->get($url)->assertRedirect('/admin/dashboard');
            $this->actingAs(User::factory()->superAdmin()->create())->get($url)->assertRedirect('/superadmin/dashboard');
        }
    }

    public function test_deep_link_within_own_area_is_honoured(): void
    {
        $this->resident(['email' => 'res@example.test']);

        $this->withSession(['url.intended' => 'http://localhost/resident/profile'])
            ->post('/login', ['email' => 'res@example.test', 'password' => self::PASSWORD])
            ->assertRedirect('/resident/profile');
    }

    public function test_deep_link_outside_own_area_or_offsite_is_ignored(): void
    {
        $this->resident(['email' => 'res@example.test']);

        $this->withSession(['url.intended' => 'https://evil.example/admin/dashboard'])
            ->post('/login', ['email' => 'res@example.test', 'password' => self::PASSWORD])
            ->assertRedirect('/resident/dashboard');
    }

    public function test_logout_ends_session_and_protects_pages_afterwards(): void
    {
        $this->actingAs($this->resident())->post('/logout')->assertRedirect('/');

        $this->assertGuest();
        $this->get('/resident/dashboard')->assertRedirect('/');
    }

    public function test_logout_requires_authentication(): void
    {
        $this->post('/logout')->assertRedirect('/');
    }

    public function test_login_is_rate_limited(): void
    {
        $this->resident(['email' => 'res@example.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'res@example.test', 'password' => 'WrongPassword1'])
                ->assertSessionHasErrors('email');
        }

        // Even the correct password is now blocked for this email+IP.
        $this->post('/login', ['email' => 'res@example.test', 'password' => self::PASSWORD])
            ->assertStatus(429);
        $this->assertGuest();
    }

    // ---------------------------------------------------------------- Barangay admin console command

    public function test_admin_create_command_creates_approved_barangay_admin(): void
    {
        $this->artisan('admin:create', ['email' => 'Root@Example.test', '--name' => 'Root Admin', '--barangay' => 'brg1'])
            ->expectsQuestion('Password (min 12 characters)', 'Sup3rSecretPass!')
            ->expectsQuestion('Confirm password', 'Sup3rSecretPass!')
            ->assertExitCode(0);

        $user = User::where('email', 'root@example.test')->firstOrFail();
        $this->assertSame('admin', $user->role);
        $this->assertSame($this->barangay->id, $user->barangay_id);
        $this->assertTrue($user->is_approved);
        $this->assertTrue(Hash::check('Sup3rSecretPass!', $user->password));
    }

    public function test_admin_create_command_requires_an_active_barangay(): void
    {
        $this->artisan('admin:create', ['email' => 'root@example.test', '--name' => 'Root'])->assertExitCode(1);
        $this->artisan('admin:create', ['email' => 'root@example.test', '--name' => 'Root', '--barangay' => 'NOPE'])->assertExitCode(1);

        $this->assertSame(0, User::count());
    }

    public function test_admin_create_command_rejects_short_password(): void
    {
        $this->artisan('admin:create', ['email' => 'root@example.test', '--name' => 'Root', '--barangay' => 'BRG1'])
            ->expectsQuestion('Password (min 12 characters)', 'short1')
            ->expectsQuestion('Confirm password', 'short1')
            ->assertExitCode(1);

        $this->assertSame(0, User::count());
    }

    public function test_admin_create_command_can_promote_existing_user_without_changing_password(): void
    {
        $user = $this->resident(['email' => 'old@example.test', 'barangay_id' => null]);
        $hash = $user->password;

        $this->artisan('admin:create', ['email' => 'old@example.test', '--barangay' => 'BRG1', '--promote' => true])->assertExitCode(0);

        $user->refresh();
        $this->assertSame('admin', $user->role);
        $this->assertSame($this->barangay->id, $user->barangay_id);
        $this->assertSame($hash, $user->password);
    }

    public function test_admin_create_command_never_touches_a_super_admin(): void
    {
        $super = User::factory()->superAdmin()->create(['email' => 'owner@example.test']);

        $this->artisan('admin:create', ['email' => 'owner@example.test', '--barangay' => 'BRG1', '--promote' => true])->assertExitCode(1);

        $this->assertSame('super_admin', $super->fresh()->role);
    }
}
