<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const OLD = 'Str0ngPassw0rd!';

    private const NEW = 'Brand3wPassword';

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
            'email' => 'res@example.test',
            'password' => Hash::make(self::OLD),
        ], $attrs));
    }

    /** Request a link and return the token that was emailed. */
    private function requestToken(User $user): string
    {
        Notification::fake();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        return $token;
    }

    private function resetData(string $token, string $email, string $password = self::NEW): array
    {
        return ['token' => $token, 'email' => $email, 'password' => $password, 'password_confirmation' => $password];
    }

    // ---------------------------------------------------------------- Request a link

    public function test_forgot_password_pages_render_and_are_linked_from_the_login_pages(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Send Reset Link');
        $this->get('/')->assertOk()->assertSee('/forgot-password');
        $this->get('/admin/login')->assertOk()->assertSee('/forgot-password');
    }

    public function test_a_reset_link_is_sent_to_an_active_account(): void
    {
        $user = $this->resident();
        $this->requestToken($user);
    }

    public function test_the_answer_is_identical_for_unknown_and_deactivated_accounts(): void
    {
        Notification::fake();
        $this->resident(['email' => 'off@example.test', 'is_active' => false]);

        $this->post('/forgot-password', ['email' => 'nobody@example.test']);
        $unknown = session('status');
        $this->post('/forgot-password', ['email' => 'off@example.test']);
        $deactivated = session('status');

        $this->assertNotEmpty($unknown);
        $this->assertSame($unknown, $deactivated);
        Notification::assertNothingSent();
    }

    public function test_the_email_is_required_and_must_be_valid(): void
    {
        $this->post('/forgot-password', [])->assertSessionHasErrors('email');
        $this->post('/forgot-password', ['email' => 'nope'])->assertSessionHasErrors('email');
    }

    public function test_requests_are_rate_limited(): void
    {
        Notification::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password', ['email' => 'res@example.test'])->assertSessionHas('status');
        }

        $this->post('/forgot-password', ['email' => 'res@example.test'])->assertStatus(429);
    }

    public function test_signed_in_users_are_sent_to_their_dashboard_instead(): void
    {
        $this->actingAs($this->resident())->get('/forgot-password')->assertRedirect('/resident/dashboard');
    }

    // ---------------------------------------------------------------- Reset

    public function test_a_resident_can_reset_their_password_with_the_emailed_token(): void
    {
        $user = $this->resident(['must_change_password' => true]);
        $token = $this->requestToken($user);

        $this->get("/reset-password/{$token}?email=res@example.test")->assertOk()->assertSee($token);

        $this->post('/reset-password', $this->resetData($token, 'res@example.test'))
            ->assertRedirect('/')
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check(self::NEW, $user->password));
        $this->assertFalse($user->must_change_password);

        $this->post('/login', ['email' => 'res@example.test', 'password' => self::OLD])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'res@example.test', 'password' => self::NEW])->assertRedirect('/resident/dashboard');
    }

    public function test_a_token_works_only_once(): void
    {
        $user = $this->resident();
        $token = $this->requestToken($user);

        $this->post('/reset-password', $this->resetData($token, 'res@example.test'))->assertRedirect('/');
        $this->post('/reset-password', $this->resetData($token, 'res@example.test', 'An0therPassword'))->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));
    }

    public function test_an_invalid_token_or_wrong_email_changes_nothing(): void
    {
        $user = $this->resident();
        $token = $this->requestToken($user);

        $this->post('/reset-password', $this->resetData('not-a-real-token', 'res@example.test'))->assertSessionHasErrors('email');
        $this->post('/reset-password', $this->resetData($token, 'someone-else@example.test'))->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check(self::OLD, $user->fresh()->password));
    }

    public function test_the_new_password_is_validated(): void
    {
        $user = $this->resident();
        $token = $this->requestToken($user);

        $this->post('/reset-password', $this->resetData($token, 'res@example.test', 'short1'))->assertSessionHasErrors('password');
        $this->post('/reset-password', array_merge($this->resetData($token, 'res@example.test'), ['password_confirmation' => 'Different123']))
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(self::OLD, $user->fresh()->password));
    }

    public function test_a_deactivated_account_cannot_reset(): void
    {
        $user = $this->resident();
        $token = $this->requestToken($user);
        $user->forceFill(['is_active' => false])->save();

        $this->post('/reset-password', $this->resetData($token, 'res@example.test'))->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check(self::OLD, $user->fresh()->password));
    }

    public function test_administrators_need_twelve_characters_and_keep_their_token_if_they_fail(): void
    {
        $admin = User::factory()->admin()->create([
            'barangay_id' => $this->barangay->id,
            'email' => 'boss@example.test',
            'password' => Hash::make(self::OLD),
        ]);
        $token = $this->requestToken($admin);

        // Too short for an administrator (valid for a resident): rejected, token still usable.
        $this->post('/reset-password', $this->resetData($token, 'boss@example.test', 'Short1pass'))->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check(self::OLD, $admin->fresh()->password));

        $this->post('/reset-password', $this->resetData($token, 'boss@example.test', 'LongerPassw0rd!'))->assertRedirect('/admin/login');

        $this->assertTrue(Hash::check('LongerPassw0rd!', $admin->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.password_reset', 'user_id' => $admin->id]);
    }

    public function test_the_super_admin_is_sent_to_the_admin_login_after_resetting(): void
    {
        $super = User::factory()->superAdmin()->create(['email' => 'owner@example.test', 'password' => Hash::make(self::OLD)]);
        $token = $this->requestToken($super);

        $this->post('/reset-password', $this->resetData($token, 'owner@example.test', 'LongerPassw0rd!'))->assertRedirect('/admin/login');

        $this->post('/admin/login', ['email' => 'owner@example.test', 'password' => 'LongerPassw0rd!'])->assertRedirect('/superadmin/dashboard');
    }
}
