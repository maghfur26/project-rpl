<?php

namespace App\Models;

use App\Enums\AktifStatus;
use App\Enums\PromoType;
use Database\Factories\PromoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'kode',
    'tipe',
    'nilai',
    'kuota',
    'terpakai',
    'mulai_berlaku',
    'berakhir',
    'status',
    'created_by',
])]
class Promo extends Model
{
    /** @use HasFactory<PromoFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipe' => PromoType::class,
            'status' => AktifStatus::class,
            'kuota' => 'integer',
            'terpakai' => 'integer',
        ];
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
