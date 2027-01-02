<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ModularRoutesTest extends TestCase
{
    public function test_all_core_modular_routes_are_registered_with_expected_middleware(): void
    {
        $expectedRoutes = [
            'login' => ['GET', 'login', ['guest']],
            'register' => ['GET', 'register', ['guest']],
            'register.lookup' => ['GET', 'register/lookup', ['guest']],
            'register.store' => ['POST', 'register', ['guest']],
            'logout' => ['POST', 'logout', ['auth']],
            'profile.edit' => ['GET', 'profile', ['auth']],
            'profile.update' => ['PATCH', 'profile', ['auth']],
            'profile.password.update' => ['PUT', 'profile/password', ['auth']],
            'admin.post-assignments.index' => ['GET', 'admin/post-assignments', ['auth', 'role:admin']],
            'admin.post-assignments.update' => ['PATCH', 'admin/post-assignments/{user}', ['auth', 'role:admin']],
            'found-items.create' => ['GET', 'found-items/create', ['auth']],
            'found-items.store' => ['POST', 'found-items', ['auth']],
            'found-items.publish' => ['POST', 'found-items/{foundItem}/publish', ['auth', 'role:admin']],
            'found-items.archive' => ['POST', 'found-items/{foundItem}/archive', ['auth', 'role:admin']],
            'admin.categories.index' => ['GET', 'admin/categories', ['auth', 'role:admin']],
            'admin.categories.create' => ['GET', 'admin/categories/create', ['auth', 'role:admin']],
            'admin.categories.store' => ['POST', 'admin/categories', ['auth', 'role:admin']],
            'admin.categories.edit' => ['GET', 'admin/categories/{category}/edit', ['auth', 'role:admin']],
            'admin.categories.update' => ['PUT', 'admin/categories/{category}', ['auth', 'role:admin']],
            'admin.categories.destroy' => ['DELETE', 'admin/categories/{category}', ['auth', 'role:admin']],
            'admin.posts.index' => ['GET', 'admin/posts', ['auth', 'role:admin']],
            'admin.posts.create' => ['GET', 'admin/posts/create', ['auth', 'role:admin']],
            'admin.posts.store' => ['POST', 'admin/posts', ['auth', 'role:admin']],
            'admin.posts.edit' => ['GET', 'admin/posts/{securityPost}/edit', ['auth', 'role:admin']],
            'admin.posts.update' => ['PUT', 'admin/posts/{securityPost}', ['auth', 'role:admin']],
            'admin.posts.destroy' => ['DELETE', 'admin/posts/{securityPost}', ['auth', 'role:admin']],
            'catalog.index' => ['GET', 'catalog', ['auth']],
            'found-items.show' => ['GET', 'found-items/{foundItem}', ['auth']],
            'returns.create' => ['GET', 'returns/create', ['auth', 'role:admin,security']],
            'returns.store' => ['POST', 'returns', ['auth', 'role:admin,security']],
            'returns.index' => ['GET', 'returns', ['auth', 'role:admin,security']],
        ];

        foreach ($expectedRoutes as $name => [$method, $uri, $requiredMiddleware]) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route, "Route [{$name}] tidak terdaftar.");
            $this->assertContains($method, $route->methods(), "Method route [{$name}] tidak sesuai.");
            $this->assertSame($uri, $route->uri(), "URI route [{$name}] tidak sesuai.");

            $middleware = $route->gatherMiddleware();

            foreach ($requiredMiddleware as $expectedMiddleware) {
                $this->assertContains(
                    $expectedMiddleware,
                    $middleware,
                    "Middleware [{$expectedMiddleware}] hilang pada route [{$name}]."
                );
            }
        }
    }

    public function test_route_module_files_exist(): void
    {
        $moduleFiles = [
            'routes/modules/auth.php',
            'routes/modules/inventory.php',
            'routes/modules/master_dashboard.php',
            'routes/modules/catalog.php',
            'routes/modules/returns.php',
        ];

        foreach ($moduleFiles as $path) {
            $this->assertFileExists(base_path($path));
        }
    }
}
