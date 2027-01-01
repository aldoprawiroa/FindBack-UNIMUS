<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FoundItem;
use App\Models\SecurityPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundItemFormTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function createCategory(): Category
    {
        return Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);
    }

    public function test_create_form_displays_only_active_security_posts_and_tracking_inputs(): void
    {
        $user = User::factory()->mahasiswa()->create();
        $this->createCategory();

        SecurityPost::create([
            'name' => 'Pos Gerbang Utama',
            'location' => 'Gerbang Depan',
            'is_active' => true,
        ]);

        SecurityPost::create([
            'name' => 'Pos Gudang Lama',
            'location' => 'Belakang Kampus',
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->get(route('found-items.create'))
            ->assertOk()
            ->assertViewHas('securityPosts')
            ->assertSee('name="found_location"', false)
            ->assertSee('name="security_post_id"', false)
            ->assertSee('id="photo-preview"', false)
            ->assertSee('Pos Gerbang Utama')
            ->assertSee('Gerbang Depan')
            ->assertDontSee('Pos Gudang Lama');
    }

    public function test_storing_found_item_records_location_active_post_and_reporter(): void
    {
        $reporter = User::factory()->mahasiswa()->create();
        $category = $this->createCategory();
        $activePost = SecurityPost::create([
            'name' => 'Pos Gedung NRC',
            'is_active' => true,
        ]);

        $this->actingAs($reporter)
            ->post(route('found-items.store'), [
                'title' => 'Kalkulator Ilmiah',
                'description' => 'Warna hitam dengan tutup',
                'found_location' => '  Ruang Kuliah 302 Gedung NRC  ',
                'category_id' => $category->id,
                'security_post_id' => $activePost->id,
                'found_at' => '2026-12-30 09:30:00',
            ])
            ->assertRedirect(route('found-items.create'))
            ->assertSessionHas('success', 'Barang temuan berhasil disimpan sebagai Draft.');

        $item = FoundItem::query()->firstOrFail();

        $this->assertSame('Ruang Kuliah 302 Gedung NRC', $item->found_location);
        $this->assertSame($activePost->id, $item->security_post_id);
        $this->assertSame($reporter->id, $item->reported_by);
        $this->assertSame(FoundItem::STATUS_DRAFT, $item->status);
        $this->assertMatchesRegularExpression('/^FB-\d{4}-\d{4}$/', (string) $item->item_code);
    }

    public function test_storing_found_item_rejects_inactive_or_nonexistent_security_post(): void
    {
        $user = User::factory()->mahasiswa()->create();
        $category = $this->createCategory();
        $inactivePost = SecurityPost::create([
            'name' => 'Pos Nonaktif',
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->post(route('found-items.store'), [
                'title' => 'Jam Tangan',
                'category_id' => $category->id,
                'security_post_id' => $inactivePost->id,
                'found_at' => '2026-12-30 10:00:00',
            ])
            ->assertSessionHasErrors('security_post_id');

        $this->actingAs($user)
            ->post(route('found-items.store'), [
                'title' => 'Jam Tangan',
                'category_id' => $category->id,
                'security_post_id' => 999999,
                'found_at' => '2026-12-30 10:00:00',
            ])
            ->assertSessionHasErrors('security_post_id');

        $this->assertDatabaseCount('found_items', 0);
    }

    public function test_storing_found_item_validates_found_location_and_normalizes_blank_value(): void
    {
        $user = User::factory()->dosen()->create();
        $category = $this->createCategory();

        $this->actingAs($user)
            ->post(route('found-items.store'), [
                'title' => 'Kacamata Minus',
                'found_location' => str_repeat('a', 256),
                'category_id' => $category->id,
                'found_at' => '2026-12-30 11:00:00',
            ])
            ->assertSessionHasErrors('found_location');

        $this->actingAs($user)
            ->post(route('found-items.store'), [
                'title' => 'Kacamata Minus',
                'found_location' => '   ',
                'category_id' => $category->id,
                'found_at' => '2026-12-30 11:00:00',
            ])
            ->assertRedirect(route('found-items.create'))
            ->assertSessionHasNoErrors();

        $item = FoundItem::query()->firstOrFail();

        $this->assertNull($item->found_location);
        $this->assertNull($item->security_post_id);
        $this->assertSame($user->id, $item->reported_by);
    }
}
