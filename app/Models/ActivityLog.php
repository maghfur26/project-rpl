<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'aksi', 'detail'])]
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'detail' => 'array',
        ];
    }

    /**
     * Record an activity log entry.
     *
     * @param  array<string, mixed>  $detail
     */
    public static function record(?int $userId, string $aksi, array $detail): self
    {
        return static::create([
            'user_id' => $userId,
            'aksi' => $aksi,
            'detail' => $detail,
        ]);
    }
}
