<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityPostAdminCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_create_form_from_security_post_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.posts.index'))
            ->assertOk()
            ->assertSee('Tambah Pos')
            ->assertSee('href="'.route('admin.posts.create').'"', false);

        $this->get(route('admin.posts.create'))
            ->assertOk()
            ->assertViewIs('admin.posts.create')
            ->assertSee('Tambah Pos Keamanan')
            ->assertSee('action="'.route('admin.posts.store').'"', false);
    }

    public function test_guest_is_redirected_to_login_for_create_and_store(): void
    {
        $this->get(route('admin.posts.create'))
            ->assertRedirect(route('login'));

        $this->post(route('admin.posts.store'), ['name' => 'Pos Gerbang Utama'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('security_posts', 0);
    }

    public function test_non_admin_cannot_create_or_store_security_posts(): void
    {
        foreach (['mahasiswa', 'dosen', 'security'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('admin.posts.create'))
                ->assertForbidden();

            $this->post(route('admin.posts.store'), ['name' => 'Pos Gerbang Utama'])
                ->assertForbidden();
        }

        $this->assertDatabaseCount('security_posts', 0);
    }

    public function test_admin_can_store_an_active_security_post_and_see_confirmation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.posts.store'), ['name' => 'Pos Gerbang Utama'])
            ->assertRedirect(route('admin.posts.index'))
            ->assertSessionHas('success', 'Pos keamanan berhasil ditambahkan.');

        $this->assertDatabaseHas('security_posts', [
            'name' => 'Pos Gerbang Utama',
            'is_active' => true,
        ]);

        $this->get(route('admin.posts.index'))
            ->assertOk()
            ->assertSee('Pos keamanan berhasil ditambahkan.')
            ->assertSee('Pos Gerbang Utama')
            ->assertSee('Aktif');
    }

    public function test_name_can_have_100_characters_and_submitted_status_is_ignored(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $name = str_repeat('A', 100);

        $this->actingAs($admin)
            ->post(route('admin.posts.store'), ['name' => $name, 'is_active' => false])
            ->assertRedirect(route('admin.posts.index'));

        $this->assertDatabaseHas('security_posts', [
            'name' => $name,
            'is_active' => true,
        ]);
    }

    #[DataProvider('invalidNames')]
    public function test_invalid_security_post_name_is_rejected(array $input, string $message): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->from(route('admin.posts.create'))
            ->post(route('admin.posts.store'), $input)
            ->assertRedirect(route('admin.posts.create'))
            ->assertSessionHasErrors(['name' => $message]);

        $sessionCookie = config('session.cookie');

        $this->withCookie($sessionCookie, $response->getCookie($sessionCookie)->getValue())
            ->get(route('admin.posts.create'))
            ->assertOk()
            ->assertSee($message);

        $this->assertDatabaseCount('security_posts', 0);
    }

    public static function invalidNames(): array
    {
        return [
            'missing' => [[], 'Nama pos wajib diisi.'],
            'blank' => [['name' => '   '], 'Nama pos wajib diisi.'],
            'number' => [['name' => 123], 'Nama pos harus berupa teks.'],
            'array' => [['name' => ['Pos Gerbang Utama']], 'Nama pos harus berupa teks.'],
            'too long' => [['name' => str_repeat('A', 101)], 'Nama pos maksimal 100 karakter.'],
        ];
    }
}
