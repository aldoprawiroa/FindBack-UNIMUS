<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FoundItem;
use App\Models\ReturnRecord;
use App\Models\SecurityPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityPostAdminEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_edit_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $post = SecurityPost::create([
            'name' => 'Pos Gerbang Utama',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.posts.index'))
            ->assertOk()
            ->assertSee('href="'.route('admin.posts.edit', $post).'"', false);

        $this->get(route('admin.posts.edit', $post))
            ->assertOk()
            ->assertViewIs('admin.posts.edit')
            ->assertSee('Edit Pos Keamanan')
            ->assertSee('Pos Gerbang Utama');
    }

    public function test_guest_cannot_edit_or_update_security_post(): void
    {
        $post = SecurityPost::create([
            'name' => 'Pos Gedung A',
            'is_active' => true,
        ]);

        $this->get(route('admin.posts.edit', $post))
            ->assertRedirect(route('login'));

        $this->put(route('admin.posts.update', $post), [
            'name' => 'Pos Baru',
            'is_active' => false,
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('security_posts', [
            'id' => $post->id,
            'name' => 'Pos Gedung A',
            'is_active' => true,
        ]);
    }

    public function test_non_admin_cannot_edit_or_update_security_post(): void
    {
        $post = SecurityPost::create([
            'name' => 'Pos Gedung A',
            'is_active' => true,
        ]);

        foreach (['mahasiswa', 'dosen', 'security'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('admin.posts.edit', $post))
                ->assertForbidden();

            $this->put(route('admin.posts.update', $post), [
                'name' => 'Pos Baru',
                'is_active' => false,
            ])->assertForbidden();
        }

        $this->assertDatabaseHas('security_posts', [
            'id' => $post->id,
            'name' => 'Pos Gedung A',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_update_security_post_name_and_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $post = SecurityPost::create([
            'name' => 'Pos Gedung A',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.posts.update', $post), [
                'name' => 'Pos Gedung B',
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.posts.index'))
            ->assertSessionHas('success', 'Pos keamanan berhasil diperbarui.');

        $this->assertDatabaseHas('security_posts', [
            'id' => $post->id,
            'name' => 'Pos Gedung B',
            'is_active' => false,
        ]);
    }

    public function test_admin_can_reactivate_security_post(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $post = SecurityPost::create([
            'name' => 'Pos Gedung A',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.posts.update', $post), [
                'name' => 'Pos Gedung A',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.posts.index'));

        $this->assertTrue($post->refresh()->is_active);
    }

    public function test_deactivating_post_preserves_users_and_return_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $post = SecurityPost::create([
            'name' => 'Pos Gerbang Utama',
            'is_active' => true,
        ]);

        $security = User::factory()->create([
            'role' => 'security',
            'security_post_id' => $post->id,
        ]);

        $category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        $item = FoundItem::create([
            'title' => 'Laptop Hitam',
            'category_id' => $category->id,
            'found_at' => now(),
        ]);

        $record = ReturnRecord::create([
            'found_item_id' => $item->id,
            'recipient_name' => 'Pemilik Laptop',
            'security_post_id' => $post->id,
            'processed_by' => $security->id,
            'returned_at' => now(),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.posts.update', $post), [
                'name' => $post->name,
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.posts.index'));

        $this->assertFalse($post->refresh()->is_active);

        $this->assertDatabaseHas('users', [
            'id' => $security->id,
            'security_post_id' => $post->id,
        ]);

        $this->assertDatabaseHas('return_records', [
            'id' => $record->id,
            'security_post_id' => $post->id,
        ]);
    }

    #[DataProvider('invalidInputs')]
    public function test_invalid_update_is_rejected(array $input, string $field): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $post = SecurityPost::create([
            'name' => 'Pos Gerbang Utama',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.posts.edit', $post))
            ->put(route('admin.posts.update', $post), $input)
            ->assertRedirect(route('admin.posts.edit', $post))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseHas('security_posts', [
            'id' => $post->id,
            'name' => 'Pos Gerbang Utama',
            'is_active' => true,
        ]);
    }

    public static function invalidInputs(): array
    {
        return [
            'empty name' => [
                ['name' => '', 'is_active' => '1'],
                'name',
            ],
            'long name' => [
                ['name' => str_repeat('A', 101), 'is_active' => '1'],
                'name',
            ],
            'array name' => [
                ['name' => ['Pos Baru'], 'is_active' => '1'],
                'name',
            ],
            'missing status' => [
                ['name' => 'Pos Baru'],
                'is_active',
            ],
            'invalid status' => [
                ['name' => 'Pos Baru', 'is_active' => '2'],
                'is_active',
            ],
        ];
    }
}
