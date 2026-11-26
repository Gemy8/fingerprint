<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Renders every parameter-less GET page of the Filament admin panel as a super admin
 * (server-side render only; does not execute browser JavaScript).
 */
class FilamentSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_page_renders_for_super_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Company::forceCreate(['name' => 'A', 'slug' => 'a', 'status' => true]);
        $admin = User::forceCreate(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => 'x', 'role' => 'super_admin', 'status' => true]);
        $admin->assignRole('super_admin');
        $this->actingAs($admin);

        $failures = [];
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();

            if (! in_array('GET', $route->methods(), true) || ! str_starts_with($uri, 'admin') || str_contains($uri, '{') || str_contains($uri, 'logout') || $uri === 'admin/login' || $uri === 'admin/device-sync-review') {
                continue;
            }

            $status = $this->get('/'.$uri)->getStatusCode();
            $checked++;

            if ($status !== 200) {
                $failures[] = "$uri => $status";
            }
        }

        $this->assertGreaterThan(5, $checked);
        $this->assertSame([], $failures, "Checked $checked admin pages");
        fwrite(STDERR, "\nFilament admin pages rendered OK: $checked\n");
    }
}
