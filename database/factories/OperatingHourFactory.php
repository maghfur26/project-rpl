<?php

namespace Database\Factories;

use App\Models\Field;
use App\Models\OperatingHour;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OperatingHour>
 */
class OperatingHourFactory extends Factory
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
            'hari' => 1,
            'jam_buka' => '08:00',
            'jam_tutup' => '22:00',
        ];
    }
}
