<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FoundItem;
use App\Models\ItemStatusLog;
use App\Models\SecurityPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FoundItemStatusLogTest extends TestCase
{
    use RefreshDatabase;

    private function createCategory(): Category
    {
        return Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);
    }

    public function test_item_status_logs_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('item_status_logs'));
        $this->assertTrue(Schema::hasColumns('item_status_logs', [
            'id',
            'found_item_id',
            'changed_by',
            'from_status',
            'to_status',
            'note',
            'created_at',
        ]));
    }

    public function test_creating_publishing_and_archiving_found_item_automatically_records_status_logs(): void
    {
        $category = $this->createCategory();
        $reporter = User::factory()->mahasiswa()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($reporter)
            ->post(route('found-items.store'), [
                'title' => 'Headset Bluetooth',
                'description' => 'Warna putih dalam case',
                'category_id' => $category->id,
                'found_at' => '2027-01-02 09:00:00',
            ])
            ->assertRedirect(route('found-items.create'));

        $item = FoundItem::query()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('found-items.publish', $item))
            ->assertRedirect();

        $item->refresh();
        $item->archive_reason = 'Melewati batas penyimpanan 30 hari';

        $this->actingAs($admin)
            ->post(route('found-items.archive', $item))
            ->assertRedirect();

        $logs = $item->statusLogs()->with('actor')->get();

        $this->assertCount(3, $logs);

        $this->assertNull($logs[0]->from_status);
        $this->assertSame(FoundItem::STATUS_DRAFT, $logs[0]->to_status);
        $this->assertSame($reporter->id, $logs[0]->changed_by);

        $this->assertSame(FoundItem::STATUS_DRAFT, $logs[1]->from_status);
        $this->assertSame(FoundItem::STATUS_PUBLISHED, $logs[1]->to_status);
        $this->assertSame($admin->id, $logs[1]->changed_by);

        $this->assertSame(FoundItem::STATUS_PUBLISHED, $logs[2]->from_status);
        $this->assertSame(FoundItem::STATUS_ARCHIVED, $logs[2]->to_status);
        $this->assertSame($admin->id, $logs[2]->changed_by);
        $this->assertTrue($item->latestStatusLog->is($logs[2]));
    }

    public function test_archiving_with_archive_reason_stores_reason_in_status_log_note(): void
    {
        $category = $this->createCategory();
        $admin = User::factory()->admin()->create();

        $item = FoundItem::create([
            'title' => 'Payung Hitam',
            'category_id' => $category->id,
            'found_at' => now()->subDays(20),
            'status' => FoundItem::STATUS_PUBLISHED,
            'published_at' => now()->subDays(19),
        ]);

        $this->actingAs($admin);
        $item->update([
            'status' => FoundItem::STATUS_ARCHIVED,
            'archive_reason' => 'Diserahkan ke gudang arsip kampus',
        ]);

        $latest = $item->latestStatusLog;
        $this->assertNotNull($latest);
        $this->assertSame(FoundItem::STATUS_PUBLISHED, $latest->from_status);
        $this->assertSame(FoundItem::STATUS_ARCHIVED, $latest->to_status);
        $this->assertSame('Diserahkan ke gudang arsip kampus', $latest->note);
        $this->assertSame($admin->id, $latest->changed_by);
    }

    public function test_returning_item_records_status_log_while_non_status_updates_do_not(): void
    {
        $category = $this->createCategory();
        $post = SecurityPost::create([
            'name' => 'Pos Gerbang Utama',
            'is_active' => true,
        ]);
        $security = User::factory()->security($post)->create();

        $item = FoundItem::create([
            'title' => 'Jaket Almamater',
            'category_id' => $category->id,
            'found_at' => now()->subDay(),
            'status' => FoundItem::STATUS_PUBLISHED,
            'published_at' => now()->subHour(),
        ]);

        $initialCount = $item->statusLogs()->count();
        $this->assertSame(1, $initialCount);

        // Updating non-status field must not add a status log
        $item->update(['description' => 'Ukuran L']);
        $this->assertSame(1, $item->statusLogs()->count());

        $this->actingAs($security)
            ->post(route('returns.store'), [
                'found_item_id' => $item->id,
                'recipient_name' => 'Budi Santoso',
                'security_post_id' => $post->id,
                'returned_at' => now()->format('Y-m-d H:i:s'),
                'notes' => 'Verifikasi KTM',
            ])
            ->assertRedirect(route('returns.index'));

        $logs = $item->statusLogs()->get();
        $this->assertCount(2, $logs);
        $this->assertSame(FoundItem::STATUS_PUBLISHED, $logs[1]->from_status);
        $this->assertSame(FoundItem::STATUS_RETURNED, $logs[1]->to_status);
        $this->assertSame($security->id, $logs[1]->changed_by);
    }

    public function test_status_log_foreign_key_constraints_and_status_labels(): void
    {
        $category = $this->createCategory();
        $actor = User::factory()->admin()->create();

        $this->actingAs($actor);

        $item = FoundItem::create([
            'title' => 'Kunci Kos',
            'category_id' => $category->id,
            'reported_by' => $actor->id,
            'found_at' => now(),
            'status' => FoundItem::STATUS_DRAFT,
        ]);

        $log = $item->latestStatusLog;
        $this->assertNotNull($log);
        $this->assertSame($actor->id, $log->changed_by);

        $actor->delete();
        $log->refresh();
        $this->assertNull($log->changed_by);

        $item->delete();
        $this->assertDatabaseMissing('item_status_logs', ['id' => $log->id]);

        $this->assertSame('Baru', ItemStatusLog::statusLabel(null));
        $this->assertSame('Draft', ItemStatusLog::statusLabel(FoundItem::STATUS_DRAFT));
        $this->assertSame('Dipublikasikan', ItemStatusLog::statusLabel(FoundItem::STATUS_PUBLISHED));
        $this->assertSame('Dikembalikan', ItemStatusLog::statusLabel(FoundItem::STATUS_RETURNED));
        $this->assertSame('Diarsipkan', ItemStatusLog::statusLabel(FoundItem::STATUS_ARCHIVED));
    }
}
