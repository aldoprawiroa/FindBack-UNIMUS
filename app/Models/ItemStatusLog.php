<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'found_item_id',
    'changed_by',
    'from_status',
    'to_status',
    'note',
    'created_at',
])]
class ItemStatusLog extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'found_item_id' => 'integer',
            'changed_by' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function foundItem(): BelongsTo
    {
        return $this->belongsTo(FoundItem::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public static function statusLabel(?string $status): string
    {
        return match ($status) {
            FoundItem::STATUS_DRAFT => 'Draft',
            FoundItem::STATUS_PUBLISHED => 'Dipublikasikan',
            FoundItem::STATUS_RETURNED => 'Dikembalikan',
            FoundItem::STATUS_ARCHIVED => 'Diarsipkan',
            null, '' => 'Baru',
            default => $status,
        };
    }
}
