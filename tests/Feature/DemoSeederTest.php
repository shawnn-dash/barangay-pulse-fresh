<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\BlotterReport;
use App\Models\CoordinationRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Phase 8: the demo data loads, is safe, and produces working dashboards. */
class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_it_creates_two_isolated_barangays_with_demo_accounts(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(2, Barangay::where('code', 'like', 'DEMO-%')->count());
        $this->assertSame(1, User::where('role', User::ROLE_SUPER_ADMIN)->count());
        $this->assertSame(2, User::where('role', User::ROLE_ADMIN)->count());
        $this->assertGreaterThan(15, User::whereIn('role', User::RESIDENT_ROLES)->count());
        $this->assertSame(0, User::where('email', 'not like', '%@demo.test')->count(), 'only @demo.test accounts may be created');

        foreach (User::where('role', User::ROLE_ADMIN)->get() as $admin) {
            $this->assertNotNull($admin->barangay_id);
        }
        $this->assertGreaterThan(40, ServiceRequest::count() + BlotterReport::count());
    }

    public function test_it_creates_inter_barangay_conversations_in_every_state(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(4, CoordinationRequest::count());
        $this->assertEqualsCanonicalizing(['accepted', 'pending', 'completed', 'declined'], CoordinationRequest::pluck('status')->all());
        $this->assertSame(2, CoordinationRequest::whereColumn('from_barangay_id', '!=', 'to_barangay_id')->where('from_barangay_id', Barangay::where('code', 'DEMO-MAB')->value('id'))->count());

        $mabini = User::where('email', 'admin.mabini@demo.test')->first();
        $this->actingAs($mabini)->get('/admin/inter-barangay?tab=incoming')->assertOk()->assertSee('Joint Christmas feeding program')->assertSee('Needs your reply');
        $this->actingAs($mabini)->get('/admin/network')->assertOk()->assertSee('Barangay San Roque');
    }

    public function test_it_leaves_a_few_unread_notifications_but_not_one_per_record(): void
    {
        $this->seed(DemoSeeder::class);

        $total = \App\Models\UserNotification::count();
        $this->assertGreaterThan(0, $total);
        $this->assertLessThan(60, $total, 'seeding must not fire a notification for every seeded record');

        $mabini = User::where('email', 'admin.mabini@demo.test')->first();
        $this->assertGreaterThan(0, \App\Models\UserNotification::where('user_id', $mabini->id)->whereNull('read_at')->count());
        $this->actingAs($mabini)->get('/admin/dashboard')->assertOk()->assertSee('data-nav-badge="services"', false);
    }

    public function test_passwords_are_hashed_and_random_unless_configured(): void
    {
        $this->seed(DemoSeeder::class);
        $hash = User::where('email', 'admin.mabini@demo.test')->value('password');

        $this->assertStringStartsWith('$', $hash);
        $this->assertFalse(\Hash::check('password', $hash), 'the demo password must not be a well-known one');
    }

    public function test_it_is_idempotent_and_does_not_touch_existing_users(): void
    {
        $existing = User::factory()->create(['email' => 'real@school.test']);
        $this->seed(DemoSeeder::class);
        $users = User::count();
        $this->seed(DemoSeeder::class);

        $this->assertSame($users, User::count());
        $this->assertTrue(User::where('email', 'real@school.test')->exists());
        $this->assertSame($existing->password, $existing->fresh()->password);
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        // Call the seeder directly: going through `db:seed` would hit Laravel's own
        // "Application In Production" confirmation prompt before the seeder even starts.
        app(DemoSeeder::class)->run();

        $this->assertSame(0, User::where('email', 'like', '%@demo.test')->count());
    }

    public function test_seeded_dashboards_render_for_every_role_and_stay_scoped(): void
    {
        $this->seed(DemoSeeder::class);
        $mabini = Barangay::where('code', 'DEMO-MAB')->first();
        $sanroque = Barangay::where('code', 'DEMO-SRQ')->first();

        $adminM = User::where('email', 'admin.mabini@demo.test')->first();
        // Mabini's dashboard may now mention San Roque in its own log ("Sent request ... to Barangay San Roque"),
        // so check the data instead of the name: every figure and every log line must belong to Mabini.
        $dashboard = $this->actingAs($adminM)->get('/admin/dashboard')->assertOk()->assertSee('Barangay Mabini');
        $this->assertEquals(\App\Support\BarangayAnalytics::counts($mabini->id), $dashboard->viewData('counts'));
        $this->assertTrue($dashboard->viewData('activity')->isNotEmpty());
        $this->assertTrue($dashboard->viewData('activity')->every(fn ($log) => $log->barangay_id === $mabini->id));

        $this->actingAs(User::where('email', 'maria.santos.sanroque@demo.test')->first())->get('/resident/dashboard')->assertOk()->assertSee('Barangay San Roque');
        $this->actingAs(User::where('email', 'superadmin@demo.test')->first())->get('/superadmin/dashboard')->assertOk()->assertSee('Barangay Mabini')->assertSee('Barangay San Roque');

        $this->assertGreaterThan(
            ServiceRequest::where('barangay_id', $sanroque->id)->count(),
            ServiceRequest::where('barangay_id', $mabini->id)->count(),
            'the first barangay is the busier one',
        );
    }
}
