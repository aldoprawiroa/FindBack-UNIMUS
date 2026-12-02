<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FoundItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryAdminManageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_when_opening_edit_form(): void
    {
        $category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        $this->get(route('admin.categories.edit', $category))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_open_edit_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.categories.edit', $category))
            ->assertOk()
            ->assertViewIs('admin.categories.edit')
            ->assertSee('Edit Kategori')
            ->assertSee('Elektronik');
    }

    public function test_non_admin_cannot_open_edit_form(): void
    {
        $category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        foreach (['mahasiswa', 'dosen', 'security'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('admin.categories.edit', $category))
                ->assertForbidden();
        }
    }

    public function test_admin_can_update_category_and_slug(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Aksesoris Gadget',
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Aksesoris Gadget',
            'slug' => 'aksesoris-gadget',
        ]);
    }

    public function test_admin_updating_category_with_same_name_keeps_original_slug(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Elektronik',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);
    }

    public function test_admin_updating_category_to_existing_name_gets_unique_slug(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);
        $second = Category::create([
            'name' => 'Dokumen',
            'slug' => 'dokumen',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $second), [
                'name' => 'Elektronik',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $second->id,
            'name' => 'Elektronik',
            'slug' => 'elektronik-2',
        ]);
    }

    public function test_category_name_is_required_when_updating(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.categories.edit', $category))
            ->put(route('admin.categories.update', $category), [
                'name' => '',
            ])
            ->assertRedirect(route('admin.categories.edit', $category))
            ->assertSessionHasErrors('name');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Elektronik',
        ]);
    }

    public function test_non_admin_cannot_update_category(): void
    {
        $category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        foreach (['mahasiswa', 'dosen', 'security'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->put(route('admin.categories.update', $category), [
                    'name' => 'Diubah Paksa',
                ])
                ->assertForbidden();
        }

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Elektronik',
        ]);
    }

    public function test_admin_can_delete_unused_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create([
            'name' => 'Kategori Sementara',
            'slug' => 'kategori-sementara',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('categories', [
            'id' => $category->id,
        ]);
    }

    public function test_admin_cannot_delete_category_used_by_found_item(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        FoundItem::create([
            'title' => 'Charger Laptop',
            'category_id' => $category->id,
            'found_at' => now(),
            'status' => 'Draft',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Elektronik',
        ]);
    }

    public function test_guest_and_non_admin_cannot_delete_category(): void
    {
        $category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('login'));

        foreach (['mahasiswa', 'dosen', 'security'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->delete(route('admin.categories.destroy', $category))
                ->assertForbidden();
        }

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
        ]);
    }
}