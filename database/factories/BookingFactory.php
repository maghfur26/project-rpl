<?php

namespace Database\Factories;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Field;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tanggal = now()->addDays(fake()->numberBetween(1, 14));

        return [
            'kode_booking' => 'FB-'.$tanggal->format('ymd').'-'.Str::upper(Str::random(4)),
            'user_id' => User::factory(),
            'field_id' => Field::factory(),
            'tanggal' => $tanggal->toDateString(),
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'subtotal' => 100000,
            'diskon' => 0,
            'total_harga' => 100000,
            'status' => BookingStatus::MenungguPembayaran,
            'expired_at' => now()->addMinutes(30),
            'promo_id' => null,
            'alasan' => null,
            'sumber' => BookingSource::Online,
            'created_by' => User::factory(),
        ];
    }

    /**
     * Attach the default unpaid payment attempt.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Booking $booking): void {
            $booking->payments()->create([
                'metode' => PaymentMethod::ManualTransfer,
                'jumlah' => $booking->total_harga,
                'status' => PaymentStatus::BelumDibayar,
            ]);
        });
    }
}
