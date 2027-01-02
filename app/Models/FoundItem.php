<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;

#[Fillable([
    'item_code',
    'title',
    'description',
    'found_location',
    'category_id',
    'security_post_id',
    'reported_by',
    'found_at',
    'status',
    'published_at',
    'archive_reason',
    'photo_path',
])]
class FoundItem extends Model
{
    public const STATUS_DRAFT = 'Draft';

    public const STATUS_PUBLISHED = 'Published';

    public const STATUS_RETURNED = 'Returned';

    public const STATUS_ARCHIVED = 'Archived';

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'security_post_id' => 'integer',
            'reported_by' => 'integer',
            'found_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (FoundItem $item): void {
            $item->recordStatusChange(
                fromStatus: null,
                toStatus: (string) ($item->status ?? self::STATUS_DRAFT),
                changedBy: $item->reported_by ?? Auth::id(),
                note: 'Barang temuan dicatat ke sistem.'
            );
        });

        static::updated(function (FoundItem $item): void {
            if (! $item->wasChanged('status')) {
                return;
            }

            $note = match ($item->status) {
                self::STATUS_PUBLISHED => 'Barang temuan dipublikasikan ke katalog.',
                self::STATUS_RETURNED => 'Barang temuan telah dikembalikan kepada pemilik.',
                self::STATUS_ARCHIVED => filled($item->archive_reason)
                    ? $item->archive_reason
                    : 'Barang temuan diarsipkan oleh admin.',
                default => null,
            };

            $item->recordStatusChange(
                fromStatus: is_string($item->getOriginal('status')) ? $item->getOriginal('status') : null,
                toStatus: (string) $item->status,
                changedBy: Auth::id(),
                note: $note
            );
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function securityPost(): BelongsTo
    {
        return $this->belongsTo(SecurityPost::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function returnRecord(): HasOne
    {
        return $this->hasOne(ReturnRecord::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(ItemStatusLog::class)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function latestStatusLog(): HasOne
    {
        return $this->hasOne(ItemStatusLog::class)->latestOfMany('id');
    }

    public function recordStatusChange(
        ?string $fromStatus,
        string $toStatus,
        ?int $changedBy = null,
        ?string $note = null
    ): ItemStatusLog {
        return $this->statusLogs()->create([
            'changed_by' => $changedBy,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => $note,
        ]);
    }

    public function isPubliclyVisible(): bool
    {
        return in_array($this->status, [self::STATUS_PUBLISHED, self::STATUS_RETURNED], true)
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function canViewPhoto(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->isAdmin() || $this->isPubliclyVisible()) {
            return true;
        }

        return $this->reported_by !== null && $this->reported_by === $user->id;
    }

    public static function generateItemCode(?int $year = null): string
    {
        $targetYear = $year ?? now()->year;
        $prefix = "FB-{$targetYear}-";

        $latestCode = self::query()
            ->where('item_code', 'like', "{$prefix}%")
            ->orderByDesc('item_code')
            ->value('item_code');

        $nextNumber = 1;

        if (is_string($latestCode) && str_starts_with($latestCode, $prefix)) {
            $suffix = substr($latestCode, strlen($prefix));

            if (ctype_digit($suffix)) {
                $nextNumber = ((int) $suffix) + 1;
            }
        }

        do {
            $candidate = sprintf('%s%04d', $prefix, $nextNumber);
            $nextNumber++;
        } while (self::query()->where('item_code', $candidate)->exists());

        return $candidate;
    }
}
