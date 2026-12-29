<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FoundItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FoundItemPhotoAndCodeTest extends TestCase
{
    use RefreshDatabase;

    private function createCategory(): Category
    {
        return Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);
    }

    public function test_item_code_generator_formats_and_increments_per_year(): void
    {
        $category = $this->createCategory();

        $firstCode = FoundItem::generateItemCode(2026);
        $this->assertSame('FB-2026-0001', $firstCode);

        FoundItem::create([
            'item_code' => $firstCode,
            'title' => 'Powerbank Putih',
            'category_id' => $category->id,
            'found_at' => now(),
        ]);

        $this->assertSame('FB-2026-0002', FoundItem::generateItemCode(2026));
        $this->assertSame('FB-2027-0001', FoundItem::generateItemCode(2027));
    }

    public function test_storing_found_item_automatically_assigns_unique_item_code(): void
    {
        $user = User::factory()->mahasiswa()->create();
        $category = $this->createCategory();

        $this->actingAs($user)
            ->post(route('found-items.store'), [
                'title' => 'Dompet Kulit Coklat',
                'description' => 'Ditemukan di parkiran',
                'category_id' => $category->id,
                'found_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('found-items.create'))
            ->assertSessionHasNoErrors();

        $item = FoundItem::query()->firstOrFail();

        $this->assertMatchesRegularExpression('/^FB-\d{4}-\d{4}$/', (string) $item->item_code);
    }

    public function test_guest_cannot_access_private_found_item_photo(): void
    {
        $category = $this->createCategory();

        $item = FoundItem::create([
            'title' => 'Kunci Motor',
            'category_id' => $category->id,
            'found_at' => now(),
            'status' => FoundItem::STATUS_PUBLISHED,
            'published_at' => now()->subHour(),
        ]);

        $this->get(route('found-items.photo', $item))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_private_photo_of_published_and_returned_items(): void
    {
        Storage::fake('local');

        $category = $this->createCategory();
        $user = User::factory()->mahasiswa()->create();
        $photoPath = UploadedFile::fake()->image('item.png')->store('found-items', 'local');

        $published = FoundItem::create([
            'title' => 'Laptop Silver',
            'category_id' => $category->id,
            'found_at' => now()->subDay(),
            'status' => FoundItem::STATUS_PUBLISHED,
            'published_at' => now()->subHour(),
            'photo_path' => $photoPath,
        ]);

        $returned = FoundItem::create([
            'title' => 'HP Hitam',
            'category_id' => $category->id,
            'found_at' => now()->subDay(),
            'status' => FoundItem::STATUS_RETURNED,
            'published_at' => now()->subHour(),
            'photo_path' => $photoPath,
        ]);

        $this->actingAs($user)
            ->get(route('found-items.photo', $published))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($user)
            ->get(route('found-items.photo', $returned))
            ->assertOk();
    }

    public function test_regular_user_cannot_view_photo_of_draft_scheduled_or_archived_items(): void
    {
        $category = $this->createCategory();
        $regularUser = User::factory()->mahasiswa()->create();

        $draft = FoundItem::create([
            'title' => 'Draft KTM',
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

        $archived = FoundItem::create([
            'title' => 'Archived Item',
            'category_id' => $category->id,
            'found_at' => now()->subDays(10),
            'status' => FoundItem::STATUS_ARCHIVED,
            'published_at' => now()->subDays(9),
        ]);

        $this->actingAs($regularUser)
            ->get(route('found-items.photo', $draft))
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->get(route('found-items.photo', $scheduled))
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->get(route('found-items.photo', $archived))
            ->assertForbidden();
    }

    public function test_admin_and_reporter_can_view_photo_of_draft_and_archived_items(): void
    {
        Storage::fake('local');

        $category = $this->createCategory();
        $admin = User::factory()->admin()->create();
        $reporter = User::factory()->mahasiswa()->create();
        $otherUser = User::factory()->dosen()->create();
        $photoPath = UploadedFile::fake()->image('draft.jpg')->store('found-items', 'local');

        $draft = FoundItem::create([
            'title' => 'Dompet Draft',
            'category_id' => $category->id,
            'reported_by' => $reporter->id,
            'found_at' => now(),
            'status' => FoundItem::STATUS_DRAFT,
            'photo_path' => $photoPath,
        ]);

        $archived = FoundItem::create([
            'title' => 'Dompet Arsip',
            'category_id' => $category->id,
            'reported_by' => $reporter->id,
            'found_at' => now()->subDays(5),
            'status' => FoundItem::STATUS_ARCHIVED,
            'published_at' => now()->subDays(4),
            'photo_path' => $photoPath,
        ]);

        $this->actingAs($admin)->get(route('found-items.photo', $draft))->assertOk();
        $this->actingAs($admin)->get(route('found-items.photo', $archived))->assertOk();

        $this->actingAs($reporter)->get(route('found-items.photo', $draft))->assertOk();
        $this->actingAs($reporter)->get(route('found-items.photo', $archived))->assertOk();

        $this->actingAs($otherUser)->get(route('found-items.photo', $draft))->assertForbidden();
        $this->actingAs($otherUser)->get(route('found-items.photo', $archived))->assertForbidden();
    }

    public function test_fallback_svg_placeholder_is_returned_when_photo_is_absent_or_missing_on_disk(): void
    {
        Storage::fake('local');

        $category = $this->createCategory();
        $user = User::factory()->mahasiswa()->create();

        $withoutPhoto = FoundItem::create([
            'title' => 'Payung Lipat',
            'category_id' => $category->id,
            'found_at' => now(),
            'status' => FoundItem::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
            'photo_path' => null,
        ]);

        $missingFile = FoundItem::create([
            'title' => 'Botol Minum',
            'category_id' => $category->id,
            'found_at' => now(),
            'status' => FoundItem::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
            'photo_path' => 'found-items/tidak-ada.png',
        ]);

        $this->actingAs($user)
            ->get(route('found-items.photo', $withoutPhoto))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml; charset=utf-8')
            ->assertSee('Foto Barang Belum Tersedia', false);

        $this->actingAs($user)
            ->get(route('found-items.photo', $missingFile))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml; charset=utf-8')
            ->assertSee('FindBack UNIMUS', false);
    }
}
