<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FoundItem;
use App\Models\SecurityPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityPostInventoryProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_post_has_many_found_items(): void
    {
        $post = SecurityPost::create([
            'name' => 'Pos Gerbang Utama',
        ]);

        $category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        $item = FoundItem::create([
            'title' => 'Laptop Hitam',
            'category_id' => $category->id,
            'security_post_id' => $post->id,
            'found_at' => now(),
        ]);

        $this->assertInstanceOf(
            HasMany::class,
            $post->foundItems()
        );

        $this->assertTrue(
            $post->foundItems()
                ->whereKey($item->id)
                ->exists()
        );
    }

    #[DataProvider('postStatuses')]
    public function test_admin_cannot_delete_post_with_found_item(bool $isActive): void
    {
        $admin = User::factory()->admin()->create();

        $post = SecurityPost::create([
            'name' => 'Pos Gerbang Utama',
            'is_active' => $isActive,
        ]);

        $category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        $item = FoundItem::create([
            'title' => 'Laptop Hitam',
            'category_id' => $category->id,
            'security_post_id' => $post->id,
            'found_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.posts.index'))
            ->assertOk()
            ->assertSee('Barang Temuan')
            ->assertViewHas('posts', fn ($posts) => (int) $posts->firstWhere('id', $post->id)?->found_items_count === 1
            )
            ->assertDontSee(
                'action="'.route('admin.posts.destroy', $post).'"',
                false
            )
            ->assertSee('Pos masih digunakan; tidak dapat dihapus.');

        $this->delete(route('admin.posts.destroy', $post))
            ->assertRedirect(route('admin.posts.index'))
            ->assertSessionHas(
                'error',
                'Pos keamanan tidak dapat dihapus karena masih digunakan oleh pengguna, barang temuan, atau riwayat pengembalian.'
            );

        $this->assertDatabaseHas('security_posts', [
            'id' => $post->id,
        ]);

        $this->assertDatabaseHas('found_items', [
            'id' => $item->id,
            'security_post_id' => $post->id,
        ]);
    }

    public static function postStatuses(): array
    {
        return [
            'active' => [true],
            'inactive' => [false],
        ];
    }

    public function test_admin_can_delete_unused_post_when_another_post_has_inventory(): void
    {
        $admin = User::factory()->admin()->create();

        $usedPost = SecurityPost::create([
            'name' => 'Pos Gerbang Utama',
        ]);

        $unusedPost = SecurityPost::create([
            'name' => 'Pos Cadangan',
        ]);

        $category = Category::create([
            'name' => 'Dokumen',
            'slug' => 'dokumen',
        ]);

        $item = FoundItem::create([
            'title' => 'Dompet Hitam',
            'category_id' => $category->id,
            'security_post_id' => $usedPost->id,
            'found_at' => now(),
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.posts.destroy', $unusedPost))
            ->assertRedirect(route('admin.posts.index'))
            ->assertSessionHas(
                'success',
                'Pos keamanan berhasil dihapus.'
            );

        $this->assertDatabaseMissing('security_posts', [
            'id' => $unusedPost->id,
        ]);

        $this->assertDatabaseHas('security_posts', [
            'id' => $usedPost->id,
        ]);

        $this->assertDatabaseHas('found_items', [
            'id' => $item->id,
            'security_post_id' => $usedPost->id,
        ]);
    }
}
