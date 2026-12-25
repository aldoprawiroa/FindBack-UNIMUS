<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReferenceNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_reference_pages_from_navigation(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('href="'.route('admin.categories.index').'"', false)
            ->assertSee('Kelola Kategori')
            ->assertSee('href="'.route('admin.posts.index').'"', false)
            ->assertSee('Kelola Pos Keamanan');

        $this->get(route('admin.categories.index'))->assertOk();
        $this->get(route('admin.posts.index'))->assertOk();
    }

    public function test_non_admin_cannot_see_reference_navigation(): void
    {
        foreach ([User::ROLE_MAHASISWA, User::ROLE_DOSEN, User::ROLE_SECURITY] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('catalog.index'))
                ->assertOk()
                ->assertDontSee('href="'.route('admin.categories.index').'"', false)
                ->assertDontSee('href="'.route('admin.posts.index').'"', false);
        }
    }

    public function test_guest_cannot_see_reference_navigation(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('href="'.route('admin.categories.index').'"', false)
            ->assertDontSee('href="'.route('admin.posts.index').'"', false);
    }
}
