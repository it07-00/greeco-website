<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminResourcesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_filament_admin_pages_render_without_errors(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $adminRoutes = [];

        foreach (app('router')->getRoutes() as $route) {
            $uri = '/'.ltrim($route->uri(), '/');

            if (str_starts_with($uri, '/admin')
                && in_array('GET', $route->methods(), true)
                && ! str_contains($uri, '{')
                && ! str_contains($uri, 'logout')
                && ! str_contains($uri, 'login')
                && ! str_contains($uri, 'export')) {
                $adminRoutes[] = $uri;
            }
        }

        $adminRoutes = array_values(array_unique($adminRoutes));
        $this->assertNotEmpty($adminRoutes);

        foreach ($adminRoutes as $uri) {
            $response = $this->get($uri);
            $this->assertSame(
                200,
                $response->getStatusCode(),
                "Admin route [{$uri}] returned HTTP {$response->getStatusCode()} instead of 200.",
            );
        }
    }
}
