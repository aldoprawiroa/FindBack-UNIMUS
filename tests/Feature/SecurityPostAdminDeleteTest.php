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

class SecurityPostAdminDeleteTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('postStatuses')]
    public function test_admin_can_delete_unused_security_post(bool $isActive): void
    {
        $admin = User::factory()->admin()->create();
        $post = SecurityPost::create([
            'name' => 'Pos Sementara',
            'is_active' => $isActive,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.posts.index'))
            ->assertOk()
            ->assertSee('action="'.route('admin.posts.destroy', $post).'"', false)
            ->assertSee('Hapus Pos Sementara');

        $this->delete(route('admin.posts.destroy', $post))
            ->assertRedirect(route('admin.posts.index'))
            ->assertSessionHas('success', 'Pos keamanan berhasil dihapus.');

        $this->assertDatabaseMissing('security_posts', ['id' => $post->id]);
    }

    public static function postStatuses(): array
    {
        return [
            'active' => [true],
            'inactive' => [false],
        ];
    }

    public function test_admin_cannot_delete_post_with_assigned_user(): void
    {
        $admin = User::factory()->admin()->create();
        $post = SecurityPost::create([
            'name' => 'Pos Gedung A',
            'is_active' => false,
        ]);
        $security = User::factory()->security($post)->create();

        $this->actingAs($admin)
            ->get(route('admin.posts.index'))
            ->assertOk()
            ->assertDontSee('action="'.route('admin.posts.destroy', $post).'"', false)
            ->assertSee('Pos masih digunakan; tidak dapat dihapus.');

        $this->delete(route('admin.posts.destroy', $post))
            ->assertRedirect(route('admin.posts.index'))
            ->assertSessionHas('error', 'Pos keamanan tidak dapat dihapus karena masih digunakan oleh pengguna, barang temuan, atau riwayat pengembalian.');

        $this->assertDatabaseHas('security_posts', ['id' => $post->id]);
        $this->assertDatabaseHas('users', [
            'id' => $security->id,
            'security_post_id' => $post->id,
        ]);
    }

    public function test_admin_cannot_delete_post_with_return_record(): void
    {
        $admin = User::factory()->admin()->create();
        $post = SecurityPost::create([
            'name' => 'Pos Gerbang Utama',
            'is_active' => false,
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
            'processed_by' => $admin->id,
            'returned_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.posts.index'))
            ->assertOk()
            ->assertDontSee('action="'.route('admin.posts.destroy', $post).'"', false);

        $this->delete(route('admin.posts.destroy', $post))
            ->assertRedirect(route('admin.posts.index'))
            ->assertSessionHas('error', 'Pos keamanan tidak dapat dihapus karena masih digunakan oleh pengguna, barang temuan, atau riwayat pengembalian.');

        $this->assertDatabaseHas('security_posts', ['id' => $post->id]);
        $this->assertDatabaseHas('return_records', [
            'id' => $record->id,
            'security_post_id' => $post->id,
        ]);
    }

    public function test_guest_cannot_delete_security_post(): void
    {
        $post = SecurityPost::create(['name' => 'Pos Sementara']);

        $this->delete(route('admin.posts.destroy', $post))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('security_posts', ['id' => $post->id]);
    }

    public function test_non_admin_cannot_delete_security_post(): void
    {
        $post = SecurityPost::create(['name' => 'Pos Sementara']);

        foreach ([User::ROLE_MAHASISWA, User::ROLE_DOSEN, User::ROLE_SECURITY] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->delete(route('admin.posts.destroy', $post))
                ->assertForbidden();
        }

        $this->assertDatabaseHas('security_posts', ['id' => $post->id]);
    }

    public function test_admin_cannot_delete_nonexistent_security_post(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.posts.destroy', 999999))
            ->assertNotFound();
    }
}
