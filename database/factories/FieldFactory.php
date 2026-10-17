<?php

namespace Database\Factories;

use App\Enums\AktifStatus;
use App\Models\Field;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Field>
 */
class FieldFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => 'Lapangan '.fake()->unique()->numberBetween(1, 99),
            'jenis_lantai' => fake()->randomElement(['sintetis', 'rumput sintetis', 'vinyl']),
            'deskripsi' => fake()->sentence(10),
            'foto' => null,
            'status' => AktifStatus::Aktif,
        ];
    }

    /**
     * Attach a full week of operating hours (hari 1-7, 08:00-22:00).
     */
    public function withOperatingHours(): static
    {
        return $this->afterCreating(function (Field $field): void {
            foreach (range(1, 7) as $hari) {
                $field->operatingHours()->create([
                    'hari' => $hari,
                    'jam_buka' => '08:00',
                    'jam_tutup' => '22:00',
                ]);
            }
        });
    }
}
