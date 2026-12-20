<?php

namespace Tests\Feature;

use App\Models\SecurityPost;
use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DemoUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_accounts_are_created_once_with_hashed_passwords(): void
    {
        config()->set('app.demo_user_password', 'demo-secret');

        $this->seed(DemoUserSeeder::class);
        $this->seed(DemoUserSeeder::class);

        $this->assertSame(4, User::count());

        foreach (User::ROLES as $role) {
            $user = User::where('email', "$role@unimus.ac.id")->firstOrFail();

            $this->assertSame($role, $user->role);
            $this->assertTrue(Hash::check('demo-secret', $user->password));
        }
    }

    public function test_demo_security_account_is_assigned_to_an_active_post(): void
    {
        config()->set('app.demo_user_password', 'demo-secret');

        $this->seed(DemoUserSeeder::class);
        $this->seed(DemoUserSeeder::class);

        $security = User::where('email', 'security@unimus.ac.id')->firstOrFail();

        $this->assertSame(User::ROLE_SECURITY, $security->role);
        $this->assertNotNull($security->securityPost);
        $this->assertTrue($security->securityPost->is_active);
        $this->assertSame(1, SecurityPost::where('name', DemoUserSeeder::DEMO_SECURITY_POST_NAME)->count());
    }

    public function test_blank_demo_password_is_rejected_without_creating_accounts(): void
    {
        config()->set('app.demo_user_password', '   ');

        try {
            $this->seed(DemoUserSeeder::class);
            $this->fail('Expected the demo seeder to reject a blank password.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Set DEMO_USER_PASSWORD before seeding demo accounts.', $exception->getMessage());
        }

        $this->assertSame(0, User::count());
    }

    public function test_short_demo_password_is_rejected_without_creating_accounts(): void
    {
        config()->set('app.demo_user_password', 'short');

        try {
            $this->seed(DemoUserSeeder::class);
            $this->fail('Expected the demo seeder to reject a short password.');
        } catch (RuntimeException $exception) {
            $this->assertSame('DEMO_USER_PASSWORD must be at least 8 characters.', $exception->getMessage());
        }

        $this->assertSame(0, User::count());
    }

    public function test_demo_password_shorter_than_eight_unicode_characters_is_rejected(): void
    {
        config()->set('app.demo_user_password', 'ééééééé');

        try {
            $this->seed(DemoUserSeeder::class);
            $this->fail('Expected the demo seeder to reject a password shorter than eight characters.');
        } catch (RuntimeException $exception) {
            $this->assertSame('DEMO_USER_PASSWORD must be at least 8 characters.', $exception->getMessage());
        }

        $this->assertSame(0, User::count());
    }

    public function test_eight_character_demo_password_is_accepted(): void
    {
        config()->set('app.demo_user_password', 'demo1234');

        $this->seed(DemoUserSeeder::class);

        $this->assertSame(4, User::count());
        $this->assertTrue(Hash::check('demo1234', User::where('email', 'admin@unimus.ac.id')->firstOrFail()->password));
    }

    public function test_reseeding_with_a_new_password_preserves_existing_passwords(): void
    {
        config()->set('app.demo_user_password', 'original-secret');
        $this->seed(DemoUserSeeder::class);

        config()->set('app.demo_user_password', 'replacement-secret');
        $this->seed(DemoUserSeeder::class);

        $this->assertSame(4, User::count());

        foreach (User::all() as $user) {
            $this->assertTrue(Hash::check('original-secret', $user->password));
            $this->assertFalse(Hash::check('replacement-secret', $user->password));
        }
    }

    public function test_demo_seeder_rejects_production_environment_without_creating_records(): void
    {
        config()->set('app.demo_user_password', 'demo-secret');
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            (new DemoUserSeeder())->run();
            $this->fail('Expected the demo seeder to reject the production environment.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Demo accounts can only be seeded in local or testing environments.', $exception->getMessage());
        } finally {
            $this->app['env'] = $originalEnv;
        }

        $this->assertSame(0, User::count());
        $this->assertSame(0, SecurityPost::count());
    }

    public function test_reseeding_preserves_existing_security_post_assignment(): void
    {
        config()->set('app.demo_user_password', 'demo-secret');
        $customPost = SecurityPost::create(['name' => 'Pos Gedung B', 'is_active' => true]);

        $existingSecurity = User::factory()->security($customPost)->create([
            'name' => 'Petugas Lama',
            'email' => 'security@unimus.ac.id',
        ]);

        $this->seed(DemoUserSeeder::class);

        $existingSecurity->refresh();
        $this->assertSame('Petugas Lama', $existingSecurity->name);
        $this->assertSame($customPost->id, $existingSecurity->security_post_id);
        $this->assertSame(4, User::count());
    }
}
