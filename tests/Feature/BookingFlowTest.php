<?php

use App\Domain\Booking\BookingService;
use App\Enums\BookingStatus;
use App\Enums\DayType;
use App\Exceptions\SlotTidakTersediaException;
use App\Models\Booking;
use App\Models\Field;
use App\Models\Pricing;
use App\Models\User;
use Illuminate\Validation\ValidationException;

it('booking_slot_kosong_berhasil_dengan_status_menunggu_pembayaran', function () {   // TC-01
    $field = Field::factory()->withOperatingHours()->create();
    Pricing::factory()->for($field)->create(['tipe_hari' => DayType::Kerja, 'jam_mulai' => '08:00', 'jam_selesai' => '22:00', 'harga_per_jam' => 150000]);
    Pricing::factory()->for($field)->create(['tipe_hari' => DayType::AkhirPekan, 'jam_mulai' => '08:00', 'jam_selesai' => '22:00', 'harga_per_jam' => 200000]);
    $user = User::factory()->create();
    $b = app(BookingService::class)->buat($user, $field, now()->addDay()->toDateString(), '10:00', '12:00');
    expect($b->status)->toBe(BookingStatus::MenungguPembayaran)
        ->and($b->kode_booking)->toMatch('/^FB-\d{6}-[A-Z0-9]{4}$/')
        ->and(now()->diffInMinutes($b->expired_at))->toEqualWithDelta(30, 1)
        ->and($b->payments)->toHaveCount(1)
        ->and($b->total_harga)->toBe($b->subtotal - $b->diskon);
});

it('booking_slot_yang_sudah_dipesan_ditolak', function () {                          // TC-02
    $field = Field::factory()->withOperatingHours()->create();
    Booking::factory()->for($field)->create([
        'tanggal' => now()->addDay()->toDateString(), 'jam_mulai' => '10:00', 'jam_selesai' => '12:00',
        'status' => BookingStatus::Dikonfirmasi,
    ]);
    expect(fn () => app(BookingService::class)->buat(User::factory()->create(), $field, now()->addDay()->toDateString(), '11:00', '13:00'))
        ->toThrow(SlotTidakTersediaException::class);
});

it('booking_menolak_jam_sudah_lewat', function () {
    if (now()->hour < 2) {
        $this->markTestSkipped('butuh waktu server >= jam 02');
    }
    $field = Field::factory()->withOperatingHours()->create();
    expect(fn () => app(BookingService::class)->buat(User::factory()->create(), $field, now()->toDateString(), '08:00', '09:00'))
        ->toThrow(ValidationException::class);
});

it('booking_menolak_di_luar_rentang_h30', function () {
    $field = Field::factory()->withOperatingHours()->create();
    expect(fn () => app(BookingService::class)->buat(User::factory()->create(), $field, now()->addDays(31)->toDateString(), '10:00', '11:00'))
        ->toThrow(ValidationException::class);
});

it('booking_menolak_durasi_bukan_kelipatan_jam', function () {
    $field = Field::factory()->withOperatingHours()->create();
    expect(fn () => app(BookingService::class)->buat(User::factory()->create(), $field, now()->addDay()->toDateString(), '10:00', '11:30'))
        ->toThrow(ValidationException::class);
});
