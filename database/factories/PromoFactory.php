<?php

namespace Database\Factories;

use App\Enums\AktifStatus;
use App\Enums\PromoType;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Promo>
 */
class PromoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode' => 'PROMO-'.Str::upper(Str::random(8)),
            'tipe' => PromoType::Persen,
            'nilai' => fake()->numberBetween(5, 50),
            'kuota' => fake()->numberBetween(10, 100),
            'terpakai' => 0,
            'mulai_berlaku' => now(),
            'berakhir' => now()->addDays(30),
            'status' => AktifStatus::Aktif,
            'created_by' => User::factory(),
        ];
    }
}
