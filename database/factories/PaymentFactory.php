<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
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
            'metode' => PaymentMethod::ManualTransfer,
            'jumlah' => 100000,
            'bukti_path' => null,
            'status' => PaymentStatus::BelumDibayar,
            'verified_by' => null,
            'verified_at' => null,
            'catatan' => null,
            'order_id' => null,
            'transaction_id' => null,
            'payment_type' => null,
            'paid_at' => null,
            'raw_response' => null,
        ];
    }
}
