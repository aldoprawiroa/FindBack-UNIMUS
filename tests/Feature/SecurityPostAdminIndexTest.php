<?php

namespace Tests\Feature;

use App\Models\SecurityPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityPostAdminIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.posts.index'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_view_security_posts(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        SecurityPost::create([
            'name' => 'Pos Gerbang Utama',
            'is_active' => true,
        ]);

        SecurityPost::create([
            'name' => 'Pos Gedung Rektorat',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.posts.index'))
            ->assertOk()
            ->assertViewIs('admin.posts.index')
            ->assertSee('Daftar Pos Keamanan')
            ->assertSee('Pos Gerbang Utama')
            ->assertSee('Aktif')
            ->assertSee('Pos Gedung Rektorat')
            ->assertSee('Nonaktif');
    }

    public function test_non_admin_cannot_access_security_posts(): void
    {
        foreach (['mahasiswa', 'dosen', 'security'] as $role) {
            $user = User::factory()->create([
                'role' => $role,
            ]);

            $this->actingAs($user)
                ->get(route('admin.posts.index'))
                ->assertForbidden();
        }
    }

    public function test_admin_sees_empty_security_post_message(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.posts.index'))
            ->assertOk()
            ->assertSee('Belum ada pos keamanan yang tersedia.');
    }
}