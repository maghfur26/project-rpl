<?php

namespace Database\Factories;

use App\Enums\ReviewRating;
use App\Models\Booking;
use App\Models\Field;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'field_id' => Field::factory(),
            'user_id' => User::factory(),
            'rating' => fake()->randomElement(ReviewRating::cases()),
            'komentar' => fake()->sentence(),
        ];
    }
}
