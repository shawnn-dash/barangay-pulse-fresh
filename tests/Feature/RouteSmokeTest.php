<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Phase 8: visit every parameter-free GET page as every kind of visitor.
 * A page may answer 200, redirect, 403 or 404, but never crash (5xx), and a role must
 * never see a page that belongs to another role.
 */
class RouteSmokeTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, string> */
    private function pages(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (LaravelRoute $r) => in_array('GET', $r->methods(), true))
            ->filter(fn (LaravelRoute $r) => ! str_contains($r->uri(), '{'))
            ->reject(fn (LaravelRoute $r) => str_starts_with($r->uri(), 'up') || str_starts_with($r->uri(), 'storage/') || str_starts_with($r->uri(), '_'))
            ->map(fn (LaravelRoute $r) => '/'.ltrim($r->uri(), '/'))
            ->unique()
            ->values()
            ->all();
    }

    private function visitor(string $kind): ?User
    {
        $barangay = Barangay::factory()->create();

        return match ($kind) {
            'guest' => null,
            'resident' => User::factory()->create(['barangay_id' => $barangay->id]),
            'pending resident' => User::factory()->create(['barangay_id' => $barangay->id, 'verification_status' => User::VERIFICATION_PENDING]),
            'youth' => User::factory()->youth()->create(['barangay_id' => $barangay->id]),
            'admin' => User::factory()->admin()->create(['barangay_id' => $barangay->id]),
            'super admin' => User::factory()->superAdmin()->create(['barangay_id' => null]),
        };
    }

    public function test_the_route_list_is_not_empty(): void
    {
        $pages = $this->pages();
        $this->assertGreaterThan(30, count($pages));
        $this->assertContains('/admin/dashboard', $pages);
        $this->assertContains('/resident/dashboard', $pages);
        $this->assertContains('/superadmin/dashboard', $pages);
    }

    public function test_no_page_crashes_for_any_kind_of_visitor(): void
    {
        $this->withoutVite();
        $failures = [];

        foreach (['guest', 'resident', 'pending resident', 'youth', 'admin', 'super admin'] as $kind) {
            $this->flushSession();
            $user = $this->visitor($kind);
            $user ? $this->actingAs($user) : $this->app['auth']->forgetGuards();

            foreach ($this->pages() as $url) {
                $status = $this->get($url)->getStatusCode();
                if ($status >= 500) {
                    $failures[] = "{$kind}: GET {$url} -> {$status}";
                }
            }
        }

        $this->assertSame([], $failures, "Pages that crashed:\n".implode("\n", $failures));
    }

    public function test_roles_cannot_open_other_roles_areas(): void
    {
        $this->withoutVite();
        $areas = ['resident' => '/resident/', 'youth' => '/resident/', 'admin' => '/admin/', 'super admin' => '/superadmin/'];
        $leaks = [];

        foreach ($areas as $kind => $ownPrefix) {
            $this->actingAs($this->visitor($kind));

            foreach ($this->pages() as $url) {
                foreach (['/resident/', '/admin/', '/superadmin/'] as $prefix) {
                    if ($prefix === $ownPrefix || ! str_starts_with($url, $prefix)) {
                        continue;
                    }
                    $status = $this->get($url)->getStatusCode();
                    if ($status === 200) {
                        $leaks[] = "{$kind} reached {$url}";
                    }
                }
            }
        }

        $this->assertSame([], $leaks, "Cross-role access:\n".implode("\n", $leaks));
    }

    public function test_guests_are_sent_to_login_for_every_protected_area(): void
    {
        foreach ($this->pages() as $url) {
            if (! preg_match('#^/(resident|admin|superadmin)/#', $url) || $url === '/admin/login') {
                continue;
            }
            $this->get($url)->assertRedirect();
        }
    }
}
