<?php

namespace App\Models;

use Database\Factories\BlockedSlotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['field_id', 'tanggal', 'jam_mulai', 'jam_selesai', 'alasan', 'created_by'])]
class BlockedSlot extends Model
{
    /** @use HasFactory<BlockedSlotFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /** @return BelongsTo<Field, $this> */
    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }
}
