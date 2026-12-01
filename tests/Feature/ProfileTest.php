<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Str0ngPassw0rd!';

    private Barangay $barangay;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->barangay = Barangay::factory()->create();
    }

    private function resident(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'barangay_id' => $this->barangay->id,
            'password' => Hash::make(self::PASSWORD),
            'name' => 'Maria Santos',
            'email' => 'maria@example.test',
            'phone' => '09171234567',
            'address' => 'Zone 3 Main St',
            'purok' => 'Purok 2',
        ], $attrs));
    }

    private function admin(array $attrs = []): User
    {
        return User::factory()->admin()->create(array_merge([
            'barangay_id' => $this->barangay->id,
            'password' => Hash::make(self::PASSWORD),
            'email' => 'admin@example.test',
        ], $attrs));
    }

    private function details(User $user, array $overrides = []): array
    {
        return array_merge([
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?? '09171234567',
            'address' => $user->address,
            'purok' => $user->purok,
            'birthdate' => $user->birthdate?->format('Y-m-d'),
        ], $overrides);
    }

    // ---------------------------------------------------------------- Viewing

    public function test_resident_profile_pages_show_real_data(): void
    {
        $resident = $this->resident();

        $this->actingAs($resident)->get('/resident/profile')
            ->assertOk()
            ->assertSee('Maria Santos')
            ->assertSee('maria@example.test')
            ->assertSee('Zone 3 Main St')
            ->assertSee($this->barangay->name);

        $this->get('/resident/profile/edit')
            ->assertOk()
            ->assertSee('Maria Santos')
            ->assertSee('Zone 3 Main St');
    }

    public function test_guests_cannot_open_profile_pages(): void
    {
        $this->get('/resident/profile')->assertRedirect('/');
        $this->put('/resident/profile', [])->assertRedirect('/');
        $this->put('/resident/profile/password', [])->assertRedirect('/');
        $this->get('/admin/profile')->assertRedirect('/admin/login');
        $this->get('/superadmin/profile')->assertRedirect('/admin/login');
    }

    public function test_each_role_only_reaches_its_own_profile_area(): void
    {
        $resident = $this->resident();
        $admin = $this->admin();

        $this->actingAs($resident)->get('/admin/profile')->assertForbidden();
        $this->actingAs($resident)->get('/superadmin/profile')->assertForbidden();
        $this->actingAs($admin)->get('/resident/profile')->assertForbidden();
    }

    // ---------------------------------------------------------------- Updating details

    public function test_resident_can_update_their_own_details(): void
    {
        $resident = $this->resident();

        $this->actingAs($resident)->put('/resident/profile', [
            'name' => 'Maria S. Santos',
            'email' => 'maria@example.test',
            'phone' => '0917 000 1111',
            'address' => 'Block 5 Lot 2',
            'purok' => 'Purok 4',
            'birthdate' => '1995-05-15',
        ])->assertRedirect('/resident/profile')->assertSessionHas('status');

        $resident->refresh();
        $this->assertSame('Maria S. Santos', $resident->name);
        $this->assertSame('0917 000 1111', $resident->phone);
        $this->assertSame('Block 5 Lot 2', $resident->address);
        $this->assertSame('Purok 4', $resident->purok);
        $this->assertSame('1995-05-15', $resident->birthdate->format('Y-m-d'));
    }

    public function test_profile_update_cannot_change_privileged_fields(): void
    {
        $other = Barangay::factory()->create();
        $resident = $this->resident();

        $this->actingAs($resident)->put('/resident/profile', $this->details($resident, [
            'role' => 'super_admin',
            'barangay_id' => $other->id,
            'is_active' => 0,
            'is_approved' => 0,
            'verification_status' => 'needs_correction',
            'must_change_password' => 1,
        ]))->assertRedirect('/resident/profile');

        $resident->refresh();
        $this->assertSame('resident', $resident->role);
        $this->assertSame($this->barangay->id, $resident->barangay_id);
        $this->assertTrue($resident->is_active);
        $this->assertTrue($resident->is_approved);
        $this->assertSame('verified', $resident->verification_status);
        $this->assertFalse($resident->must_change_password);
    }

    public function test_profile_validation(): void
    {
        $resident = $this->resident();
        User::factory()->create(['email' => 'taken@example.test', 'barangay_id' => $this->barangay->id]);
        $this->actingAs($resident);

        $this->put('/resident/profile', $this->details($resident, ['name' => '']))->assertSessionHasErrors('name');
        $this->put('/resident/profile', $this->details($resident, ['phone' => '']))->assertSessionHasErrors('phone');
        $this->put('/resident/profile', $this->details($resident, ['phone' => 'abc']))->assertSessionHasErrors('phone');
        $this->put('/resident/profile', $this->details($resident, ['birthdate' => now()->addDay()->format('Y-m-d')]))->assertSessionHasErrors('birthdate');
        $this->put('/resident/profile', $this->details($resident, ['email' => 'not-an-email']))->assertSessionHasErrors('email');

        $this->assertSame('Maria Santos', $resident->fresh()->name);
    }

    public function test_changing_email_requires_the_current_password(): void
    {
        $resident = $this->resident();
        User::factory()->create(['email' => 'taken@example.test', 'barangay_id' => $this->barangay->id]);
        $this->actingAs($resident);

        $this->put('/resident/profile', $this->details($resident, ['email' => 'new@example.test']))
            ->assertSessionHasErrors('email_password');
        $this->put('/resident/profile', $this->details($resident, ['email' => 'new@example.test', 'email_password' => 'WrongPassword1']))
            ->assertSessionHasErrors('email_password');
        $this->put('/resident/profile', $this->details($resident, ['email' => 'taken@example.test', 'email_password' => self::PASSWORD]))
            ->assertSessionHasErrors('email');
        $this->assertSame('maria@example.test', $resident->fresh()->email);

        $this->put('/resident/profile', $this->details($resident, ['email' => 'NEW@Example.test', 'email_password' => self::PASSWORD]))
            ->assertSessionHasNoErrors();
        $this->assertSame('new@example.test', $resident->fresh()->email);
    }

    public function test_changing_name_or_birthdate_sends_a_verified_resident_back_for_verification(): void
    {
        $resident = $this->resident(['verified_at' => now()]);

        $this->actingAs($resident)->put('/resident/profile', $this->details($resident, ['name' => 'Another Name']));

        $resident->refresh();
        $this->assertSame('pending', $resident->verification_status);
        $this->assertNull($resident->verified_at);
    }

    public function test_changing_contact_details_keeps_a_resident_verified(): void
    {
        $resident = $this->resident();

        $this->actingAs($resident)->put('/resident/profile', $this->details($resident, ['phone' => '09999999999', 'address' => 'New street']));

        $this->assertSame('verified', $resident->fresh()->verification_status);
    }

    public function test_changing_only_the_birth_date_format_does_not_unverify_but_a_new_date_does(): void
    {
        $resident = $this->resident(['birthdate' => '1995-05-15']);
        $this->actingAs(User::findOrFail($resident->id));

        $this->put('/resident/profile', $this->details($resident, ['birthdate' => '1995-05-15']))->assertSessionHasNoErrors();
        $this->assertSame('verified', $resident->fresh()->verification_status);

        $this->put('/resident/profile', $this->details($resident, ['birthdate' => '1996-01-01']))->assertSessionHasNoErrors();
        $this->assertSame('pending', $resident->fresh()->verification_status);
    }

    public function test_correcting_details_resubmits_the_record_for_verification(): void
    {
        $resident = $this->resident(['verification_status' => 'needs_correction', 'verification_note' => 'Fix your address']);

        $this->actingAs($resident)->get('/resident/profile/edit')->assertOk()->assertSee('Fix your address');

        $this->put('/resident/profile', $this->details($resident, ['address' => 'Corrected address']))->assertRedirect('/resident/profile');

        $resident->refresh();
        $this->assertSame('pending', $resident->verification_status);
        $this->assertNull($resident->verification_note);
    }

    public function test_admin_profile_can_be_updated_and_phone_is_optional(): void
    {
        $admin = $this->admin(['name' => 'Ana Official']);

        $this->actingAs($admin)->get('/admin/profile')->assertOk()->assertSee('Ana Official')->assertSee('admin@example.test');
        $this->get('/admin/profile/edit')->assertOk();

        $this->put('/admin/profile', ['name' => 'Ana O. Official', 'email' => 'admin@example.test', 'phone' => ''])
            ->assertRedirect('/admin/profile');

        $this->assertSame('Ana O. Official', $admin->fresh()->name);
    }

    public function test_super_admin_can_update_their_profile(): void
    {
        $super = User::factory()->superAdmin()->create(['email' => 'owner@example.test', 'name' => 'Owner']);

        $this->actingAs($super)->get('/superadmin/profile')->assertOk()->assertSee('owner@example.test');

        $this->put('/superadmin/profile', ['name' => 'Platform Owner', 'email' => 'owner@example.test', 'phone' => '09170000000'])
            ->assertRedirect('/superadmin/profile');

        $super->refresh();
        $this->assertSame('Platform Owner', $super->name);
        $this->assertSame('super_admin', $super->role);
        $this->assertNull($super->barangay_id);
    }

    // ---------------------------------------------------------------- Changing the password

    public function test_resident_can_change_their_password(): void
    {
        $resident = $this->resident();

        $this->actingAs($resident)->put('/resident/profile/password', [
            'current_password' => self::PASSWORD,
            'password' => 'Brand3wPassword',
            'password_confirmation' => 'Brand3wPassword',
        ])->assertRedirect('/resident/profile')->assertSessionHas('status');

        $this->assertTrue(Hash::check('Brand3wPassword', $resident->fresh()->password));

        auth()->logout();
        $this->post('/login', ['email' => 'maria@example.test', 'password' => self::PASSWORD])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'maria@example.test', 'password' => 'Brand3wPassword'])->assertRedirect('/resident/dashboard');
    }

    public function test_password_change_is_validated(): void
    {
        $resident = $this->resident();
        $this->actingAs($resident);

        $this->put('/resident/profile/password', ['current_password' => 'WrongPassword1', 'password' => 'Brand3wPassword', 'password_confirmation' => 'Brand3wPassword'])
            ->assertSessionHasErrors('current_password');
        $this->put('/resident/profile/password', ['current_password' => self::PASSWORD, 'password' => 'short1', 'password_confirmation' => 'short1'])
            ->assertSessionHasErrors('password');
        $this->put('/resident/profile/password', ['current_password' => self::PASSWORD, 'password' => 'Brand3wPassword', 'password_confirmation' => 'Different123'])
            ->assertSessionHasErrors('password');
        $this->put('/resident/profile/password', ['current_password' => self::PASSWORD, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(self::PASSWORD, $resident->fresh()->password));
    }

    public function test_administrators_need_a_twelve_character_password(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->put('/admin/profile/password', ['current_password' => self::PASSWORD, 'password' => 'Short1pass', 'password_confirmation' => 'Short1pass'])
            ->assertSessionHasErrors('password');

        $this->put('/admin/profile/password', ['current_password' => self::PASSWORD, 'password' => 'LongerPassw0rd!', 'password_confirmation' => 'LongerPassw0rd!'])
            ->assertRedirect('/admin/profile');

        $this->assertTrue(Hash::check('LongerPassw0rd!', $admin->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.password_changed', 'user_id' => $admin->id]);
    }

    public function test_password_change_is_rate_limited(): void
    {
        $this->actingAs($this->resident());

        for ($i = 0; $i < 6; $i++) {
            $this->put('/resident/profile/password', ['current_password' => 'WrongPassword1', 'password' => 'Brand3wPassword', 'password_confirmation' => 'Brand3wPassword'])
                ->assertSessionHasErrors('current_password');
        }

        $this->put('/resident/profile/password', ['current_password' => self::PASSWORD, 'password' => 'Brand3wPassword', 'password_confirmation' => 'Brand3wPassword'])
            ->assertStatus(429);
    }

    // ---------------------------------------------------------------- Forced password change

    public function test_resident_with_a_temporary_password_must_change_it_first(): void
    {
        $resident = $this->resident(['must_change_password' => true]);
        $this->actingAs($resident);

        $this->get('/resident/dashboard')->assertRedirect('/resident/profile/edit#password');
        $this->get('/resident/announcements')->assertRedirect('/resident/profile/edit#password');

        // The profile / password pages stay reachable.
        $this->get('/resident/profile/edit')->assertOk();

        $this->put('/resident/profile/password', [
            'current_password' => self::PASSWORD,
            'password' => 'Brand3wPassword',
            'password_confirmation' => 'Brand3wPassword',
        ])->assertRedirect('/resident/dashboard');

        $this->assertFalse($resident->fresh()->must_change_password);
        $this->get('/resident/dashboard')->assertOk();
    }

    public function test_admin_with_a_temporary_password_must_change_it_first_and_can_still_log_out(): void
    {
        $admin = $this->admin(['must_change_password' => true]);
        $this->actingAs($admin);

        $this->get('/admin/dashboard')->assertRedirect('/admin/profile/edit#password');
        $this->get('/admin/residents')->assertRedirect('/admin/profile/edit#password');
        $this->get('/admin/profile/edit')->assertOk();

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }
}
