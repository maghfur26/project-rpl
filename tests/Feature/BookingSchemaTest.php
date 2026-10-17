<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;

it('generates_unique_kode_booking_matching_format', function () {
    $a = Booking::factory()->create();
    $b = Booking::factory()->create();
    expect($a->kode_booking)->toMatch('/^FB-\d{6}-[A-Z0-9]{4}$/')
        ->and($a->kode_booking)->not->toBe($b->kode_booking);
});

it('casts_booking_status_to_enum', function () {
    $booking = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran]);
    expect($booking->status)->toBeInstanceOf(BookingStatus::class)
        ->and($booking->status->value)->toBe('menunggu_pembayaran');
});

it('enforces_unique_payment_order_id', function () {
    $booking = Booking::factory()->create();
    Payment::factory()->for($booking)->create(['order_id' => 'FB-261017-AAAA-1']);
    expect(fn () => Payment::factory()->for($booking)->create(['order_id' => 'FB-261017-AAAA-1']))
        ->toThrow(QueryException::class);
});

it('rejects_booking_with_inverted_time_range', function () {
    expect(fn () => Booking::factory()->create(['jam_mulai' => '20:00', 'jam_selesai' => '19:00']))
        ->toThrow(QueryException::class);
});

it('relates_payment_and_blocked_slot_to_booking_domain', function () {
    $booking = Booking::factory()->create();
    expect($booking->payments)->toHaveCount(1)
        ->and($booking->field->blockedSlots())->toHaveClass(HasMany::class);
});
