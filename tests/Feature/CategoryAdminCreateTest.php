<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryAdminCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_when_opening_create_form(): void
    {
        $this->get(route('admin.categories.create'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_open_create_form(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.categories.create'))
            ->assertOk()
            ->assertViewIs('admin.categories.create')
            ->assertSee('Tambah Kategori');
    }

    public function test_non_admin_cannot_open_create_form(): void
    {
        foreach (['mahasiswa', 'dosen', 'security'] as $role) {
            $user = User::factory()->create([
                'role' => $role,
            ]);

            $this->actingAs($user)
                ->get(route('admin.categories.create'))
                ->assertForbidden();
        }
    }

    public function test_admin_can_create_category_with_automatic_slug(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Barang Elektronik',
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'name' => 'Barang Elektronik',
            'slug' => 'barang-elektronik',
        ]);
    }

    public function test_duplicate_category_name_gets_unique_slug(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Elektronik',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'name' => 'Elektronik',
            'slug' => 'elektronik-2',
        ]);
    }

    public function test_category_name_is_required(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => '',
            ])
            ->assertRedirect(route('admin.categories.create'))
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('categories', 0);
    }

    public function test_category_name_cannot_exceed_100_characters(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => str_repeat('A', 101),
            ])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('categories', 0);
    }

    public function test_guest_cannot_store_category(): void
    {
        $this->post(route('admin.categories.store'), [
            'name' => 'Elektronik',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('categories', 0);
    }

    public function test_non_admin_cannot_store_category(): void
    {
        foreach (['mahasiswa', 'dosen', 'security'] as $role) {
            $user = User::factory()->create([
                'role' => $role,
            ]);

            $this->actingAs($user)
                ->post(route('admin.categories.store'), [
                    'name' => 'Elektronik',
                ])
                ->assertForbidden();
        }

        $this->assertDatabaseCount('categories', 0);
    }
}
