<?php

namespace App\Models;

use App\Enums\DayType;
use Database\Factories\PricingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['field_id', 'tipe_hari', 'jam_mulai', 'jam_selesai', 'harga_per_jam'])]
class Pricing extends Model
{
    /** @use HasFactory<PricingFactory> */
    use HasFactory;

    protected $table = 'pricing';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipe_hari' => DayType::class,
            'harga_per_jam' => 'integer',
        ];
    }

    /** @return BelongsTo<Field, $this> */
    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }
}
