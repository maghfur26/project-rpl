<?php

namespace App\Models;

use App\Enums\AktifStatus;
use Database\Factories\FieldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'jenis_lantai', 'deskripsi', 'foto', 'status'])]
class Field extends Model
{
    /** @use HasFactory<FieldFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AktifStatus::class,
        ];
    }

    /** @return HasMany<OperatingHour, $this> */
    public function operatingHours(): HasMany
    {
        return $this->hasMany(OperatingHour::class);
    }

    /** @return HasMany<Pricing, $this> */
    public function pricing(): HasMany
    {
        return $this->hasMany(Pricing::class);
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @return HasMany<BlockedSlot, $this> */
    public function blockedSlots(): HasMany
    {
        return $this->hasMany(BlockedSlot::class);
    }
}
