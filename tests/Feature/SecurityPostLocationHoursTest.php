<?php

namespace Tests\Feature;

use App\Models\SecurityPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SecurityPostLocationHoursTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_posts_have_location_and_operating_hours_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('security_posts', [
            'location',
            'operating_hours',
        ]));
    }

    public function test_admin_can_see_location_and_hours_inputs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.posts.create'))
            ->assertOk()
            ->assertSee('name="location"', false)
            ->assertSee('name="operating_hours"', false);
    }

    public function test_admin_can_create_post_with_location_and_hours(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.posts.store'), [
                'name' => 'Pos Gedung A',
                'location' => 'Gedung A, Lantai 1',
                'operating_hours' => '07.00-21.00 WIB',
            ])
            ->assertRedirect(route('admin.posts.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('security_posts', [
            'name' => 'Pos Gedung A',
            'location' => 'Gedung A, Lantai 1',
            'operating_hours' => '07.00-21.00 WIB',
            'is_active' => true,
        ]);
    }

    public function test_location_and_hours_are_optional(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.posts.store'), [
                'name' => 'Pos Cadangan',
            ])
            ->assertRedirect(route('admin.posts.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('security_posts', [
            'name' => 'Pos Cadangan',
            'location' => null,
            'operating_hours' => null,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_see_existing_location_and_hours_in_edit_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $post = SecurityPost::create([
            'name' => 'Pos Utama',
            'location' => 'Gerbang Kampus',
            'operating_hours' => '24 Jam',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.posts.edit', $post))
            ->assertOk()
            ->assertSee('value="Gerbang Kampus"', false)
            ->assertSee('value="24 Jam"', false);
    }

    public function test_admin_can_update_post_location_and_hours(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $post = SecurityPost::create([
            'name' => 'Pos Utama',
            'location' => 'Gerbang Lama',
            'operating_hours' => '07.00-17.00 WIB',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.posts.update', $post), [
                'name' => 'Pos Utama',
                'location' => 'Gerbang Baru',
                'operating_hours' => '24 Jam',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.posts.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('security_posts', [
            'id' => $post->id,
            'location' => 'Gerbang Baru',
            'operating_hours' => '24 Jam',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_clear_location_and_hours(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $post = SecurityPost::create([
            'name' => 'Pos Utama',
            'location' => 'Gerbang Kampus',
            'operating_hours' => '24 Jam',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.posts.update', $post), [
                'name' => 'Pos Utama',
                'location' => '',
                'operating_hours' => '',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.posts.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('security_posts', [
            'id' => $post->id,
            'location' => null,
            'operating_hours' => null,
        ]);
    }

    public function test_post_listing_displays_location_and_hours(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        SecurityPost::create([
            'name' => 'Pos Utama',
            'location' => 'Gerbang Kampus',
            'operating_hours' => '24 Jam',
        ]);

        SecurityPost::create([
            'name' => 'Pos Cadangan',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.posts.index'))
            ->assertOk()
            ->assertSee('Gerbang Kampus')
            ->assertSee('24 Jam')
            ->assertSee('Belum diisi');
    }

    public function test_invalid_location_and_hours_are_rejected_on_creation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.posts.store'), [
                'name' => 'Pos Invalid',
                'location' => str_repeat('a', 256),
                'operating_hours' => str_repeat('a', 101),
            ])
            ->assertSessionHasErrors([
                'location',
                'operating_hours',
            ]);

        $this->assertDatabaseMissing('security_posts', [
            'name' => 'Pos Invalid',
        ]);
    }

    public function test_invalid_location_and_hours_are_rejected_on_update(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $post = SecurityPost::create([
            'name' => 'Pos Utama',
            'location' => 'Gerbang Kampus',
            'operating_hours' => '24 Jam',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.posts.update', $post), [
                'name' => 'Pos Utama',
                'location' => ['Lokasi tidak valid'],
                'operating_hours' => ['Jam tidak valid'],
                'is_active' => 1,
            ])
            ->assertSessionHasErrors([
                'location',
                'operating_hours',
            ]);

        $this->assertDatabaseHas('security_posts', [
            'id' => $post->id,
            'location' => 'Gerbang Kampus',
            'operating_hours' => '24 Jam',
        ]);
    }
}
