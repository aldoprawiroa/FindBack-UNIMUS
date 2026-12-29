<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FoundItem;
use App\Models\SecurityPost;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FoundItemTrackingSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_found_items_table_has_nullable_tracking_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('found_items', [
            'item_code',
            'found_location',
            'security_post_id',
            'reported_by',
            'archive_reason',
        ]));

        $category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        $firstItem = FoundItem::create([
            'title' => 'Flashdisk Biru',
            'category_id' => $category->id,
            'found_at' => now(),
        ]);

        $secondItem = FoundItem::create([
            'title' => 'Charger Laptop',
            'category_id' => $category->id,
            'found_at' => now(),
        ]);

        $this->assertNull($firstItem->item_code);
        $this->assertNull($firstItem->found_location);
        $this->assertNull($firstItem->security_post_id);
        $this->assertNull($firstItem->reported_by);
        $this->assertNull($firstItem->archive_reason);
        $this->assertNull($secondItem->item_code);
    }

    public function test_found_items_item_code_must_be_unique_when_present(): void
    {
        $category = Category::create([
            'name' => 'Dokumen',
            'slug' => 'dokumen',
        ]);

        FoundItem::create([
            'item_code' => 'FB-2026-0001',
            'title' => 'KTM Mahasiswa',
            'category_id' => $category->id,
            'found_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        FoundItem::create([
            'item_code' => 'FB-2026-0001',
            'title' => 'Kartu Perpustakaan',
            'category_id' => $category->id,
            'found_at' => now(),
        ]);
    }

    public function test_found_item_relations_and_null_on_delete_constraints(): void
    {
        $category = Category::create([
            'name' => 'Aksesoris',
            'slug' => 'aksesoris',
        ]);

        $post = SecurityPost::create([
            'name' => 'Pos Gedung Rektorat',
            'is_active' => true,
        ]);

        $reporter = User::factory()->mahasiswa()->create();

        $item = FoundItem::create([
            'item_code' => 'FB-2026-0002',
            'title' => 'Jam Tangan Hitam',
            'found_location' => 'Selasar Gedung A Lantai 2',
            'category_id' => $category->id,
            'security_post_id' => $post->id,
            'reported_by' => $reporter->id,
            'found_at' => now(),
            'archive_reason' => 'Melewati batas simpan 30 hari',
        ]);

        $this->assertTrue($item->securityPost->is($post));
        $this->assertTrue($item->reporter->is($reporter));
        $this->assertSame('Selasar Gedung A Lantai 2', $item->found_location);
        $this->assertSame('Melewati batas simpan 30 hari', $item->archive_reason);

        $post->delete();
        $reporter->delete();
        $item->refresh();

        $this->assertNull($item->security_post_id);
        $this->assertNull($item->reported_by);
    }

    public function test_found_item_visibility_helper_matches_publication_rules(): void
    {
        $category = Category::create([
            'name' => 'Lainnya',
            'slug' => 'lainnya',
        ]);

        $draft = FoundItem::create([
            'title' => 'Draft Item',
            'category_id' => $category->id,
            'found_at' => now(),
            'status' => FoundItem::STATUS_DRAFT,
        ]);

        $scheduled = FoundItem::create([
            'title' => 'Scheduled Item',
            'category_id' => $category->id,
            'found_at' => now(),
            'status' => FoundItem::STATUS_PUBLISHED,
            'published_at' => now()->addHour(),
        ]);

        $published = FoundItem::create([
            'title' => 'Published Item',
            'category_id' => $category->id,
            'found_at' => now(),
            'status' => FoundItem::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);

        $returned = FoundItem::create([
            'title' => 'Returned Item',
            'category_id' => $category->id,
            'found_at' => now(),
            'status' => FoundItem::STATUS_RETURNED,
            'published_at' => now()->subDay(),
        ]);

        $archived = FoundItem::create([
            'title' => 'Archived Item',
            'category_id' => $category->id,
            'found_at' => now(),
            'status' => FoundItem::STATUS_ARCHIVED,
            'published_at' => now()->subDay(),
        ]);

        $this->assertFalse($draft->isPubliclyVisible());
        $this->assertFalse($scheduled->isPubliclyVisible());
        $this->assertTrue($published->isPubliclyVisible());
        $this->assertTrue($returned->isPubliclyVisible());
        $this->assertFalse($archived->isPubliclyVisible());
    }
}
