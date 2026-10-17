<?php

namespace Database\Factories;

use App\Enums\DayType;
use App\Models\Field;
use App\Models\Pricing;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pricing>
 */
class PricingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'field_id' => Field::factory(),
            'tipe_hari' => DayType::Kerja,
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'harga_per_jam' => fake()->randomElement([100000, 150000, 200000, 250000, 300000]),
        ];
    }
}
