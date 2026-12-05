<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Gap closing: error pages, Terms/Privacy + consent, profile photos, upload hardening, forced password change. */
class KnownGapsTest extends TestCase
{
    use RefreshDatabase;

    private Barangay $a;
    private Barangay $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->a = Barangay::factory()->create();
        $this->b = Barangay::factory()->create();
    }

    private function resident(?Barangay $barangay = null): User
    {
        return User::factory()->create(['role' => User::ROLE_RESIDENT, 'barangay_id' => ($barangay ?? $this->a)->id, 'is_approved' => true, 'is_active' => true]);
    }

    private function admin(?Barangay $barangay = null): User
    {
        $u = User::factory()->create(['barangay_id' => ($barangay ?? $this->a)->id]);
        $u->forceFill(['role' => User::ROLE_ADMIN, 'is_approved' => true, 'is_active' => true])->save();

        return $u;
    }

    /** A real PNG built by hand (zlib only), so these tests do not depend on the GD extension. */
    private function photo(string $name = 'me.png', int $w = 200, int $h = 120): UploadedFile
    {
        $chunk = fn (string $type, string $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
        $row = "\x00".str_repeat("\x20\x90\x80", $w);
        $png = "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', $w, $h, 8, 2, 0, 0, 0))
            .$chunk('IDAT', gzcompress(str_repeat($row, $h)))
            .$chunk('IEND', '');

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    /** Tests that decode or build images themselves need PHP's GD extension. */
    private function requireGd(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('Needs the GD extension: enable extension=gd in php.ini and restart Apache.');
        }
    }

    // ---- error pages ----
    public function test_custom_error_pages_render(): void
    {
        $this->get('/does-not-exist')->assertNotFound()->assertSee('Page not found')->assertSee('BarangayPulse');

        $this->actingAs($this->resident())->get('/admin/dashboard')->assertForbidden()->assertSee('Access denied')->assertSee('Back to my dashboard');

        foreach ([403, 404, 419, 429, 500, 503] as $code) {
            $this->assertStringContainsString((string) $code, view("errors.$code")->render());
        }
    }

    // ---- terms and privacy ----
    public function test_legal_pages_are_public(): void
    {
        $this->get('/terms')->assertOk()->assertSee('Terms of Service');
        $this->get('/privacy')->assertOk()->assertSee('Privacy Policy')->assertSee('Republic Act No. 10173');
        $this->get('/register')->assertOk()->assertSee(route('legal.terms'), false)->assertSee(route('legal.privacy'), false);
    }

    public function test_registration_requires_consent(): void
    {
        $payload = [
            'name' => 'Ana Reyes', 'email' => 'ana@example.test', 'phone' => '09171234567', 'barangay_id' => $this->a->id,
            'password' => 'Sup3rSecret1', 'password_confirmation' => 'Sup3rSecret1',
        ];

        $this->post('/register', $payload)->assertSessionHasErrors('accept_terms');
        $this->post('/register', $payload + ['accept_terms' => '0'])->assertSessionHasErrors('accept_terms');
        $this->assertDatabaseMissing('users', ['email' => 'ana@example.test']);

        $this->post('/register', $payload + ['accept_terms' => '1'])->assertSessionHasNoErrors()->assertRedirect('/');
        $this->assertDatabaseHas('users', ['email' => 'ana@example.test']);
    }

    // ---- profile photo ----
    public function test_resident_can_upload_replace_and_remove_a_photo(): void
    {
        $this->requireGd();
        $user = $this->resident();
        $this->actingAs($user)->get('/resident/dashboard')->assertSee($user->initial());

        $this->post('/resident/profile/photo', ['photo' => $this->photo()])->assertRedirect('/resident/profile/edit')->assertSessionHasNoErrors();
        $user->refresh();
        $first = $user->avatar_path;
        $this->assertNotNull($first);
        $this->assertStringStartsWith('avatars/', $first);
        Storage::disk('local')->assertExists($first);

        // Stored as a new square JPEG, not the original bytes.
        [$w, $h, $type] = getimagesizefromstring(Storage::disk('local')->get($first));
        $this->assertSame([320, 320, IMAGETYPE_JPEG], [$w, $h, $type]);

        $this->get('/resident/dashboard')->assertSee($user->avatarUrl(), false);
        $this->get($user->avatarUrl())->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->post('/resident/profile/photo', ['photo' => $this->photo('new.png', 150, 150)])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($first);

        $this->delete('/resident/profile/photo')->assertRedirect();
        $this->assertNull($user->fresh()->avatar_path);
        $this->assertSame([], Storage::disk('local')->allFiles('avatars'));
    }

    public function test_photo_upload_rejects_bad_files(): void
    {
        $this->actingAs($this->resident());

        foreach ([
            UploadedFile::fake()->createWithContent('x.png', '<?php echo 1;'),
            UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->create('big.jpg', 5000, 'image/jpeg'),
            $this->photo('tiny.png', 20, 20),
        ] as $file) {
            $this->post('/resident/profile/photo', ['photo' => $file])->assertSessionHasErrors('photo');
        }
        $this->post('/resident/profile/photo', [])->assertSessionHasErrors('photo');
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_photo_is_not_mass_assignable_through_the_profile_form(): void
    {
        $user = $this->resident();
        $this->actingAs($user)->put('/resident/profile', ['name' => $user->name, 'email' => $user->email, 'phone' => '09171234567', 'avatar_path' => 'avatars/evil.jpg']);

        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_photo_visibility_follows_barangay_boundaries(): void
    {
        $owner = $this->resident();
        $this->actingAs($owner)->post('/resident/profile/photo', ['photo' => $this->photo()]);
        $url = $owner->fresh()->avatarUrl();

        // Same barangay (residents and officials) and the Super Admin can see it.
        $this->actingAs($this->resident($this->a))->get($url)->assertOk();
        $this->actingAs($this->admin($this->a))->get($url)->assertOk();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'barangay_id' => null]))->get($url)->assertOk();

        // Another barangay (resident or admin) cannot.
        $this->actingAs($this->admin($this->b))->get($url)->assertNotFound();
        $this->actingAs($this->resident($this->b))->get($url)->assertNotFound();

        // Barangay admins see each other's photos across barangays (Inter-Barangay).
        $adminA = $this->admin($this->a);
        $this->actingAs($adminA)->post('/admin/profile/photo', ['photo' => $this->photo()]);
        $this->actingAs($this->admin($this->b))->get($adminA->fresh()->avatarUrl())->assertOk();
        $this->actingAs($this->resident($this->b))->get($adminA->fresh()->avatarUrl())->assertNotFound();

        auth()->logout();
        $this->get($url)->assertRedirect();
    }

    public function test_admins_of_different_barangays_can_see_each_others_photo(): void
    {
        $adminA = $this->admin($this->a);
        $this->actingAs($adminA)->post('/admin/profile/photo', ['photo' => $this->photo()]);
        $url = $adminA->fresh()->avatarUrl();

        $this->actingAs($this->admin($this->b))->get($url)->assertOk();
        $this->actingAs($this->resident($this->b))->get($url)->assertNotFound();
    }

    public function test_admin_photo_change_is_audited(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/profile/photo', ['photo' => $this->photo()])->assertRedirect('/admin/profile/edit');

        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.avatar_changed', 'barangay_id' => $admin->barangay_id]);
    }

    // ---- upload hardening ----
    public function test_report_attachment_is_reencoded_and_loses_metadata(): void
    {
        $this->requireGd();
        $resident = $this->resident();
        $this->actingAs($resident);

        // A JPEG that carries an EXIF block (stands in for the GPS data phones add).
        $img = imagecreatetruecolor(3000, 2000);
        ob_start();
        imagejpeg($img);
        $jpeg = ob_get_clean();
        $exif = "Exif\0\0".'GPS-LATITUDE-14.5995-LONGITUDE-120.9842';
        $withExif = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
        $file = UploadedFile::fake()->createWithContent('photo.jpg', $withExif);

        $this->post('/resident/reports', [
            'category' => 'Road and infrastructure', 'title' => 'Big pothole', 'description' => 'A deep pothole near the school gate.', 'location' => 'School gate', 'attachment' => $file,
        ])->assertSessionHasNoErrors();

        $path = \App\Models\CommunityReport::latest('id')->value('attachment_path');
        $this->assertNotNull($path, 'report was not created; check the payload fields');
        $stored = Storage::disk('local')->get($path);

        $this->assertStringNotContainsString('GPS-LATITUDE', $stored);
        [$w, $h] = getimagesizefromstring($stored);
        $this->assertLessThanOrEqual(1600, max($w, $h), 'large photos are scaled down');
    }

    public function test_oversized_pixel_dimensions_are_refused(): void
    {
        $this->actingAs($this->resident())->post('/resident/profile/photo', ['photo' => $this->photo('huge.png', 6500, 10)])->assertSessionHasErrors('photo');
    }

    public function test_uploads_still_work_without_the_gd_extension(): void
    {
        \App\Support\ImageStore::$gdAvailable = false;

        try {
            $user = $this->resident();
            $this->actingAs($user)->post('/resident/profile/photo', ['photo' => $this->photo()])->assertSessionHasNoErrors();
            Storage::disk('local')->assertExists($user->fresh()->avatar_path);

            // Bad files are still refused by the validation rules.
            $this->post('/resident/profile/photo', ['photo' => UploadedFile::fake()->createWithContent('x.png', '<?php echo 1;')])->assertSessionHasErrors('photo');
        } finally {
            \App\Support\ImageStore::$gdAvailable = null;
        }
    }

    // ---- forced password change ----
    public function test_cli_admin_can_be_required_to_change_password_on_first_login(): void
    {
        $this->artisan('admin:create', ['email' => 'first@example.test', '--name' => 'First', '--barangay' => $this->a->code, '--require-change' => true])
            ->expectsQuestion('Password (min 12 characters)', 'Correct-Horse-Battery-9')
            ->expectsQuestion('Confirm password', 'Correct-Horse-Battery-9')
            ->assertExitCode(0);

        $admin = User::where('email', 'first@example.test')->first();
        $this->assertTrue($admin->must_change_password);
        $this->actingAs($admin)->get('/admin/dashboard')->assertRedirect('/admin/profile/edit#password');

        $this->artisan('admin:create', ['email' => 'second@example.test', '--name' => 'Second', '--barangay' => $this->a->code])
            ->expectsQuestion('Password (min 12 characters)', 'Correct-Horse-Battery-9')
            ->expectsQuestion('Confirm password', 'Correct-Horse-Battery-9')
            ->assertExitCode(0);
        $this->assertFalse(User::where('email', 'second@example.test')->value('must_change_password'));
    }
}