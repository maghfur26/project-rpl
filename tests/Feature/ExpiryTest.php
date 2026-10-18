<?php

use App\Domain\Booking\SlotGrid;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Field;
use App\Models\InAppNotification;

it('memproses_booking_yang_lewat_expired_at_saja', function () {                      // TC-04
    $lewat = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran, 'expired_at' => now()->subMinute()]);
    $aktif = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran, 'expired_at' => now()->addMinutes(20)]);

    $this->artisan('bookings:expire')->assertSuccessful();

    expect($lewat->fresh()->status)->toBe(BookingStatus::Kedaluwarsa)
        ->and($aktif->fresh()->status)->toBe(BookingStatus::MenungguPembayaran)
        ->and(InAppNotification::where('user_id', $lewat->user_id)->exists())->toBeTrue();
});

it('slot_terbuka_kembali_setelah_kedaluwarsa', function () {
    $field = Field::factory()->withOperatingHours()->create();
    $b = Booking::factory()->for($field)->create([
        'tanggal' => now()->addDay()->toDateString(), 'jam_mulai' => '10:00', 'jam_selesai' => '12:00',
        'status' => BookingStatus::MenungguPembayaran, 'expired_at' => now()->subMinute(),
    ]);
    $this->artisan('bookings:expire');
    $slot = collect(SlotGrid::forField($b->field, $b->tanggal))->firstWhere('jamMulai', '10:00');
    expect($slot->status->value)->toBe('tersedia');
});
